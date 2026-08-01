<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ErrorLogger.php';

interface ManualAdjustmentHandlerInterface {
    public function moveSeat(int $allocationId, string $newSeatPosition, int $newRoomId = 0): array;
    public function swapStudents(int $allocationId1, int $allocationId2): array;
    public function assignToVacantSeat(int $studentId, int $roomId, string $seatPosition, int $examId): bool;
    public function removeFromSeat(int $allocationId): bool;
}

class ManualAdjustmentHandler implements ManualAdjustmentHandlerInterface {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Move a student to a different (vacant) seat within the same exam.
     *
     * Preconditions:
     *   - $allocationId exists in seating_allocation
     *   - $newSeatPosition is a valid seat identifier in the target room
     *   - Target seat is vacant for this exam
     *
     * Postconditions:
     *   - Returns false if target seat is occupied
     *   - Updates allocation with new seat_position_id, seat_identifier, and room_id
     *   - Sets allocation_type = 'manual', allocated_by = current user
     *   - Creates adjustment log entry with type 'move'
     *
     * @param int    $allocationId    Existing allocation to move
     * @param string $newSeatPosition Target seat identifier (e.g. "B3")
     * @param int    $newRoomId       Optional target room ID. If non-zero, the seat is
     *                                looked up in that room (cross-room move). If zero or
     *                                omitted, the seat is looked up in the student's current room.
     * @return array ['success' => bool, 'message' => string]
     */
    public function moveSeat(int $allocationId, string $newSeatPosition, int $newRoomId = 0): array {
        // Fetch the existing allocation
        $allocation = $this->db->fetchOne(
            "SELECT allocation_id, exam_id, student_id, room_id, seat_position_id, seat_identifier
             FROM seating_allocation WHERE allocation_id = ?",
            [$allocationId]
        );
        if (!$allocation) {
            return ['success' => false, 'message' => 'Allocation not found.'];
        }

        // Determine which room to search for the target seat
        $targetRoomId = ($newRoomId !== 0) ? $newRoomId : $allocation['room_id'];

        // Resolve the target seat position in the target room
        $targetSeat = $this->db->fetchOne(
            "SELECT seat_position_id, seat_identifier
             FROM seat_positions
             WHERE room_id = ? AND seat_identifier = ?",
            [$targetRoomId, $newSeatPosition]
        );
        if (!$targetSeat) {
            return ['success' => false, 'message' => 'Target seat not found in the specified room.'];
        }

        // Req 5.1: Verify target seat is vacant for this exam (pre-transaction check)
        $occupant = $this->db->fetchOne(
            "SELECT allocation_id FROM seating_allocation
             WHERE exam_id = ? AND room_id = ? AND seat_position_id = ?",
            [$allocation['exam_id'], $targetRoomId, $targetSeat['seat_position_id']]
        );
        if ($occupant) {
            // Req 5.2: Return false if occupied
            return ['success' => false, 'message' => 'Target seat is already occupied.'];
        }

        $currentUserId = $_SESSION['user_id'] ?? null;
        $conn = $this->db->getConnection();

        $conn->begin_transaction();
        try {
            // Req 19.3: Optimistic locking — re-verify the target seat is still vacant
            // inside the transaction using SELECT FOR UPDATE to lock the row.
            $stmt = $conn->prepare(
                "SELECT allocation_id FROM seating_allocation
                 WHERE exam_id = ? AND room_id = ? AND seat_position_id = ?
                 FOR UPDATE"
            );
            $stmt->bind_param('iii', $allocation['exam_id'], $targetRoomId, $targetSeat['seat_position_id']);
            $stmt->execute();
            $stmt->store_result();
            $conflictFound = $stmt->num_rows > 0;
            $stmt->close();

            if ($conflictFound) {
                // Req 19.4: Notify user of conflict; minimize lock duration by rolling back immediately
                $conn->rollback();
                return ['success' => false, 'message' => 'Seat is no longer available. Another user may have just assigned it.'];
            }

            // Req 5.3: Update allocation with new seat position (and room if cross-room move)
            // Req 5.4: Mark allocation_type = 'manual'
            // Req 5.5: Record user ID (allocated_by)
            $stmt = $conn->prepare(
                "UPDATE seating_allocation
                 SET room_id = ?, seat_position_id = ?, seat_identifier = ?,
                     allocation_type = 'manual', allocated_by = ?
                 WHERE allocation_id = ?"
            );
            $stmt->bind_param(
                'iisii',
                $targetRoomId,
                $targetSeat['seat_position_id'],
                $targetSeat['seat_identifier'],
                $currentUserId,
                $allocationId
            );
            $stmt->execute();
            $stmt->close();

            // Req 5.6: Create adjustment log entry with type 'move'
            $this->insertAdjustmentLog($conn, [
                'allocation_id'     => $allocationId,
                'exam_id'           => $allocation['exam_id'],
                'student_id'        => $allocation['student_id'],
                'old_room_id'       => $allocation['room_id'],
                'new_room_id'       => $targetRoomId,
                'old_seat_position' => $allocation['seat_identifier'],
                'new_seat_position' => $targetSeat['seat_identifier'],
                'adjusted_by'       => $currentUserId,
                'adjustment_type'   => 'move',
            ]);

            $conn->commit();
            return ['success' => true, 'message' => 'Seat moved successfully.'];
        } catch (Exception $e) {
            $conn->rollback();
            // Req 16.6: Log technical details; return generic message to user
            ErrorLogger::logDatabaseError(
                'ManualAdjustmentHandler::moveSeat',
                $e->getMessage()
            );
            return ['success' => false, 'message' => 'An error occurred while moving the seat.'];
        }
    }

    /**
     * Swap the seats of two students atomically.
     *
     * Preconditions:
     *   - Both allocation IDs exist in seating_allocation
     *   - Both allocations belong to the same exam_id
     *   - allocationId1 != allocationId2
     *
     * Postconditions:
     *   - Allocation 1 occupies allocation 2's original seat
     *   - Allocation 2 occupies allocation 1's original seat
     *   - Both have allocation_type = 'manual'
     *   - Two log entries created in seat_adjustment_log with type 'swap'
     *   - Rolls back on failure
     *
     * @param int $allocationId1
     * @param int $allocationId2
     * @return array ['success' => bool, 'message' => string]
     */
    public function swapStudents(int $allocationId1, int $allocationId2): array {
        // Req 6.1: Validate both allocation IDs are distinct
        if ($allocationId1 === $allocationId2) {
            return ['success' => false, 'message' => 'Cannot swap a seat with itself.'];
        }

        // Req 6.1: Verify both allocations exist
        $alloc1 = $this->db->fetchOne(
            "SELECT allocation_id, exam_id, student_id, room_id, seat_position_id, seat_identifier
             FROM seating_allocation WHERE allocation_id = ?",
            [$allocationId1]
        );
        $alloc2 = $this->db->fetchOne(
            "SELECT allocation_id, exam_id, student_id, room_id, seat_position_id, seat_identifier
             FROM seating_allocation WHERE allocation_id = ?",
            [$allocationId2]
        );

        if (!$alloc1 || !$alloc2) {
            return ['success' => false, 'message' => 'One or both allocations not found.'];
        }

        // Req 6.2 / 6.3: Verify both allocations belong to the same exam
        if ($alloc1['exam_id'] !== $alloc2['exam_id']) {
            return ['success' => false, 'message' => 'Cannot swap seats across different exams.'];
        }

        $conn = $this->db->getConnection();
        $currentUserId = $_SESSION['user_id'] ?? null;

        // Req 6.4 / 6.7: Exchange seat positions atomically with rollback on failure
        $conn->begin_transaction();
        try {
            // Req 19.3: Optimistic locking — re-verify both allocations still exist and
            // belong to the same exam inside the transaction using SELECT FOR UPDATE.
            $stmt = $conn->prepare(
                "SELECT allocation_id, exam_id, seat_position_id
                 FROM seating_allocation
                 WHERE allocation_id IN (?, ?)
                 FOR UPDATE"
            );
            $stmt->bind_param('ii', $allocationId1, $allocationId2);
            $stmt->execute();
            $result = $stmt->get_result();
            $lockedRows = [];
            while ($row = $result->fetch_assoc()) {
                $lockedRows[$row['allocation_id']] = $row;
            }
            $stmt->close();

            // Verify both still exist and belong to the same exam
            if (!isset($lockedRows[$allocationId1]) || !isset($lockedRows[$allocationId2])) {
                $conn->rollback();
                return ['success' => false, 'message' => 'Seat is no longer available. Another user may have just assigned it.'];
            }
            if ($lockedRows[$allocationId1]['exam_id'] !== $lockedRows[$allocationId2]['exam_id']) {
                $conn->rollback();
                return ['success' => false, 'message' => 'Seat is no longer available. Another user may have just assigned it.'];
            }

            // Req 6.4 (step 1): Temporarily nullify alloc1 to avoid unique constraint violation
            $stmt = $conn->prepare(
                "UPDATE seating_allocation
                 SET seat_position_id = NULL, seat_identifier = NULL
                 WHERE allocation_id = ?"
            );
            $stmt->bind_param('i', $allocationId1);
            $stmt->execute();
            $stmt->close();

            // Req 6.4 / 6.5 (step 2): Move alloc2 to alloc1's original seat, mark as 'manual'
            $stmt = $conn->prepare(
                "UPDATE seating_allocation
                 SET room_id = ?, seat_position_id = ?, seat_identifier = ?,
                     allocation_type = 'manual', allocated_by = ?
                 WHERE allocation_id = ?"
            );
            $stmt->bind_param(
                'iisii',
                $alloc1['room_id'],
                $alloc1['seat_position_id'],
                $alloc1['seat_identifier'],
                $currentUserId,
                $allocationId2
            );
            $stmt->execute();
            $stmt->close();

            // Req 6.4 / 6.5 (step 3): Move alloc1 to alloc2's original seat, mark as 'manual'
            $stmt = $conn->prepare(
                "UPDATE seating_allocation
                 SET room_id = ?, seat_position_id = ?, seat_identifier = ?,
                     allocation_type = 'manual', allocated_by = ?
                 WHERE allocation_id = ?"
            );
            $stmt->bind_param(
                'iisii',
                $alloc2['room_id'],
                $alloc2['seat_position_id'],
                $alloc2['seat_identifier'],
                $currentUserId,
                $allocationId1
            );
            $stmt->execute();
            $stmt->close();

            // Req 6.6: Log the swap for alloc1
            $this->insertAdjustmentLog($conn, [
                'allocation_id'     => $allocationId1,
                'exam_id'           => $alloc1['exam_id'],
                'student_id'        => $alloc1['student_id'],
                'old_room_id'       => $alloc1['room_id'],
                'new_room_id'       => $alloc2['room_id'],
                'old_seat_position' => $alloc1['seat_identifier'],
                'new_seat_position' => $alloc2['seat_identifier'],
                'adjusted_by'       => $currentUserId,
                'adjustment_type'   => 'swap',
            ]);

            // Req 6.6: Log the swap for alloc2
            $this->insertAdjustmentLog($conn, [
                'allocation_id'     => $allocationId2,
                'exam_id'           => $alloc2['exam_id'],
                'student_id'        => $alloc2['student_id'],
                'old_room_id'       => $alloc2['room_id'],
                'new_room_id'       => $alloc1['room_id'],
                'old_seat_position' => $alloc2['seat_identifier'],
                'new_seat_position' => $alloc1['seat_identifier'],
                'adjusted_by'       => $currentUserId,
                'adjustment_type'   => 'swap',
            ]);

            $conn->commit();
            return ['success' => true, 'message' => 'Seats swapped successfully.'];
        } catch (Exception $e) {
            // Req 6.7: Roll back all changes on failure
            $conn->rollback();
            // Req 16.6: Log technical details; return generic message to user
            ErrorLogger::logDatabaseError(
                'ManualAdjustmentHandler::swapStudents',
                $e->getMessage()
            );
            return ['success' => false, 'message' => 'An error occurred while swapping seats.'];
        }
    }

    /**
     * Assign an unallocated student to a specific vacant seat.
     *
     * Preconditions:
     *   - Seat exists in the specified room
     *   - Seat is vacant for this exam
     *   - Student is not already allocated for this exam
     *
     * Postconditions:
     *   - Inserts new allocation record with allocation_type = 'manual'
     *   - Creates adjustment log entry with type 'reassign'
     *
     * @param int    $studentId    Student to assign
     * @param int    $roomId       Room containing the seat
     * @param string $seatPosition Seat identifier (e.g. "C4")
     * @param int    $examId       Exam ID
     * @return bool
     */
    public function assignToVacantSeat(int $studentId, int $roomId, string $seatPosition, int $examId): bool {
        // Verify seat exists in the room
        $seat = $this->db->fetchOne(
            "SELECT seat_position_id, seat_identifier
             FROM seat_positions
             WHERE room_id = ? AND seat_identifier = ?",
            [$roomId, $seatPosition]
        );
        if (!$seat) {
            return false;
        }

        // Verify seat is vacant for this exam
        $occupant = $this->db->fetchOne(
            "SELECT allocation_id FROM seating_allocation
             WHERE exam_id = ? AND room_id = ? AND seat_position_id = ?",
            [$examId, $roomId, $seat['seat_position_id']]
        );
        if ($occupant) {
            return false;
        }

        // Verify student is not already allocated for this exam
        $existing = $this->db->fetchOne(
            "SELECT allocation_id FROM seating_allocation
             WHERE exam_id = ? AND student_id = ?",
            [$examId, $studentId]
        );
        if ($existing) {
            return false;
        }

        $currentUserId = $_SESSION['user_id'] ?? null;
        $conn = $this->db->getConnection();

        $conn->begin_transaction();
        try {
            // Insert new allocation
            $stmt = $conn->prepare(
                "INSERT INTO seating_allocation
                    (exam_id, student_id, room_id, seat_position_id, seat_identifier,
                     allocation_type, allocated_by)
                 VALUES (?, ?, ?, ?, ?, 'manual', ?)"
            );
            $stmt->bind_param(
                'iiiisi',
                $examId,
                $studentId,
                $roomId,
                $seat['seat_position_id'],
                $seat['seat_identifier'],
                $currentUserId
            );
            $stmt->execute();
            $newAllocationId = $conn->insert_id;
            $stmt->close();

            // Log the reassignment
            $this->insertAdjustmentLog($conn, [
                'allocation_id'     => $newAllocationId,
                'exam_id'           => $examId,
                'student_id'        => $studentId,
                'old_room_id'       => null,
                'new_room_id'       => $roomId,
                'old_seat_position' => null,
                'new_seat_position' => $seat['seat_identifier'],
                'adjusted_by'       => $currentUserId,
                'adjustment_type'   => 'reassign',
            ]);

            $conn->commit();
            return true;
        } catch (Exception $e) {
            $conn->rollback();
            return false;
        }
    }

    /**
     * Remove a student from their seat (delete the allocation).
     *
     * Postconditions:
     *   - Allocation record is deleted
     *   - Creates adjustment log entry with type 'move' (old seat → NULL)
     *
     * @param int $allocationId
     * @return bool
     */
    public function removeFromSeat(int $allocationId): bool {
        // Fetch allocation before deleting for log purposes
        $allocation = $this->db->fetchOne(
            "SELECT allocation_id, exam_id, student_id, room_id, seat_identifier
             FROM seating_allocation WHERE allocation_id = ?",
            [$allocationId]
        );
        if (!$allocation) {
            return false;
        }

        $currentUserId = $_SESSION['user_id'] ?? null;
        $conn = $this->db->getConnection();

        $conn->begin_transaction();
        try {
            // Log before deleting (allocation_id FK will cascade on delete,
            // so we log first while the FK is still valid)
            $this->insertAdjustmentLog($conn, [
                'allocation_id'     => $allocationId,
                'exam_id'           => $allocation['exam_id'],
                'student_id'        => $allocation['student_id'],
                'old_room_id'       => $allocation['room_id'],
                'new_room_id'       => null,
                'old_seat_position' => $allocation['seat_identifier'],
                'new_seat_position' => null,
                'adjusted_by'       => $currentUserId,
                'adjustment_type'   => 'move',
            ]);

            // Delete the allocation
            $stmt = $conn->prepare(
                "DELETE FROM seating_allocation WHERE allocation_id = ?"
            );
            $stmt->bind_param('i', $allocationId);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            $conn->commit();
            return $affected > 0;
        } catch (Exception $e) {
            $conn->rollback();
            return false;
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Insert a row into seat_adjustment_log using a raw connection (for use inside transactions).
     */
    private function insertAdjustmentLog($conn, array $data): void {
        $stmt = $conn->prepare(
            "INSERT INTO seat_adjustment_log
                (allocation_id, exam_id, student_id, old_room_id, new_room_id,
                 old_seat_position, new_seat_position, adjusted_by, adjustment_type)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'iiiiissss',
            $data['allocation_id'],
            $data['exam_id'],
            $data['student_id'],
            $data['old_room_id'],
            $data['new_room_id'],
            $data['old_seat_position'],
            $data['new_seat_position'],
            $data['adjusted_by'],
            $data['adjustment_type']
        );
        $stmt->execute();
        $stmt->close();
    }
}
?>
