<?php
/**
 * End-to-End Integration Tests for Visual Seat Allocation System
 *
 * Tests complete multi-step workflows that chain all components together:
 *   1. Complete allocation workflow: configure layout → allocate → verify no double-booking
 *   2. Manual adjustment workflow: allocate → move seat → verify log + attendance link
 *   3. Print layout generation: allocate → render seat map → verify HTML content
 *   4. Attendance integration: allocate → mark attendance → move seat → verify student link
 *   5. Concurrent scenario: two users race for same seat → only one wins → consistent state
 *
 * Uses in-memory implementations that chain operations without a real database,
 * following the same pattern as ConcurrentAccessIntegrationTest.php and
 * AttendanceIntegrationTest.php.
 *
 * Validates: All requirements
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// EndToEndWorkflowEngine
//
// In-memory engine that wires together all four components:
//   - RoomLayoutManager  (configure layout, generate seat positions)
//   - SeatAllocationEngine (allocate students to seats)
//   - ManualAdjustmentHandler (move/swap seats, log adjustments)
//   - SeatMapRenderer (render HTML seat grid)
//   - AttendanceTracker (mark attendance, link to allocation)
//
// All state is held in plain PHP arrays — no database required.
// ---------------------------------------------------------------------------

class EndToEndWorkflowEngine
{
    // ---- Rooms ---------------------------------------------------------------
    /** @var array<int, array{room_id:int, room_no:string, building:string, capacity:int, rows:int|null, columns:int|null, layout_configured:bool}> */
    private array $rooms = [];

    // ---- Seat positions ------------------------------------------------------
    /** @var array<int, array{seat_position_id:int, room_id:int, seat_identifier:string, row_label:string, column_number:int}> */
    private array $seatPositions = [];
    private int $nextSeatPositionId = 1;

    // ---- Students ------------------------------------------------------------
    /** @var array<int, array{student_id:int, roll_no:string, name:string}> */
    private array $students = [];

    // ---- Allocations ---------------------------------------------------------
    /** @var array<int, array{allocation_id:int, exam_id:int, student_id:int, room_id:int, seat_position_id:int, seat_identifier:string, allocation_type:string, allocated_by:int}> */
    private array $allocations = [];
    private int $nextAllocationId = 1;

    // ---- Adjustment log ------------------------------------------------------
    /** @var array[] */
    private array $adjustmentLog = [];
    private int $nextLogId = 1;

    // ---- Attendance ----------------------------------------------------------
    /** @var array<int, array{attendance_id:int, allocation_id:int, status:string, marked_at:string}> */
    private array $attendanceRecords = [];
    private int $nextAttendanceId = 1;

    // =========================================================================
    // Room management
    // =========================================================================

    public function addRoom(int $roomId, string $roomNo, string $building, int $capacity): void
    {
        $this->rooms[$roomId] = [
            'room_id'           => $roomId,
            'room_no'           => $roomNo,
            'building'          => $building,
            'capacity'          => $capacity,
            'rows'              => null,
            'columns'           => null,
            'layout_configured' => false,
        ];
    }

    public function addStudent(int $studentId, string $rollNo, string $name): void
    {
        $this->students[$studentId] = [
            'student_id' => $studentId,
            'roll_no'    => $rollNo,
            'name'       => $name,
        ];
    }

    // =========================================================================
    // Component 1: Room Layout Manager
    // =========================================================================

    /**
     * Configure a room layout (rows × columns must equal capacity).
     * Req 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 2.1-2.5, 11.1-11.6
     *
     * @return array{success:bool, message:string, seat_count:int}
     */
    public function configureLayout(int $roomId, int $rows, int $columns): array
    {
        if (!isset($this->rooms[$roomId])) {
            return ['success' => false, 'message' => 'Room not found.', 'seat_count' => 0];
        }

        // Req 11.1-11.4: validate dimensions
        if ($rows < 1 || $rows > 50 || $columns < 1 || $columns > 50) {
            return ['success' => false, 'message' => 'Rows and columns must be between 1 and 50.', 'seat_count' => 0];
        }

        $room = $this->rooms[$roomId];

        // Req 1.2, 1.3: rows × columns must equal capacity
        if ($rows * $columns !== $room['capacity']) {
            return [
                'success' => false,
                'message' => "Layout dimensions ({$rows}×{$columns}=" . ($rows * $columns) . ") don't match room capacity ({$room['capacity']}).",
                'seat_count' => 0,
            ];
        }

        // Req 1.7: clear existing seat positions for this room
        $this->seatPositions = array_filter(
            $this->seatPositions,
            fn($sp) => $sp['room_id'] !== $roomId
        );

        // Req 1.4, 1.5, 2.1-2.5: generate seat positions
        $generated = 0;
        for ($r = 1; $r <= $rows; $r++) {
            $rowLabel = $this->convertToRowLabel($r);
            for ($c = 1; $c <= $columns; $c++) {
                $seatId = $this->nextSeatPositionId++;
                $this->seatPositions[$seatId] = [
                    'seat_position_id' => $seatId,
                    'room_id'          => $roomId,
                    'seat_identifier'  => $rowLabel . $c,
                    'row_label'        => $rowLabel,
                    'column_number'    => $c,
                ];
                $generated++;
            }
        }

        // Req 1.6: mark room as layout_configured
        $this->rooms[$roomId]['rows']               = $rows;
        $this->rooms[$roomId]['columns']            = $columns;
        $this->rooms[$roomId]['layout_configured']  = true;

        return ['success' => true, 'message' => 'Layout configured successfully.', 'seat_count' => $generated];
    }

    /** Req 2.1, 2.2: convert 1-based row index to label (A-Z, then AA-ZZ) */
    private function convertToRowLabel(int $rowIndex): string
    {
        if ($rowIndex <= 26) {
            return chr(64 + $rowIndex);
        }
        $first  = chr(64 + (int) (($rowIndex - 1) / 26));
        $second = chr(64 + (($rowIndex - 1) % 26) + 1);
        return $first . $second;
    }

    // =========================================================================
    // Component 2: Seat Allocation Engine
    // =========================================================================

    /**
     * Allocate students to seats for an exam.
     * Req 3.1-3.10, 8.1-8.6, 12.1-12.5
     *
     * @return array{success:bool, message:string, allocated:int}
     */
    public function allocateSeats(int $examId, int $allocatedBy = 1): array
    {
        // Req 3.1, 3.2: verify all rooms have configured layouts
        $unconfigured = [];
        foreach ($this->rooms as $room) {
            if (!$room['layout_configured']) {
                $unconfigured[] = $room['room_no'];
            }
        }
        if (!empty($unconfigured)) {
            return [
                'success'   => false,
                'message'   => 'Cannot allocate seats. Unconfigured rooms: ' . implode(', ', $unconfigured),
                'allocated' => 0,
            ];
        }

        // Req 3.3: fetch students ordered by roll_no ASC
        $students = array_values($this->students);
        usort($students, fn($a, $b) => strcmp($a['roll_no'], $b['roll_no']));

        if (empty($students)) {
            return ['success' => false, 'message' => 'No students found.', 'allocated' => 0];
        }

        // Req 3.4: fetch rooms ordered by room_no ASC
        $rooms = array_values($this->rooms);
        usort($rooms, fn($a, $b) => strcmp($a['room_no'], $b['room_no']));

        // Req 3.7: validate total capacity
        $totalCapacity = array_sum(array_column($rooms, 'capacity'));
        if (count($students) > $totalCapacity) {
            $shortage = count($students) - $totalCapacity;
            return [
                'success'   => false,
                'message'   => "Insufficient capacity. Students: " . count($students) . ", Seats: {$totalCapacity}. Shortage: {$shortage}.",
                'allocated' => 0,
            ];
        }

        // Req 3.10: clear existing allocations for this exam
        $this->allocations = array_filter(
            $this->allocations,
            fn($a) => $a['exam_id'] !== $examId
        );

        // Req 3.5, 3.6: allocate students sequentially to seats
        $studentIndex  = 0;
        $allocatedCount = 0;

        foreach ($rooms as $room) {
            // Req 3.5: seat positions ordered by row_label ASC, column_number ASC
            $roomSeats = array_filter(
                $this->seatPositions,
                fn($sp) => $sp['room_id'] === $room['room_id']
            );
            usort($roomSeats, fn($a, $b) =>
                strcmp($a['row_label'], $b['row_label']) ?: ($a['column_number'] - $b['column_number'])
            );

            foreach ($roomSeats as $seat) {
                if ($studentIndex >= count($students)) {
                    break 2;
                }
                $student = $students[$studentIndex];
                $allocId = $this->nextAllocationId++;

                // Req 8.1, 8.2: unique seat and student per exam enforced by sequential assignment
                $this->allocations[$allocId] = [
                    'allocation_id'    => $allocId,
                    'exam_id'          => $examId,
                    'student_id'       => $student['student_id'],
                    'room_id'          => $room['room_id'],
                    'seat_position_id' => $seat['seat_position_id'],
                    'seat_identifier'  => $seat['seat_identifier'],
                    'allocation_type'  => 'auto',   // Req 3.8
                    'allocated_by'     => $allocatedBy,
                ];

                $studentIndex++;
                $allocatedCount++;
            }
        }

        return [
            'success'   => true,
            'message'   => "Successfully allocated {$allocatedCount} students.",
            'allocated' => $allocatedCount,  // Req 3.9
        ];
    }

    /**
     * Get available (vacant) seats for an exam in a room.
     * Req 7.1, 7.2, 7.3
     *
     * @return array[]
     */
    public function getAvailableSeats(int $examId, int $roomId): array
    {
        $occupiedSeatPositionIds = [];
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId && $alloc['room_id'] === $roomId) {
                $occupiedSeatPositionIds[] = $alloc['seat_position_id'];
            }
        }

        $available = array_filter(
            $this->seatPositions,
            fn($sp) => $sp['room_id'] === $roomId && !in_array($sp['seat_position_id'], $occupiedSeatPositionIds, true)
        );

        usort($available, fn($a, $b) =>
            strcmp($a['row_label'], $b['row_label']) ?: ($a['column_number'] - $b['column_number'])
        );

        return array_values($available);
    }

    /**
     * Get all allocations for an exam.
     * @return array[]
     */
    public function getAllocationsForExam(int $examId): array
    {
        return array_values(array_filter(
            $this->allocations,
            fn($a) => $a['exam_id'] === $examId
        ));
    }

    /** Get a single allocation by ID. */
    public function getAllocation(int $allocationId): ?array
    {
        return $this->allocations[$allocationId] ?? null;
    }

    // =========================================================================
    // Component 3: Manual Adjustment Handler
    // =========================================================================

    /**
     * Move a student to a different (vacant) seat.
     * Req 5.1-5.7, 10.1-10.7
     *
     * @return array{success:bool, message:string}
     */
    public function moveSeat(int $allocationId, int $newSeatPositionId, int $adjustedBy = 1, string $reason = ''): array
    {
        if (!isset($this->allocations[$allocationId])) {
            return ['success' => false, 'message' => 'Allocation not found.'];
        }

        if (!isset($this->seatPositions[$newSeatPositionId])) {
            return ['success' => false, 'message' => 'Target seat not found.'];
        }

        $allocation = $this->allocations[$allocationId];
        $targetSeat = $this->seatPositions[$newSeatPositionId];

        // Req 5.1: verify target seat is vacant for this exam
        foreach ($this->allocations as $id => $alloc) {
            if ($id !== $allocationId
                && $alloc['exam_id'] === $allocation['exam_id']
                && $alloc['seat_position_id'] === $newSeatPositionId
            ) {
                // Req 5.2: occupied — reject with occupying student info
                $occupier = $this->students[$alloc['student_id']] ?? [];
                return [
                    'success' => false,
                    'message' => "Seat {$targetSeat['seat_identifier']} is already occupied by "
                        . ($occupier['name'] ?? 'unknown') . " (" . ($occupier['roll_no'] ?? '') . ").",
                ];
            }
        }

        $oldSeatIdentifier = $allocation['seat_identifier'];
        $oldRoomId         = $allocation['room_id'];

        // Req 5.3, 5.4, 5.5: update allocation
        $this->allocations[$allocationId]['room_id']          = $targetSeat['room_id'];
        $this->allocations[$allocationId]['seat_position_id'] = $newSeatPositionId;
        $this->allocations[$allocationId]['seat_identifier']  = $targetSeat['seat_identifier'];
        $this->allocations[$allocationId]['allocation_type']  = 'manual';
        $this->allocations[$allocationId]['allocated_by']     = $adjustedBy;

        // Req 5.6, 10.1-10.7: create adjustment log entry
        $this->adjustmentLog[] = [
            'log_id'            => $this->nextLogId++,
            'allocation_id'     => $allocationId,
            'exam_id'           => $allocation['exam_id'],
            'student_id'        => $allocation['student_id'],
            'old_room_id'       => $oldRoomId,
            'new_room_id'       => $targetSeat['room_id'],
            'old_seat_position' => $oldSeatIdentifier,
            'new_seat_position' => $targetSeat['seat_identifier'],
            'adjusted_by'       => $adjustedBy,
            'reason'            => $reason,
            'adjustment_type'   => 'move',
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        return ['success' => true, 'message' => 'Seat moved successfully.'];
    }

    /**
     * Swap the seats of two students atomically.
     * Req 6.1-6.7, 10.1-10.7
     *
     * @return array{success:bool, message:string}
     */
    public function swapSeats(int $allocationId1, int $allocationId2, int $adjustedBy = 1): array
    {
        // Req 6.1: both must exist
        if (!isset($this->allocations[$allocationId1]) || !isset($this->allocations[$allocationId2])) {
            return ['success' => false, 'message' => 'Invalid allocation ID(s).'];
        }

        $a1 = $this->allocations[$allocationId1];
        $a2 = $this->allocations[$allocationId2];

        // Req 6.2, 6.3: must belong to same exam
        if ($a1['exam_id'] !== $a2['exam_id']) {
            return ['success' => false, 'message' => 'Cannot swap seats across different exams.'];
        }

        // Req 6.4: exchange seat positions atomically
        $this->allocations[$allocationId1]['room_id']          = $a2['room_id'];
        $this->allocations[$allocationId1]['seat_position_id'] = $a2['seat_position_id'];
        $this->allocations[$allocationId1]['seat_identifier']  = $a2['seat_identifier'];
        $this->allocations[$allocationId1]['allocation_type']  = 'manual';  // Req 6.5
        $this->allocations[$allocationId1]['allocated_by']     = $adjustedBy;

        $this->allocations[$allocationId2]['room_id']          = $a1['room_id'];
        $this->allocations[$allocationId2]['seat_position_id'] = $a1['seat_position_id'];
        $this->allocations[$allocationId2]['seat_identifier']  = $a1['seat_identifier'];
        $this->allocations[$allocationId2]['allocation_type']  = 'manual';  // Req 6.5
        $this->allocations[$allocationId2]['allocated_by']     = $adjustedBy;

        // Req 6.6, 10.1-10.7: two log entries
        $this->adjustmentLog[] = [
            'log_id'            => $this->nextLogId++,
            'allocation_id'     => $allocationId1,
            'exam_id'           => $a1['exam_id'],
            'student_id'        => $a1['student_id'],
            'old_room_id'       => $a1['room_id'],
            'new_room_id'       => $a2['room_id'],
            'old_seat_position' => $a1['seat_identifier'],
            'new_seat_position' => $a2['seat_identifier'],
            'adjusted_by'       => $adjustedBy,
            'reason'            => null,
            'adjustment_type'   => 'swap',
            'created_at'        => date('Y-m-d H:i:s'),
        ];
        $this->adjustmentLog[] = [
            'log_id'            => $this->nextLogId++,
            'allocation_id'     => $allocationId2,
            'exam_id'           => $a2['exam_id'],
            'student_id'        => $a2['student_id'],
            'old_room_id'       => $a2['room_id'],
            'new_room_id'       => $a1['room_id'],
            'old_seat_position' => $a2['seat_identifier'],
            'new_seat_position' => $a1['seat_identifier'],
            'adjusted_by'       => $adjustedBy,
            'reason'            => null,
            'adjustment_type'   => 'swap',
            'created_at'        => date('Y-m-d H:i:s'),
        ];

        return ['success' => true, 'message' => 'Seats swapped successfully.'];
    }

    /** @return array[] */
    public function getAdjustmentLog(): array
    {
        return $this->adjustmentLog;
    }

    // =========================================================================
    // Component 4: Seat Map Renderer
    // =========================================================================

    /**
     * Render an HTML seat grid for a room and exam.
     * Req 4.1-4.8, 9.1-9.5
     *
     * @return string HTML
     */
    public function renderSeatMap(int $roomId, int $examId): string
    {
        if (!isset($this->rooms[$roomId])) {
            return "<div class='error'>Room not found.</div>";
        }

        $room = $this->rooms[$roomId];

        // Req 4.8: room must have configured layout
        if (!$room['layout_configured']) {
            return "<div class='error'>Room layout not configured.</div>";
        }

        // Fetch seat positions ordered by row_label, column_number
        $seats = array_filter($this->seatPositions, fn($sp) => $sp['room_id'] === $roomId);
        usort($seats, fn($a, $b) =>
            strcmp($a['row_label'], $b['row_label']) ?: ($a['column_number'] - $b['column_number'])
        );

        // Build allocation map: seat_position_id → allocation+student
        $allocationMap = [];
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId && $alloc['room_id'] === $roomId) {
                $student = $this->students[$alloc['student_id']] ?? [];
                $allocationMap[$alloc['seat_position_id']] = [
                    'roll_no'       => $student['roll_no'] ?? '',
                    'student_name'  => $student['name'] ?? '',
                    'allocation_id' => $alloc['allocation_id'],
                    'student_id'    => $alloc['student_id'],
                ];
            }
        }

        // Req 4.1, 4.7: CSS Grid layout
        $cols = $room['columns'];
        $html = "<div class='seat-grid' style='grid-template-columns: repeat({$cols}, 1fr);'>";

        foreach ($seats as $seat) {
            $sid = $seat['seat_position_id'];
            $identifier = htmlspecialchars($seat['seat_identifier']);

            if (isset($allocationMap[$sid])) {
                $s = $allocationMap[$sid];
                // Req 4.2, 4.3, 4.5: occupied seat with blue styling
                $rollNo = htmlspecialchars($s['roll_no']);
                $name   = htmlspecialchars($s['student_name']);
                $html  .= "<div class='seat-block occupied' data-seat-id='{$identifier}'"
                        . " data-allocation-id='{$s['allocation_id']}' data-student-id='{$s['student_id']}'>"
                        . "<div class='seat-number'>{$identifier}</div>"
                        . "<div class='seat-info'>{$rollNo}<br>{$name}</div>"
                        . "</div>";
            } else {
                // Req 4.2, 4.4, 4.6: vacant seat with gray styling
                $html .= "<div class='seat-block vacant' data-seat-id='{$identifier}'>"
                       . "<div class='seat-number'>{$identifier}</div>"
                       . "<div class='seat-info'>Vacant</div>"
                       . "</div>";
            }
        }

        $html .= "</div>";
        return $html;
    }

    /**
     * Render a printable seat map for all rooms in an exam.
     * Req 9.1-9.5
     *
     * @return string HTML
     */
    public function renderPrintableMap(int $examId): string
    {
        $html = "<div class='print-layout'>";

        // Req 9.1: include all rooms for the exam
        $examRoomIds = array_unique(array_column(
            array_filter($this->allocations, fn($a) => $a['exam_id'] === $examId),
            'room_id'
        ));

        foreach ($examRoomIds as $roomId) {
            $room = $this->rooms[$roomId] ?? null;
            if ($room === null) {
                continue;
            }

            // Req 9.3: include room number and building
            $html .= "<div class='print-room'>";
            $html .= "<h2>Room: " . htmlspecialchars($room['room_no'])
                   . " | Building: " . htmlspecialchars($room['building']) . "</h2>";

            // Req 9.4: seat identifiers and student info
            $html .= $this->renderSeatMap($roomId, $examId);
            $html .= "</div>";
        }

        $html .= "</div>";
        return $html;
    }

    // =========================================================================
    // Component 5: Attendance Tracker
    // =========================================================================

    /**
     * Mark attendance for a student allocation.
     * Req 18.2
     *
     * @return int attendance_id
     */
    public function markAttendance(int $allocationId, string $status): int
    {
        if (isset($this->attendanceRecords[$allocationId])) {
            $this->attendanceRecords[$allocationId]['status']    = $status;
            $this->attendanceRecords[$allocationId]['marked_at'] = date('Y-m-d H:i:s');
            return $this->attendanceRecords[$allocationId]['attendance_id'];
        }

        $attendanceId = $this->nextAttendanceId++;
        $this->attendanceRecords[$allocationId] = [
            'attendance_id' => $attendanceId,
            'allocation_id' => $allocationId,
            'status'        => $status,
            'marked_at'     => date('Y-m-d H:i:s'),
        ];
        return $attendanceId;
    }

    /**
     * Get attendance record for an allocation.
     * Req 18.1, 18.2, 18.3
     */
    public function getAttendanceRecord(int $allocationId): ?array
    {
        $record = $this->attendanceRecords[$allocationId] ?? null;
        if ($record === null) {
            return null;
        }

        $alloc   = $this->allocations[$allocationId] ?? null;
        $student = $alloc ? ($this->students[$alloc['student_id']] ?? []) : [];
        $room    = $alloc ? ($this->rooms[$alloc['room_id']] ?? []) : [];

        return array_merge($record, [
            'seat_identifier' => $alloc['seat_identifier'] ?? null,
            'room_no'         => $room['room_no'] ?? null,
            'roll_no'         => $student['roll_no'] ?? null,
            'student_name'    => $student['name'] ?? null,
        ]);
    }

    // =========================================================================
    // Helpers / Accessors
    // =========================================================================

    public function getRoom(int $roomId): ?array
    {
        return $this->rooms[$roomId] ?? null;
    }

    public function getSeatPositionsForRoom(int $roomId): array
    {
        return array_values(array_filter(
            $this->seatPositions,
            fn($sp) => $sp['room_id'] === $roomId
        ));
    }

    public function getTotalAllocations(): int
    {
        return count($this->allocations);
    }

    public function getAllStudents(): array
    {
        return $this->students;
    }
}

// ---------------------------------------------------------------------------
// ConcurrentSeatEngine
//
// Lightweight engine for concurrent-access scenarios (Workflow 5).
// Models the optimistic-locking pattern: pre-check → in-transaction commit.
// ---------------------------------------------------------------------------

class ConcurrentSeatEngine
{
    /** @var array<int, array{occupied:bool, allocated_to:int|null, exam_id:int}> */
    private array $seats = [];

    /** @var array<int, array{seat_id:int, user_id:int, student_id:int, exam_id:int}> */
    private array $allocations = [];

    private int $nextAllocId = 1;

    /** @var string[] */
    private array $log = [];

    /**
     * @param array<int, int> $seatExamMap  seat_id => exam_id
     */
    public function __construct(array $seatExamMap)
    {
        foreach ($seatExamMap as $seatId => $examId) {
            $this->seats[$seatId] = ['occupied' => false, 'allocated_to' => null, 'exam_id' => $examId];
        }
    }

    /** Pre-check: seat appears vacant before any transaction commits. */
    public function preCheckVacant(int $seatId): bool
    {
        return isset($this->seats[$seatId]) && !$this->seats[$seatId]['occupied'];
    }

    /**
     * In-transaction allocation with optimistic locking re-verification.
     * Req 19.1, 19.3
     *
     * @return array{success:bool, message:string, allocation_id:int|null}
     */
    public function allocateInTransaction(int $seatId, int $userId, int $studentId): array
    {
        if (!isset($this->seats[$seatId])) {
            return ['success' => false, 'message' => 'Seat does not exist.', 'allocation_id' => null];
        }

        // In-transaction re-verification (SELECT FOR UPDATE equivalent)
        if ($this->seats[$seatId]['occupied']) {
            $this->log[] = "CONFLICT: user $userId failed on seat $seatId — already occupied";
            return [
                'success'       => false,
                'message'       => 'Seat is no longer available. Another user may have just assigned it.',
                'allocation_id' => null,
            ];
        }

        $allocId = $this->nextAllocId++;
        $this->seats[$seatId]['occupied']     = true;
        $this->seats[$seatId]['allocated_to'] = $userId;
        $this->allocations[$allocId] = [
            'seat_id'    => $seatId,
            'user_id'    => $userId,
            'student_id' => $studentId,
            'exam_id'    => $this->seats[$seatId]['exam_id'],
        ];
        $this->log[] = "COMMIT: user $userId allocated seat $seatId (alloc_id=$allocId)";

        return ['success' => true, 'message' => 'Seat allocated successfully.', 'allocation_id' => $allocId];
    }

    public function isSeatOccupied(int $seatId): bool
    {
        return isset($this->seats[$seatId]) && $this->seats[$seatId]['occupied'];
    }

    public function getAllocatedUser(int $seatId): ?int
    {
        return $this->seats[$seatId]['allocated_to'] ?? null;
    }

    public function getTotalAllocations(): int
    {
        return count($this->allocations);
    }

    public function getAllAllocations(): array
    {
        return $this->allocations;
    }

    public function getLog(): array
    {
        return $this->log;
    }
}

// ---------------------------------------------------------------------------
// EndToEndIntegrationTest
// ---------------------------------------------------------------------------

class EndToEndIntegrationTest extends TestCase
{
    // =========================================================================
    // Workflow 1: Complete Allocation Workflow
    //
    // configure room layout → allocate students → verify all students have seats
    // → verify no double-booking
    //
    // Validates: Requirements 1.1-1.7, 2.1-2.5, 3.1-3.10, 8.1-8.6
    // =========================================================================

    /**
     * Full allocation workflow with a single room.
     * Validates: Requirements 1.1-1.7, 3.1-3.10, 8.1, 8.2
     */
    public function testWorkflow1_CompleteAllocation_SingleRoom(): void
    {
        $engine = new EndToEndWorkflowEngine();

        // Step 1: Add room (capacity 6 = 2×3)
        $engine->addRoom(1, '101', 'Main', 6);

        // Step 2: Add students
        for ($i = 1; $i <= 6; $i++) {
            $engine->addStudent($i, sprintf('CS%03d', $i), "Student $i");
        }

        // Step 3: Configure layout
        $layoutResult = $engine->configureLayout(1, 2, 3);
        $this->assertTrue($layoutResult['success'], 'Layout configuration must succeed');
        $this->assertSame(6, $layoutResult['seat_count'], 'Must generate 6 seat positions');

        // Verify room is marked as configured
        $room = $engine->getRoom(1);
        $this->assertTrue($room['layout_configured'], 'Room must be marked as layout_configured');
        $this->assertSame(2, $room['rows']);
        $this->assertSame(3, $room['columns']);

        // Verify seat identifiers follow [A-Z][0-9]+ pattern (Req 1.5, 2.3)
        $seats = $engine->getSeatPositionsForRoom(1);
        $this->assertCount(6, $seats);
        $identifiers = array_column($seats, 'seat_identifier');
        $this->assertSame(['A1', 'A2', 'A3', 'B1', 'B2', 'B3'], $identifiers);

        // Step 4: Allocate students
        $allocResult = $engine->allocateSeats(1);
        $this->assertTrue($allocResult['success'], 'Allocation must succeed');
        $this->assertSame(6, $allocResult['allocated'], 'All 6 students must be allocated');

        // Step 5: Verify all students have seats (Req 3.9, 8.2)
        $allocations = $engine->getAllocationsForExam(1);
        $this->assertCount(6, $allocations, 'Must have 6 allocation records');

        $studentIds = array_column($allocations, 'student_id');
        sort($studentIds);
        $this->assertSame([1, 2, 3, 4, 5, 6], $studentIds, 'Every student must have exactly one seat');

        // Step 6: Verify no double-booking (Req 8.1)
        $seatPositionIds = array_column($allocations, 'seat_position_id');
        $this->assertCount(
            count($seatPositionIds),
            array_unique($seatPositionIds),
            'No two students may share the same seat'
        );

        // Step 7: Verify allocation type is 'auto' (Req 3.8)
        foreach ($allocations as $alloc) {
            $this->assertSame('auto', $alloc['allocation_type'], 'Auto-allocation must be marked as auto');
        }
    }

    /**
     * Full allocation workflow with multiple rooms — students fill rooms in order.
     * Validates: Requirements 3.3, 3.4, 3.5, 3.6, 8.1, 8.2
     */
    public function testWorkflow1_CompleteAllocation_MultipleRooms(): void
    {
        $engine = new EndToEndWorkflowEngine();

        // Two rooms: 101 (4 seats = 2×2), 102 (6 seats = 2×3)
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->addRoom(2, '102', 'Main', 6);

        // 8 students (fills both rooms exactly)
        for ($i = 1; $i <= 8; $i++) {
            $engine->addStudent($i, sprintf('CS%03d', $i), "Student $i");
        }

        $engine->configureLayout(1, 2, 2);
        $engine->configureLayout(2, 2, 3);

        $result = $engine->allocateSeats(1);
        $this->assertTrue($result['success']);
        $this->assertSame(8, $result['allocated']);

        $allocations = $engine->getAllocationsForExam(1);
        $this->assertCount(8, $allocations);

        // Req 3.4: rooms filled in room_no order — room 101 first
        $room1Allocs = array_filter($allocations, fn($a) => $a['room_id'] === 1);
        $room2Allocs = array_filter($allocations, fn($a) => $a['room_id'] === 2);
        $this->assertCount(4, $room1Allocs, 'Room 101 must have 4 allocations');
        $this->assertCount(4, $room2Allocs, 'Room 102 must have 4 allocations');

        // Req 3.3: students assigned in roll_no order
        usort($allocations, fn($a, $b) => $a['allocation_id'] - $b['allocation_id']);
        $this->assertSame(1, $allocations[0]['student_id'], 'First student (CS001) must be allocated first');
        $this->assertSame(8, $allocations[7]['student_id'], 'Last student (CS008) must be allocated last');

        // No double-booking across rooms
        $seatPositionIds = array_column($allocations, 'seat_position_id');
        $this->assertCount(count($seatPositionIds), array_unique($seatPositionIds));
    }

    /**
     * Allocation fails when rooms are not configured.
     * Validates: Requirements 3.1, 3.2
     */
    public function testWorkflow1_AllocationFailsWithUnconfiguredRoom(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 6);
        $engine->addStudent(1, 'CS001', 'Alice');

        // Do NOT configure layout
        $result = $engine->allocateSeats(1);

        $this->assertFalse($result['success'], 'Allocation must fail when room has no layout');
        $this->assertStringContainsString('101', $result['message'], 'Error must name the unconfigured room');
        $this->assertSame(0, $result['allocated']);
    }

    /**
     * Allocation fails when students exceed total capacity.
     * Validates: Requirements 3.7, 12.5
     */
    public function testWorkflow1_AllocationFailsWithInsufficientCapacity(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);

        // 6 students but only 4 seats
        for ($i = 1; $i <= 6; $i++) {
            $engine->addStudent($i, sprintf('CS%03d', $i), "Student $i");
        }

        $result = $engine->allocateSeats(1);

        $this->assertFalse($result['success'], 'Allocation must fail when students exceed capacity');
        $this->assertStringContainsString('Shortage', $result['message']);
        $this->assertSame(0, $result['allocated']);
    }

    /**
     * Layout configuration rejects mismatched dimensions.
     * Validates: Requirements 1.2, 1.3, 11.1-11.4
     */
    public function testWorkflow1_LayoutConfigurationValidation(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 6);

        // 2×4 = 8 ≠ 6
        $result = $engine->configureLayout(1, 2, 4);
        $this->assertFalse($result['success'], 'Layout with wrong dimensions must be rejected');
        $this->assertStringContainsString("don't match", $result['message']);

        // Out-of-range dimensions
        $result2 = $engine->configureLayout(1, 0, 6);
        $this->assertFalse($result2['success'], 'Zero rows must be rejected');

        $result3 = $engine->configureLayout(1, 51, 1);
        $this->assertFalse($result3['success'], 'Rows > 50 must be rejected');
    }

    /**
     * Reallocation clears previous allocations before creating new ones.
     * Validates: Requirement 3.10
     */
    public function testWorkflow1_ReallocationClearsPreviousAllocations(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);

        for ($i = 1; $i <= 4; $i++) {
            $engine->addStudent($i, sprintf('CS%03d', $i), "Student $i");
        }

        // First allocation
        $r1 = $engine->allocateSeats(1);
        $this->assertTrue($r1['success']);
        $firstAllocIds = array_column($engine->getAllocationsForExam(1), 'allocation_id');

        // Second allocation (re-run)
        $r2 = $engine->allocateSeats(1);
        $this->assertTrue($r2['success']);
        $secondAllocIds = array_column($engine->getAllocationsForExam(1), 'allocation_id');

        // Old allocation IDs must not appear in the new set
        $overlap = array_intersect($firstAllocIds, $secondAllocIds);
        $this->assertEmpty($overlap, 'Previous allocations must be cleared before reallocation');
        $this->assertCount(4, $secondAllocIds, 'New allocation must still have 4 records');
    }

    // =========================================================================
    // Workflow 2: Manual Adjustment Workflow
    //
    // allocate → move a seat → verify seat changed → verify log entry created
    // → verify attendance still linked
    //
    // Validates: Requirements 5.1-5.7, 6.1-6.7, 10.1-10.7
    // =========================================================================

    /**
     * Move a student to a vacant seat — allocation updated, log entry created.
     * Validates: Requirements 5.1, 5.3, 5.4, 5.5, 5.6, 10.1-10.7
     */
    public function testWorkflow2_MoveSeat_UpdatesAllocationAndCreatesLog(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);
        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');

        $engine->allocateSeats(1);

        $allocations = $engine->getAllocationsForExam(1);
        // Alice is in A1, Bob is in A2 (ordered by roll_no)
        usort($allocations, fn($a, $b) => $a['allocation_id'] - $b['allocation_id']);
        $aliceAllocId = $allocations[0]['allocation_id'];
        $aliceOldSeat = $allocations[0]['seat_identifier'];

        // Find a vacant seat (B1 or B2)
        $available = $engine->getAvailableSeats(1, 1);
        $this->assertNotEmpty($available, 'There must be vacant seats to move to');
        $targetSeatPositionId = $available[0]['seat_position_id'];
        $targetSeatIdentifier = $available[0]['seat_identifier'];

        // Move Alice to the vacant seat
        $moveResult = $engine->moveSeat($aliceAllocId, $targetSeatPositionId, 99);
        $this->assertTrue($moveResult['success'], 'Move to vacant seat must succeed');

        // Verify allocation updated (Req 5.3)
        $updated = $engine->getAllocation($aliceAllocId);
        $this->assertSame($targetSeatIdentifier, $updated['seat_identifier'], 'Seat identifier must be updated');
        $this->assertSame($targetSeatPositionId, $updated['seat_position_id'], 'Seat position ID must be updated');

        // Verify allocation_type is 'manual' (Req 5.4)
        $this->assertSame('manual', $updated['allocation_type'], 'Moved allocation must be marked as manual');

        // Verify allocated_by is recorded (Req 5.5)
        $this->assertSame(99, $updated['allocated_by'], 'User ID must be recorded');

        // Verify log entry created (Req 5.6, 10.1-10.7)
        $log = $engine->getAdjustmentLog();
        $this->assertCount(1, $log, 'Exactly one log entry must be created');
        $this->assertSame('move', $log[0]['adjustment_type']);
        $this->assertSame($aliceAllocId, $log[0]['allocation_id']);
        $this->assertSame($aliceOldSeat, $log[0]['old_seat_position']);
        $this->assertSame($targetSeatIdentifier, $log[0]['new_seat_position']);
        $this->assertSame(99, $log[0]['adjusted_by']);
        $this->assertNotEmpty($log[0]['created_at'], 'Log must have a timestamp');
    }

    /**
     * Move to an occupied seat is rejected.
     * Validates: Requirements 5.1, 5.2
     */
    public function testWorkflow2_MoveToOccupiedSeat_IsRejected(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);
        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');

        $engine->allocateSeats(1);

        $allocations = $engine->getAllocationsForExam(1);
        usort($allocations, fn($a, $b) => $a['allocation_id'] - $b['allocation_id']);
        $aliceAllocId = $allocations[0]['allocation_id'];
        $bobSeatPosId = $allocations[1]['seat_position_id'];
        $aliceOrigSeat = $allocations[0]['seat_identifier'];

        // Try to move Alice into Bob's seat
        $result = $engine->moveSeat($aliceAllocId, $bobSeatPosId);
        $this->assertFalse($result['success'], 'Move to occupied seat must fail');
        $this->assertStringContainsString('occupied', strtolower($result['message']));

        // Alice must remain at original seat
        $alice = $engine->getAllocation($aliceAllocId);
        $this->assertSame($aliceOrigSeat, $alice['seat_identifier'], 'Alice must remain at original seat');

        // No log entry must be created
        $this->assertEmpty($engine->getAdjustmentLog(), 'No log entry for failed move');
    }

    /**
     * Swap two students' seats — both allocations updated, two log entries created.
     * Validates: Requirements 6.1-6.7, 10.1-10.7
     */
    public function testWorkflow2_SwapSeats_ExchangesPositionsAndCreatesLogs(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);
        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');

        $engine->allocateSeats(1);

        $allocations = $engine->getAllocationsForExam(1);
        usort($allocations, fn($a, $b) => $a['allocation_id'] - $b['allocation_id']);
        $aliceAllocId = $allocations[0]['allocation_id'];
        $bobAllocId   = $allocations[1]['allocation_id'];
        $aliceOldSeat = $allocations[0]['seat_identifier'];
        $bobOldSeat   = $allocations[1]['seat_identifier'];

        // Swap Alice and Bob
        $swapResult = $engine->swapSeats($aliceAllocId, $bobAllocId, 99);
        $this->assertTrue($swapResult['success'], 'Swap must succeed');

        // Req 6.4: positions exchanged
        $alice = $engine->getAllocation($aliceAllocId);
        $bob   = $engine->getAllocation($bobAllocId);
        $this->assertSame($bobOldSeat, $alice['seat_identifier'], 'Alice must now be in Bob\'s old seat');
        $this->assertSame($aliceOldSeat, $bob['seat_identifier'], 'Bob must now be in Alice\'s old seat');

        // Req 6.5: both marked as manual
        $this->assertSame('manual', $alice['allocation_type']);
        $this->assertSame('manual', $bob['allocation_type']);

        // Req 6.6: two log entries
        $log = $engine->getAdjustmentLog();
        $this->assertCount(2, $log, 'Exactly two log entries must be created for a swap');
        $types = array_column($log, 'adjustment_type');
        $this->assertSame(['swap', 'swap'], $types, 'Both log entries must have type swap');
    }

    /**
     * Swap across different exams is rejected.
     * Validates: Requirements 6.2, 6.3
     */
    public function testWorkflow2_SwapAcrossDifferentExams_IsRejected(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 2);
        $engine->configureLayout(1, 1, 2);
        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');

        // Allocate for exam 1
        $engine->allocateSeats(1);
        $exam1Allocs = $engine->getAllocationsForExam(1);

        // Allocate for exam 2 (re-uses same students/room)
        $engine->allocateSeats(2);
        $exam2Allocs = $engine->getAllocationsForExam(2);

        $allocId1 = $exam1Allocs[0]['allocation_id'];
        $allocId2 = $exam2Allocs[0]['allocation_id'];

        $result = $engine->swapSeats($allocId1, $allocId2);
        $this->assertFalse($result['success'], 'Swap across different exams must fail');
        $this->assertStringContainsString('different exams', $result['message']);
    }

    // =========================================================================
    // Workflow 3: Print Layout Generation
    //
    // allocate → render seat map → verify HTML contains correct seat count
    // and student info
    //
    // Validates: Requirements 4.1-4.8, 9.1-9.5
    // =========================================================================

    /**
     * Rendered seat map contains correct seat count and student info.
     * Validates: Requirements 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7
     */
    public function testWorkflow3_RenderSeatMap_ContainsCorrectSeatCountAndStudentInfo(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 6);
        $engine->configureLayout(1, 2, 3);

        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');
        // Only 2 students — 4 seats remain vacant

        $engine->allocateSeats(1);

        $html = $engine->renderSeatMap(1, 1);

        // Req 4.1: CSS Grid with correct column count
        $this->assertStringContainsString("grid-template-columns: repeat(3, 1fr)", $html);

        // Req 4.1: exactly 6 seat blocks (2×3)
        $this->assertSame(6, substr_count($html, "class='seat-block"), 'Must render 6 seat blocks');

        // Req 4.3: occupied seats show student info
        $this->assertStringContainsString('CS001', $html, 'Alice\'s roll number must appear');
        $this->assertStringContainsString('Alice', $html, 'Alice\'s name must appear');
        $this->assertStringContainsString('CS002', $html, 'Bob\'s roll number must appear');
        $this->assertStringContainsString('Bob', $html, 'Bob\'s name must appear');

        // Req 4.4: vacant seats show "Vacant"
        $this->assertSame(4, substr_count($html, 'Vacant'), 'Must show 4 vacant seats');

        // Req 4.5: occupied seats have 'occupied' CSS class
        $this->assertSame(2, substr_count($html, "class='seat-block occupied'"), '2 occupied seats');

        // Req 4.6: vacant seats have 'vacant' CSS class
        $this->assertSame(4, substr_count($html, "class='seat-block vacant'"), '4 vacant seats');

        // Req 4.2: seat identifiers displayed
        foreach (['A1', 'A2', 'A3', 'B1', 'B2', 'B3'] as $id) {
            $this->assertStringContainsString("data-seat-id='{$id}'", $html, "Seat $id must appear");
        }
    }

    /**
     * Unconfigured room returns error div instead of grid.
     * Validates: Requirement 4.8
     */
    public function testWorkflow3_UnconfiguredRoom_ReturnsErrorDiv(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 6);
        // Do NOT configure layout

        $html = $engine->renderSeatMap(1, 1);

        $this->assertStringContainsString('error', $html, 'Must return error for unconfigured room');
        $this->assertStringNotContainsString('seat-block', $html, 'Must not render seat blocks');
    }

    /**
     * Printable map includes all rooms with room numbers and building info.
     * Validates: Requirements 9.1, 9.3, 9.4, 9.5
     */
    public function testWorkflow3_PrintableMap_IncludesAllRoomsWithInfo(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Block A', 4);
        $engine->addRoom(2, '102', 'Block B', 4);
        $engine->configureLayout(1, 2, 2);
        $engine->configureLayout(2, 2, 2);

        for ($i = 1; $i <= 6; $i++) {
            $engine->addStudent($i, sprintf('CS%03d', $i), "Student $i");
        }

        $engine->allocateSeats(1);

        $html = $engine->renderPrintableMap(1);

        // Req 9.1: all rooms included
        $this->assertStringContainsString('101', $html, 'Room 101 must appear in printable map');
        $this->assertStringContainsString('102', $html, 'Room 102 must appear in printable map');

        // Req 9.3: building info included
        $this->assertStringContainsString('Block A', $html, 'Building Block A must appear');
        $this->assertStringContainsString('Block B', $html, 'Building Block B must appear');

        // Req 9.4: seat identifiers and student info
        $this->assertStringContainsString('CS001', $html, 'Student CS001 must appear in printable map');
        $this->assertStringContainsString('A1', $html, 'Seat A1 must appear in printable map');

        // Req 9.1: print-layout wrapper present
        $this->assertStringContainsString("class='print-layout'", $html);
    }

    /**
     * Seat map HTML escapes student names to prevent XSS.
     * Validates: Requirement 14.3
     */
    public function testWorkflow3_SeatMapEscapesHtmlInStudentNames(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 2);
        $engine->configureLayout(1, 1, 2);
        $engine->addStudent(1, 'CS001', '<script>alert("xss")</script>');

        $engine->allocateSeats(1);

        $html = $engine->renderSeatMap(1, 1);

        $this->assertStringNotContainsString('<script>', $html, 'Raw script tags must not appear in HTML');
        $this->assertStringContainsString('&lt;script&gt;', $html, 'Script tags must be HTML-escaped');
    }

    // =========================================================================
    // Workflow 4: Attendance Integration
    //
    // allocate → mark attendance → move seat → verify attendance still linked
    // to student (not seat)
    //
    // Validates: Requirements 18.1-18.4
    // =========================================================================

    /**
     * Attendance record is linked to allocation_id (not seat_position_id).
     * After a seat move, attendance remains linked to the same student.
     * Validates: Requirements 18.2, 18.4
     */
    public function testWorkflow4_AttendanceLinkedToStudent_SurvivesSeatMove(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);
        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');

        $engine->allocateSeats(1);

        $allocations = $engine->getAllocationsForExam(1);
        usort($allocations, fn($a, $b) => $a['allocation_id'] - $b['allocation_id']);
        $aliceAllocId = $allocations[0]['allocation_id'];
        $aliceOrigSeat = $allocations[0]['seat_identifier'];

        // Mark Alice as present (Req 18.2)
        $attendanceId = $engine->markAttendance($aliceAllocId, 'Present');
        $this->assertIsInt($attendanceId, 'markAttendance must return an attendance_id');

        // Verify attendance record shows seat info (Req 18.1, 18.3)
        $record = $engine->getAttendanceRecord($aliceAllocId);
        $this->assertNotNull($record);
        $this->assertSame('Present', $record['status']);
        $this->assertSame($aliceOrigSeat, $record['seat_identifier'], 'Attendance must show seat identifier');
        $this->assertSame('101', $record['room_no'], 'Attendance must show room number');
        $this->assertSame('CS001', $record['roll_no']);

        // Move Alice to a vacant seat (Req 18.4)
        $available = $engine->getAvailableSeats(1, 1);
        $this->assertNotEmpty($available);
        $newSeatPosId = $available[0]['seat_position_id'];
        $newSeatId    = $available[0]['seat_identifier'];

        $moveResult = $engine->moveSeat($aliceAllocId, $newSeatPosId);
        $this->assertTrue($moveResult['success']);

        // Req 18.4: attendance still linked to Alice (same allocation_id)
        $updatedRecord = $engine->getAttendanceRecord($aliceAllocId);
        $this->assertNotNull($updatedRecord, 'Attendance record must still exist after seat move');
        $this->assertSame('Present', $updatedRecord['status'], 'Attendance status must be preserved');
        $this->assertSame($attendanceId, $updatedRecord['attendance_id'], 'attendance_id must not change');

        // Req 18.4: attendance now reflects new seat
        $this->assertSame($newSeatId, $updatedRecord['seat_identifier'],
            'Attendance must reflect new seat identifier after move');
    }

    /**
     * Attendance sheet includes seat_identifier for all students.
     * Validates: Requirements 18.1, 18.3
     */
    public function testWorkflow4_AttendanceSheet_IncludesSeatIdentifiers(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);
        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');

        $engine->allocateSeats(1);

        $allocations = $engine->getAllocationsForExam(1);

        // Mark attendance for all students
        foreach ($allocations as $alloc) {
            $engine->markAttendance($alloc['allocation_id'], 'Present');
        }

        // Verify each attendance record has seat info
        foreach ($allocations as $alloc) {
            $record = $engine->getAttendanceRecord($alloc['allocation_id']);
            $this->assertNotNull($record);
            $this->assertNotNull($record['seat_identifier'], 'Attendance must include seat_identifier');
            $this->assertNotNull($record['room_no'], 'Attendance must include room_no');
            $this->assertNotNull($record['roll_no'], 'Attendance must include roll_no');
        }
    }

    /**
     * Marking attendance twice updates the status (idempotent on allocation_id).
     * Validates: Requirement 18.2
     */
    public function testWorkflow4_MarkAttendanceTwice_UpdatesStatus(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 2);
        $engine->configureLayout(1, 1, 2);
        $engine->addStudent(1, 'CS001', 'Alice');

        $engine->allocateSeats(1);
        $allocs = $engine->getAllocationsForExam(1);
        $allocId = $allocs[0]['allocation_id'];

        $id1 = $engine->markAttendance($allocId, 'Present');
        $id2 = $engine->markAttendance($allocId, 'Absent');

        // Same attendance_id (update, not insert)
        $this->assertSame($id1, $id2, 'Re-marking must update the same record');

        $record = $engine->getAttendanceRecord($allocId);
        $this->assertSame('Absent', $record['status'], 'Status must be updated to Absent');
    }

    /**
     * After a seat swap, both students' attendance records reflect new seats.
     * Validates: Requirement 18.4
     */
    public function testWorkflow4_AttendanceAfterSwap_ReflectsNewSeats(): void
    {
        $engine = new EndToEndWorkflowEngine();
        $engine->addRoom(1, '101', 'Main', 4);
        $engine->configureLayout(1, 2, 2);
        $engine->addStudent(1, 'CS001', 'Alice');
        $engine->addStudent(2, 'CS002', 'Bob');

        $engine->allocateSeats(1);

        $allocations = $engine->getAllocationsForExam(1);
        usort($allocations, fn($a, $b) => $a['allocation_id'] - $b['allocation_id']);
        $aliceAllocId = $allocations[0]['allocation_id'];
        $bobAllocId   = $allocations[1]['allocation_id'];
        $aliceOldSeat = $allocations[0]['seat_identifier'];
        $bobOldSeat   = $allocations[1]['seat_identifier'];

        // Mark both as present
        $engine->markAttendance($aliceAllocId, 'Present');
        $engine->markAttendance($bobAllocId, 'Present');

        // Swap seats
        $engine->swapSeats($aliceAllocId, $bobAllocId);

        // Req 18.4: attendance records reflect new seats
        $aliceRecord = $engine->getAttendanceRecord($aliceAllocId);
        $bobRecord   = $engine->getAttendanceRecord($bobAllocId);

        $this->assertSame($bobOldSeat, $aliceRecord['seat_identifier'],
            'Alice\'s attendance must reflect her new seat (Bob\'s old seat)');
        $this->assertSame($aliceOldSeat, $bobRecord['seat_identifier'],
            'Bob\'s attendance must reflect his new seat (Alice\'s old seat)');

        // Attendance status must be preserved
        $this->assertSame('Present', $aliceRecord['status']);
        $this->assertSame('Present', $bobRecord['status']);
    }

    // =========================================================================
    // Workflow 5: Concurrent User Scenarios
    //
    // Two users try to allocate the same seat → only one succeeds
    // → system state is consistent
    //
    // Validates: Requirements 19.1-19.4
    // =========================================================================

    /**
     * Two users race for the same seat — only the first commit wins.
     * Validates: Requirements 19.1, 19.3
     */
    public function testWorkflow5_TwoUsersRaceForSameSeat_OnlyFirstWins(): void
    {
        // One seat, exam 1
        $engine = new ConcurrentSeatEngine([42 => 1]);

        // Both users pass the pre-check (seat appears vacant)
        $this->assertTrue($engine->preCheckVacant(42), 'User A pre-check must see seat as vacant');
        $this->assertTrue($engine->preCheckVacant(42), 'User B pre-check must see seat as vacant');

        // User A commits first
        $resultA = $engine->allocateInTransaction(42, 101, 201);

        // User B commits second — seat is now taken
        $resultB = $engine->allocateInTransaction(42, 102, 202);

        // Only User A must succeed
        $this->assertTrue($resultA['success'],  'User A must succeed — first to commit');
        $this->assertFalse($resultB['success'], 'User B must fail — seat already taken');

        // Req 19.2: conflict message must be user-friendly
        $this->assertSame(
            'Seat is no longer available. Another user may have just assigned it.',
            $resultB['message'],
            'Conflict message must match expected format'
        );

        // Exactly one allocation must exist (Req 19.3)
        $this->assertSame(1, $engine->getTotalAllocations(),
            'Exactly one allocation must exist after concurrent race');

        // Seat must be held by User A
        $this->assertTrue($engine->isSeatOccupied(42));
        $this->assertSame(101, $engine->getAllocatedUser(42), 'Seat must belong to User A');
    }

    /**
     * Three users race for the same seat — only the first wins, two get conflicts.
     * Validates: Requirements 19.1, 19.3
     */
    public function testWorkflow5_ThreeUsersRaceForSameSeat_OnlyFirstWins(): void
    {
        $engine = new ConcurrentSeatEngine([10 => 5]);

        // All three pass pre-check
        $this->assertTrue($engine->preCheckVacant(10));
        $this->assertTrue($engine->preCheckVacant(10));
        $this->assertTrue($engine->preCheckVacant(10));

        $rA = $engine->allocateInTransaction(10, 101, 201);
        $rB = $engine->allocateInTransaction(10, 102, 202);
        $rC = $engine->allocateInTransaction(10, 103, 203);

        $this->assertTrue($rA['success'],  'User A must win');
        $this->assertFalse($rB['success'], 'User B must lose');
        $this->assertFalse($rC['success'], 'User C must lose');

        $this->assertSame(1, $engine->getTotalAllocations());
        $this->assertSame(101, $engine->getAllocatedUser(10));
    }

    /**
     * Multiple users allocating different seats all succeed independently.
     * Validates: Requirements 19.1, 19.3
     */
    public function testWorkflow5_UsersAllocateDifferentSeats_AllSucceed(): void
    {
        $engine = new ConcurrentSeatEngine([1 => 1, 2 => 1, 3 => 1]);

        $rA = $engine->allocateInTransaction(1, 101, 201);
        $rB = $engine->allocateInTransaction(2, 102, 202);
        $rC = $engine->allocateInTransaction(3, 103, 203);

        $this->assertTrue($rA['success'], 'User A must succeed on seat 1');
        $this->assertTrue($rB['success'], 'User B must succeed on seat 2');
        $this->assertTrue($rC['success'], 'User C must succeed on seat 3');

        $this->assertSame(3, $engine->getTotalAllocations(), 'All 3 allocations must exist');
    }

    /**
     * After a conflict, the system state is fully consistent — no double-booking.
     * Validates: Requirements 19.2, 19.3
     */
    public function testWorkflow5_AfterConflict_SystemStateIsConsistent(): void
    {
        $engine = new ConcurrentSeatEngine([55 => 10]);

        $engine->preCheckVacant(55);
        $engine->preCheckVacant(55);

        $rA = $engine->allocateInTransaction(55, 701, 801);
        $rB = $engine->allocateInTransaction(55, 702, 802);

        $this->assertTrue($rA['success']);
        $this->assertFalse($rB['success']);

        // No double-booking
        $allAllocations = $engine->getAllAllocations();
        $seatIds = array_column(array_values($allAllocations), 'seat_id');
        $this->assertCount(count($seatIds), array_unique($seatIds),
            'No two allocations may share the same seat');

        // User B must not appear in any allocation
        $userIds = array_column(array_values($allAllocations), 'user_id');
        $this->assertNotContains(702, $userIds, 'Losing user must not appear in any allocation');

        // Audit log must record both commit and conflict
        $log = $engine->getLog();
        $commits   = array_filter($log, fn($e) => str_contains($e, 'COMMIT'));
        $conflicts = array_filter($log, fn($e) => str_contains($e, 'CONFLICT'));
        $this->assertCount(1, $commits,   'Exactly one commit must be logged');
        $this->assertCount(1, $conflicts, 'Exactly one conflict must be logged');
    }

    /**
     * After a conflict, the losing user can retry on a different vacant seat.
     * Validates: Requirements 19.2, 19.3
     */
    public function testWorkflow5_LosingUserCanRetryOnDifferentSeat(): void
    {
        $engine = new ConcurrentSeatEngine([10 => 2, 11 => 2]);

        // Both race for seat 10
        $rA = $engine->allocateInTransaction(10, 101, 201); // wins
        $rB = $engine->allocateInTransaction(10, 102, 202); // loses

        $this->assertTrue($rA['success']);
        $this->assertFalse($rB['success']);

        // User B retries on seat 11
        $this->assertTrue($engine->preCheckVacant(11), 'Seat 11 must be vacant for retry');
        $rBRetry = $engine->allocateInTransaction(11, 102, 202);

        $this->assertTrue($rBRetry['success'], 'User B must succeed on retry with different seat');
        $this->assertSame(2, $engine->getTotalAllocations(), 'Both seats must now be allocated');
    }

    /**
     * Many concurrent attempts across multiple seats — no duplicates, correct count.
     * Validates: Requirements 19.1, 19.2, 19.3, 19.4
     */
    public function testWorkflow5_ManyConcurrentAttempts_NoDuplicates(): void
    {
        $numSeats     = 8;
        $usersPerSeat = 3;

        $seatMap = [];
        for ($s = 1; $s <= $numSeats; $s++) {
            $seatMap[$s] = 1;
        }
        $engine = new ConcurrentSeatEngine($seatMap);

        $successCount = 0;
        $failureCount = 0;

        for ($seatId = 1; $seatId <= $numSeats; $seatId++) {
            for ($u = 1; $u <= $usersPerSeat; $u++) {
                $userId    = ($seatId - 1) * $usersPerSeat + $u + 100;
                $studentId = ($seatId - 1) * $usersPerSeat + $u + 200;

                $engine->preCheckVacant($seatId);
                $result = $engine->allocateInTransaction($seatId, $userId, $studentId);

                if ($result['success']) {
                    $successCount++;
                } else {
                    $failureCount++;
                }
            }
        }

        // Exactly $numSeats allocations — one per seat
        $this->assertSame($numSeats, $engine->getTotalAllocations(),
            "Exactly $numSeats allocations must exist");

        $this->assertSame($numSeats, $successCount,
            "Exactly $numSeats successful allocations expected");
        $this->assertSame($numSeats * ($usersPerSeat - 1), $failureCount,
            "Exactly " . ($numSeats * ($usersPerSeat - 1)) . " failures expected");

        // No duplicate seat assignments
        $allAllocations = $engine->getAllAllocations();
        $seatIds = array_column(array_values($allAllocations), 'seat_id');
        $this->assertCount(count($seatIds), array_unique($seatIds),
            'No two allocations may share the same seat');

        // All seats must be occupied
        for ($seatId = 1; $seatId <= $numSeats; $seatId++) {
            $this->assertTrue($engine->isSeatOccupied($seatId),
                "Seat $seatId must be occupied after concurrent allocation");
        }
    }
}
