<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ErrorLogger.php';

interface SeatAllocationEngineInterface {
    public function allocateSeats(int $examId, array $studentFilters = []): array;
    public function allocateSeatInRoom(int $examId, int $studentId, int $roomId, string $seatPosition): bool;
    public function swapSeats(int $allocationId1, int $allocationId2): bool;
    public function clearSeatAllocation(int $examId): bool;
    public function getSeatAllocation(int $examId): array;
    public function getAvailableSeats(int $examId, int $roomId): array;
}

class SeatAllocationEngine implements SeatAllocationEngineInterface {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * Automatically allocate students to seats for an exam.
     *
     * Preconditions:
     *   - $examId exists in exams table
     *   - All rooms have layout_configured = true
     *   - Total room capacity >= number of students
     *
     * Postconditions:
     *   - Each student assigned to exactly one seat
     *   - Each seat has at most one student
     *   - All allocations have allocation_type = 'auto'
     *   - Returns array with keys: success (bool), message (string), allocated (int)
     *
     * @param int   $examId          Exam to allocate seats for
     * @param array $studentFilters  Optional filters: 'branch', 'semester'
     * @return array {success: bool, message: string, allocated: int}
     */
    public function allocateSeats(int $examId, array $studentFilters = []): array {
        // Step 1: Verify exam exists
        $exam = $this->db->fetchOne(
            "SELECT exam_id FROM exams WHERE exam_id = ?",
            [$examId]
        );
        if (!$exam) {
            return ['success' => false, 'message' => 'Exam not found', 'allocated' => 0];
        }

        // Step 2: Fetch students ordered by roll_no ASC, applying optional filters
        $students = $this->fetchStudents($studentFilters);
        if (empty($students)) {
            return ['success' => false, 'message' => 'No students found', 'allocated' => 0];
        }

        // Step 3: Verify rooms exist and ALL have configured layouts (Req 3.1, 3.2)
        $allRooms = $this->db->fetchAll(
            "SELECT room_no, layout_configured FROM rooms ORDER BY room_no ASC"
        );
        if (empty($allRooms)) {
            return ['success' => false, 'message' => 'No rooms configured in the system', 'allocated' => 0];
        }
        $unconfiguredRooms = array_filter($allRooms, fn($r) => empty($r['layout_configured']));
        if (!empty($unconfiguredRooms)) {
            $roomList = implode(', ', array_map(fn($r) => 'Room ' . $r['room_no'], $unconfiguredRooms));
            return [
                'success'   => false,
                'message'   => "Rooms not configured: $roomList",
                'allocated' => 0,
            ];
        }

        // Step 4: Fetch rooms with layout_configured = true, ordered by room_no ASC
        $rooms = $this->db->fetchAll(
            "SELECT room_id, room_no, building, capacity
             FROM rooms
             WHERE layout_configured = 1
             ORDER BY room_no ASC"
        );
        if (empty($rooms)) {
            return ['success' => false, 'message' => 'No rooms configured in the system', 'allocated' => 0];
        }

        // Step 5: Validate total capacity >= total students
        $totalCapacity = array_sum(array_column($rooms, 'capacity'));
        $totalStudents = count($students);
        if ($totalStudents > $totalCapacity) {
            $shortage = $totalStudents - $totalCapacity;
            return [
                'success'   => false,
                'message'   => "Insufficient capacity. Need $shortage more seats. Students: $totalStudents, Total capacity: $totalCapacity",
                'allocated' => 0,
            ];
        }

        // Step 6: Clear existing allocations for this exam
        $this->clearSeatAllocation($examId);

        // Step 7: Assign students sequentially to seats across rooms (wrapped in a transaction)
        $currentUserId = $_SESSION['user_id'] ?? null;
        $conn = $this->db->getConnection();

        $result = $this->executeWithRetry($conn, function () use (
            $conn, $rooms, $students, $totalStudents, $examId, $currentUserId
        ) {
            $studentIndex  = 0;
            $allocatedCount = 0;

            $stmt = $conn->prepare(
                "INSERT INTO seating_allocation
                    (exam_id, student_id, room_id, seat_position_id, seat_identifier,
                     allocation_type, allocated_by)
                 VALUES (?, ?, ?, ?, ?, 'auto', ?)"
            );
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }

            foreach ($rooms as $room) {
                if ($studentIndex >= $totalStudents) {
                    break;
                }

                // Fetch seat positions ordered by row_label ASC, column_number ASC
                // (uses a separate read outside the write transaction — safe for reads)
                $seatResult = $conn->query(
                    "SELECT seat_position_id, seat_identifier
                     FROM seat_positions
                     WHERE room_id = " . (int)$room['room_id'] . "
                     ORDER BY row_label ASC, column_number ASC"
                );
                if (!$seatResult) {
                    throw new Exception("Failed to fetch seat positions: " . $conn->error);
                }
                $seatPositions = $seatResult->fetch_all(MYSQLI_ASSOC);

                foreach ($seatPositions as $seat) {
                    if ($studentIndex >= $totalStudents) {
                        break;
                    }

                    $student   = $students[$studentIndex];
                    $examIdVal = $examId;
                    $studentId = $student['student_id'];
                    $roomId    = $room['room_id'];
                    $seatPosId = $seat['seat_position_id'];
                    $seatIdent = $seat['seat_identifier'];

                    $stmt->bind_param(
                        'iiiisi',
                        $examIdVal,
                        $studentId,
                        $roomId,
                        $seatPosId,
                        $seatIdent,
                        $currentUserId
                    );
                    $stmt->execute();

                    $allocatedCount++;
                    $studentIndex++;
                }
            }

            $stmt->close();
            return $allocatedCount;
        });

        if ($result === false) {
            return [
                'success'   => false,
                'message'   => 'Allocation failed due to a database error. Please try again.',
                'allocated' => 0,
            ];
        }

        return [
            'success'   => true,
            'message'   => "Successfully allocated $result students",
            'allocated' => $result,
        ];
    }

    /**
     * Manually allocate a specific student to a specific seat in a room.
     *
     * @param int    $examId       Exam ID
     * @param int    $studentId    Student to assign
     * @param int    $roomId       Room containing the seat
     * @param string $seatPosition Seat identifier (e.g. "A1")
     * @return bool True on success
     */
    public function allocateSeatInRoom(int $examId, int $studentId, int $roomId, string $seatPosition): bool {
        // Verify the seat position exists in the given room
        $seat = $this->db->fetchOne(
            "SELECT seat_position_id FROM seat_positions
             WHERE room_id = ? AND seat_identifier = ?",
            [$roomId, $seatPosition]
        );
        if (!$seat) {
            return false;
        }

        // Verify the seat is not already occupied for this exam
        $existing = $this->db->fetchOne(
            "SELECT allocation_id FROM seating_allocation
             WHERE exam_id = ? AND room_id = ? AND seat_position_id = ?",
            [$examId, $roomId, $seat['seat_position_id']]
        );
        if ($existing) {
            return false;
        }

        // Verify the student is not already allocated for this exam
        $studentAlloc = $this->db->fetchOne(
            "SELECT allocation_id FROM seating_allocation
             WHERE exam_id = ? AND student_id = ?",
            [$examId, $studentId]
        );
        if ($studentAlloc) {
            return false;
        }

        $currentUserId = $_SESSION['user_id'] ?? null;

        $id = $this->db->insert('seating_allocation', [
            'exam_id'          => $examId,
            'student_id'       => $studentId,
            'room_id'          => $roomId,
            'seat_position_id' => $seat['seat_position_id'],
            'seat_identifier'  => $seatPosition,
            'allocation_type'  => 'manual',
            'allocated_by'     => $currentUserId,
        ]);

        return $id > 0;
    }

    /**
     * Swap the seats of two allocations atomically.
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
     *   - Two log entries created in seat_adjustment_log
     *
     * @param int $allocationId1
     * @param int $allocationId2
     * @return bool
     */
    public function swapSeats(int $allocationId1, int $allocationId2): bool {
        if ($allocationId1 === $allocationId2) {
            return false;
        }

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
            return false;
        }

        if ($alloc1['exam_id'] !== $alloc2['exam_id']) {
            return false;
        }

        $conn = $this->db->getConnection();
        $currentUserId = $_SESSION['user_id'] ?? null;

        $conn->begin_transaction();
        try {
            // Temporarily nullify alloc1 to avoid unique constraint violation
            $stmt = $conn->prepare(
                "UPDATE seating_allocation
                 SET seat_position_id = NULL, seat_identifier = NULL
                 WHERE allocation_id = ?"
            );
            $stmt->bind_param('i', $allocationId1);
            $stmt->execute();
            $stmt->close();

            // Move alloc2 to alloc1's original seat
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

            // Move alloc1 to alloc2's original seat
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

            // Log swap for alloc1
            $this->insertAdjustmentLog($conn, [
                'allocation_id'      => $allocationId1,
                'exam_id'            => $alloc1['exam_id'],
                'student_id'         => $alloc1['student_id'],
                'old_room_id'        => $alloc1['room_id'],
                'new_room_id'        => $alloc2['room_id'],
                'old_seat_position'  => $alloc1['seat_identifier'],
                'new_seat_position'  => $alloc2['seat_identifier'],
                'adjusted_by'        => $currentUserId,
                'adjustment_type'    => 'swap',
            ]);

            // Log swap for alloc2
            $this->insertAdjustmentLog($conn, [
                'allocation_id'      => $allocationId2,
                'exam_id'            => $alloc2['exam_id'],
                'student_id'         => $alloc2['student_id'],
                'old_room_id'        => $alloc2['room_id'],
                'new_room_id'        => $alloc1['room_id'],
                'old_seat_position'  => $alloc2['seat_identifier'],
                'new_seat_position'  => $alloc1['seat_identifier'],
                'adjusted_by'        => $currentUserId,
                'adjustment_type'    => 'swap',
            ]);

            $conn->commit();
            return true;
        } catch (Exception $e) {
            $conn->rollback();
            return false;
        }
    }

    /**
     * Clear all seat allocations for an exam.
     *
     * @param int $examId
     * @return bool True if rows were deleted (or none existed)
     */
    public function clearSeatAllocation(int $examId): bool {
        $affected = $this->db->delete('seating_allocation', 'exam_id = ?', [$examId]);
        return $affected !== false;
    }

    /**
     * Get all seat allocations for an exam, joined with student and room data.
     *
     * @param int $examId
     * @return array Array of allocation rows
     */
    public function getSeatAllocation(int $examId): array {
        return $this->db->fetchAll(
            "SELECT sa.allocation_id, sa.exam_id, sa.student_id, sa.room_id,
                    sa.seat_position_id, sa.seat_identifier, sa.allocation_type, sa.allocated_by,
                    s.roll_no, s.name AS student_name, s.branch, s.semester,
                    r.room_no, r.building, r.capacity
             FROM seating_allocation sa
             JOIN students s ON sa.student_id = s.student_id
             JOIN rooms r ON sa.room_id = r.room_id
             WHERE sa.exam_id = ?
             ORDER BY r.room_no ASC, sa.seat_identifier ASC",
            [$examId]
        );
    }

    /**
     * Check if an exam has any legacy allocations (NULL seat_position_id).
     *
     * Legacy allocations are those created before the visual seat allocation
     * feature was introduced, where only a room was assigned without a specific seat.
     *
     * @param int $examId
     * @return bool True if any allocation for this exam has NULL seat_position_id
     */
    public function hasLegacyAllocations(int $examId): bool {
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM seating_allocation
             WHERE exam_id = ? AND seat_position_id IS NULL",
            [$examId]
        );
        return isset($result['cnt']) && (int)$result['cnt'] > 0;
    }

    /**
     * Get rooms that have legacy allocations (NULL seat_position_id) for an exam.
     *
     * @param int $examId
     * @return array Array of room rows (room_id, room_no, building, layout_configured)
     */
    public function getLegacyAllocationRooms(int $examId): array {
        return $this->db->fetchAll(
            "SELECT DISTINCT r.room_id, r.room_no, r.building, r.layout_configured
             FROM rooms r
             JOIN seating_allocation sa ON sa.room_id = r.room_id
             WHERE sa.exam_id = ? AND sa.seat_position_id IS NULL
             ORDER BY r.room_no ASC",
            [$examId]
        );
    }

    /**
     * Get all available (unallocated) seats in a room for a given exam.
     *
     * Postconditions:
     *   - Returns seat positions without allocations for the specified exam and room
     *   - Results ordered by row_label ASC, column_number ASC
     *   - Returns empty array if no seats available
     *
     * @param int $examId
     * @param int $roomId
     * @return array Array of seat position rows
     */
    public function getAvailableSeats(int $examId, int $roomId): array {
        return $this->db->fetchAll(
            "SELECT sp.seat_position_id, sp.seat_identifier, sp.row_label, sp.column_number
             FROM seat_positions sp
             LEFT JOIN seating_allocation sa
                ON sa.seat_position_id = sp.seat_position_id
               AND sa.exam_id = ?
               AND sa.room_id = ?
             WHERE sp.room_id = ?
               AND sp.is_active = 1
               AND sa.allocation_id IS NULL
             ORDER BY sp.row_label ASC, sp.column_number ASC",
            [$examId, $roomId, $roomId]
        );
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Execute a callable inside a transaction, retrying up to $maxRetries times on deadlock
     * (MySQL error 1213). Returns the callable's return value on success, or false on failure.
     *
     * @param \mysqli   $conn
     * @param callable  $operation  Receives no arguments; should throw on error.
     * @param int       $maxRetries Maximum retry attempts on deadlock.
     * @return mixed|false
     */
    private function executeWithRetry($conn, callable $operation, int $maxRetries = 3) {
        $attempt = 0;
        while ($attempt < $maxRetries) {
            $conn->begin_transaction();
            try {
                $result = $operation();
                $conn->commit();
                return $result;
            } catch (Exception $e) {
                $conn->rollback();
                // MySQL deadlock error number is 1213
                if ($conn->errno === 1213 && $attempt < $maxRetries - 1) {
                    $attempt++;
                    // Brief pause before retrying to reduce contention
                    usleep(50000 * $attempt); // 50ms, 100ms, ...
                    continue;
                }
                // Req 16.6: Log technical details for non-deadlock (or exhausted-retry) errors
                ErrorLogger::logDatabaseError(
                    'SeatAllocationEngine::executeWithRetry',
                    $e->getMessage()
                );
                return false;
            }
        }
        return false;
    }

    /**
     * Fetch students ordered by roll_no ASC, with optional branch/semester filters.
     */
    private function fetchStudents(array $filters): array {
        $sql    = "SELECT student_id, roll_no, name, branch, semester FROM students WHERE 1=1";
        $params = [];

        if (!empty($filters['branch'])) {
            $sql     .= " AND branch = ?";
            $params[] = $filters['branch'];
        }

        if (!empty($filters['semester'])) {
            $sql     .= " AND semester = ?";
            $params[] = $filters['semester'];
        }

        $sql .= " ORDER BY roll_no ASC";

        return $this->db->fetchAll($sql, $params);
    }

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
