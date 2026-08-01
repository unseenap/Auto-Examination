<?php
/**
 * Integration Tests for Attendance + Seat Allocation
 *
 * Tests the full attendance integration with seat allocation data:
 *   1. Attendance sheet includes seat_identifier for students with allocations (Req 18.1, 18.3)
 *   2. Attendance sheet shows null for legacy allocations without seat info (Req 18.1)
 *   3. Marking attendance associates the record with the allocation_id (Req 18.2)
 *   4. After a seat move, getAttendanceWithSeatHistory reflects new seat + history (Req 18.4)
 *   5. getSeatChangeAuditForExam returns all changes with correct attendance status (Req 18.4)
 *
 * Uses an in-memory TestableAttendanceIntegration that mirrors the query logic
 * of Attendance.php without a real database connection, following the same
 * pattern as AttendanceSeatHistoryTest.php.
 *
 * Validates: Requirements 18.1, 18.2, 18.3, 18.4
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// TestableAttendanceIntegration
//
// In-memory implementation covering all four Attendance methods used in
// attendance integration: getAttendanceByRoom(), getRoomWiseAttendance(),
// markAttendance(), getAttendanceWithSeatHistory(), getSeatChangeAuditForExam()
// ---------------------------------------------------------------------------

class TestableAttendanceIntegration
{
    /** @var array<int, array> seating_allocation rows keyed by allocation_id */
    private array $allocations;

    /** @var array<int, array> attendance rows keyed by allocation_id */
    private array $attendanceRecords;

    /** @var array[] seat_adjustment_log rows */
    private array $adjustmentLog;

    /** @var array<int, array> students keyed by student_id */
    private array $students;

    /** @var array<int, array> rooms keyed by room_id */
    private array $rooms;

    /** @var array<int, array> users keyed by id */
    private array $users;

    /** @var int auto-increment counter for attendance_id */
    private int $nextAttendanceId = 1;

    public function __construct(
        array $allocations,
        array $attendanceRecords,
        array $adjustmentLog,
        array $students,
        array $rooms,
        array $users = []
    ) {
        $this->allocations       = $allocations;
        $this->attendanceRecords = $attendanceRecords;
        $this->adjustmentLog     = $adjustmentLog;
        $this->students          = $students;
        $this->rooms             = $rooms;
        $this->users             = $users;
    }


    /**
     * Mirrors Attendance::getAttendanceByRoom()
     * Returns all students in a room for an exam, with seat_identifier (or null for legacy).
     * Req 18.1, 18.3
     */
    public function getAttendanceByRoom(int $examId, string $roomNo): array
    {
        $rows = [];
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] !== $examId) {
                continue;
            }
            $room = $this->rooms[$alloc['room_id']] ?? null;
            if ($room === null || $room['room_no'] !== $roomNo) {
                continue;
            }
            $student   = $this->students[$alloc['student_id']] ?? [];
            $attendRec = $this->attendanceRecords[$alloc['allocation_id']] ?? null;

            $rows[] = [
                'allocation_id'   => $alloc['allocation_id'],
                'exam_id'         => $alloc['exam_id'],
                'student_id'      => $alloc['student_id'],
                'roll_no'         => $student['roll_no'] ?? null,
                'student_name'    => $student['name'] ?? null,
                'branch'          => $student['branch'] ?? null,
                'semester'        => $student['semester'] ?? null,
                'room_no'         => $room['room_no'],
                'seat_identifier' => $alloc['seat_identifier'] ?? null,
                'attendance_id'   => $attendRec['attendance_id'] ?? null,
                'status'          => $attendRec['status'] ?? null,
                'marked_at'       => $attendRec['marked_at'] ?? null,
            ];
        }

        usort($rows, fn($a, $b) => strcmp($a['roll_no'] ?? '', $b['roll_no'] ?? ''));
        return $rows;
    }

    /**
     * Mirrors Attendance::getRoomWiseAttendance()
     * Returns all students in a room (by room_id) for an exam, with seat_identifier.
     * Req 18.1, 18.3
     */
    public function getRoomWiseAttendance(int $examId, int $roomId): array
    {
        $rows = [];
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] !== $examId || $alloc['room_id'] !== $roomId) {
                continue;
            }
            $room      = $this->rooms[$alloc['room_id']] ?? [];
            $student   = $this->students[$alloc['student_id']] ?? [];
            $attendRec = $this->attendanceRecords[$alloc['allocation_id']] ?? null;

            $rows[] = [
                'allocation_id'   => $alloc['allocation_id'],
                'exam_id'         => $alloc['exam_id'],
                'student_id'      => $alloc['student_id'],
                'roll_no'         => $student['roll_no'] ?? null,
                'student_name'    => $student['name'] ?? null,
                'branch'          => $student['branch'] ?? null,
                'room_no'         => $room['room_no'] ?? null,
                'seat_identifier' => $alloc['seat_identifier'] ?? null,
                'attendance_id'   => $attendRec['attendance_id'] ?? null,
                'status'          => $attendRec['status'] ?? null,
                'marked_at'       => $attendRec['marked_at'] ?? null,
            ];
        }

        usort($rows, fn($a, $b) => strcmp($a['roll_no'] ?? '', $b['roll_no'] ?? ''));
        return $rows;
    }


    /**
     * Mirrors Attendance::markAttendance()
     * Creates or updates an attendance record linked to the allocation_id.
     * Req 18.2
     *
     * @return int  The attendance_id of the created/updated record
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
     * Mirrors Attendance::getAttendanceWithSeatHistory()
     * Req 18.4
     */
    public function getAttendanceWithSeatHistory(int $studentId, int $examId): array
    {
        $allocation = null;
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId && $alloc['student_id'] === $studentId) {
                $allocation = $alloc;
                break;
            }
        }

        $attendance = null;
        if ($allocation !== null) {
            $allocId   = $allocation['allocation_id'];
            $student   = $this->students[$studentId] ?? [];
            $room      = $this->rooms[$allocation['room_id']] ?? [];
            $attendRec = $this->attendanceRecords[$allocId] ?? null;

            $attendance = [
                'attendance_id'   => $attendRec['attendance_id'] ?? null,
                'allocation_id'   => $allocId,
                'status'          => $attendRec['status'] ?? null,
                'marked_at'       => $attendRec['marked_at'] ?? null,
                'seat_identifier' => $allocation['seat_identifier'] ?? null,
                'room_id'         => $allocation['room_id'],
                'allocation_type' => $allocation['allocation_type'] ?? 'auto',
                'room_no'         => $room['room_no'] ?? null,
                'building'        => $room['building'] ?? null,
                'roll_no'         => $student['roll_no'] ?? null,
                'student_name'    => $student['name'] ?? null,
            ];
        }

        $seatHistory = [];
        foreach ($this->adjustmentLog as $entry) {
            if ($entry['exam_id'] === $examId && $entry['student_id'] === $studentId) {
                $user          = $this->users[$entry['adjusted_by']] ?? [];
                $seatHistory[] = array_merge($entry, [
                    'adjusted_by_name' => $user['username'] ?? null,
                ]);
            }
        }
        usort($seatHistory, fn($a, $b) => strcmp($a['created_at'], $b['created_at']));

        return ['attendance' => $attendance, 'seat_history' => $seatHistory];
    }


    /**
     * Mirrors Attendance::getSeatChangeAuditForExam()
     * Req 18.4
     */
    public function getSeatChangeAuditForExam(int $examId): array
    {
        $rows = [];
        foreach ($this->adjustmentLog as $entry) {
            if ($entry['exam_id'] !== $examId) {
                continue;
            }
            $allocId    = $entry['allocation_id'];
            $studentId  = $entry['student_id'];
            $allocation = $this->allocations[$allocId] ?? null;
            $student    = $this->students[$studentId] ?? [];
            $room       = $allocation ? ($this->rooms[$allocation['room_id']] ?? []) : [];
            $attendRec  = $this->attendanceRecords[$allocId] ?? null;
            $user       = $this->users[$entry['adjusted_by']] ?? [];

            $rows[] = array_merge($entry, [
                'roll_no'                 => $student['roll_no'] ?? null,
                'student_name'            => $student['name'] ?? null,
                'attendance_status'       => $attendRec['status'] ?? null,
                'marked_at'               => $attendRec['marked_at'] ?? null,
                'current_seat_identifier' => $allocation['seat_identifier'] ?? null,
                'current_room_no'         => $room['room_no'] ?? null,
                'adjusted_by_name'        => $user['username'] ?? null,
            ]);
        }

        usort($rows, function ($a, $b) {
            $cmp = strcmp($b['created_at'], $a['created_at']);
            return $cmp !== 0 ? $cmp : strcmp($a['roll_no'] ?? '', $b['roll_no'] ?? '');
        });

        return $rows;
    }

    /**
     * Simulate a seat move: update the allocation's seat_identifier and add a log entry.
     * Used in tests to simulate what ManualAdjustmentHandler does.
     */
    public function simulateSeatMove(
        int $allocationId,
        string $newSeatIdentifier,
        int $examId,
        int $studentId,
        string $oldSeat,
        string $createdAt = '2024-01-01 10:00:00'
    ): void {
        if (isset($this->allocations[$allocationId])) {
            $this->allocations[$allocationId]['seat_identifier'] = $newSeatIdentifier;
        }
        $this->adjustmentLog[] = [
            'log_id'            => count($this->adjustmentLog) + 1,
            'allocation_id'     => $allocationId,
            'exam_id'           => $examId,
            'student_id'        => $studentId,
            'old_seat_position' => $oldSeat,
            'new_seat_position' => $newSeatIdentifier,
            'old_room_id'       => $this->allocations[$allocationId]['room_id'] ?? null,
            'new_room_id'       => $this->allocations[$allocationId]['room_id'] ?? null,
            'adjusted_by'       => 1,
            'reason'            => null,
            'adjustment_type'   => 'move',
            'created_at'        => $createdAt,
        ];
    }

    /** Expose attendance records for assertions */
    public function getAttendanceRecord(int $allocationId): ?array
    {
        return $this->attendanceRecords[$allocationId] ?? null;
    }
}


// ---------------------------------------------------------------------------
// Test class
// ---------------------------------------------------------------------------

class AttendanceIntegrationTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeStudent(int $id, string $rollNo, string $name, string $branch = 'CS'): array
    {
        return ['student_id' => $id, 'roll_no' => $rollNo, 'name' => $name, 'branch' => $branch, 'semester' => 5];
    }

    private function makeRoom(int $id, string $roomNo, string $building = 'Main'): array
    {
        return ['room_id' => $id, 'room_no' => $roomNo, 'building' => $building];
    }

    private function makeAllocation(
        int $allocId,
        int $examId,
        int $studentId,
        int $roomId,
        ?string $seatIdentifier,
        string $type = 'auto'
    ): array {
        return [
            'allocation_id'   => $allocId,
            'exam_id'         => $examId,
            'student_id'      => $studentId,
            'room_id'         => $roomId,
            'seat_identifier' => $seatIdentifier,
            'allocation_type' => $type,
        ];
    }

    private function makeAttendance(int $allocId, string $status): array
    {
        return [
            'attendance_id' => $allocId * 10,
            'allocation_id' => $allocId,
            'status'        => $status,
            'marked_at'     => '2024-06-01 09:00:00',
        ];
    }

    // =========================================================================
    // 1. Attendance sheet includes seat_identifier (Req 18.1, 18.3)
    // =========================================================================

    /**
     * getAttendanceByRoom returns seat_identifier for students with seat allocations.
     * Validates: Requirements 18.1, 18.3
     */
    public function testAttendanceSheetIncludesSeatIdentifier(): void
    {
        $students = [
            201 => $this->makeStudent(201, 'CS001', 'Alice'),
            202 => $this->makeStudent(202, 'CS002', 'Bob'),
        ];
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'A1'),
            102 => $this->makeAllocation(102, 5, 202, 10, 'A2'),
        ];

        $svc  = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);
        $rows = $svc->getAttendanceByRoom(5, '101');

        $this->assertCount(2, $rows);
        // Ordered by roll_no ASC
        $this->assertSame('CS001', $rows[0]['roll_no']);
        $this->assertSame('A1', $rows[0]['seat_identifier']);
        $this->assertSame('101', $rows[0]['room_no']);

        $this->assertSame('CS002', $rows[1]['roll_no']);
        $this->assertSame('A2', $rows[1]['seat_identifier']);
    }

    /**
     * getRoomWiseAttendance also returns seat_identifier per student.
     * Validates: Requirements 18.1, 18.3
     */
    public function testRoomWiseAttendanceIncludesSeatIdentifier(): void
    {
        $students = [
            201 => $this->makeStudent(201, 'CS001', 'Alice'),
            202 => $this->makeStudent(202, 'CS002', 'Bob'),
        ];
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'B3'),
            102 => $this->makeAllocation(102, 5, 202, 10, 'B4'),
        ];

        $svc  = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);
        $rows = $svc->getRoomWiseAttendance(5, 10);

        $this->assertCount(2, $rows);
        $this->assertSame('B3', $rows[0]['seat_identifier']);
        $this->assertSame('B4', $rows[1]['seat_identifier']);
    }

    // =========================================================================
    // 2. Legacy allocations without seat info show null (Req 18.1)
    // =========================================================================

    /**
     * Attendance sheet shows null seat_identifier for legacy (room-level) allocations.
     * Validates: Requirement 18.1
     */
    public function testAttendanceSheetShowsNullForLegacyAllocations(): void
    {
        $students = [
            201 => $this->makeStudent(201, 'CS001', 'Alice'),
            202 => $this->makeStudent(202, 'CS002', 'Bob'),
        ];
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            // Legacy: seat_identifier is null (room-level only)
            101 => $this->makeAllocation(101, 5, 201, 10, null),
            // Modern: has a seat identifier
            102 => $this->makeAllocation(102, 5, 202, 10, 'C5'),
        ];

        $svc  = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);
        $rows = $svc->getAttendanceByRoom(5, '101');

        $this->assertCount(2, $rows);
        // Alice has legacy allocation — seat_identifier must be null
        $alice = array_values(array_filter($rows, fn($r) => $r['roll_no'] === 'CS001'))[0];
        $this->assertNull($alice['seat_identifier']);

        // Bob has a real seat
        $bob = array_values(array_filter($rows, fn($r) => $r['roll_no'] === 'CS002'))[0];
        $this->assertSame('C5', $bob['seat_identifier']);
    }

    /**
     * getRoomWiseAttendance also returns null seat_identifier for legacy allocations.
     * Validates: Requirement 18.1
     */
    public function testRoomWiseAttendanceShowsNullForLegacyAllocations(): void
    {
        $students = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms    = [10  => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, null), // legacy
        ];

        $svc  = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);
        $rows = $svc->getRoomWiseAttendance(5, 10);

        $this->assertCount(1, $rows);
        $this->assertNull($rows[0]['seat_identifier']);
    }

    // =========================================================================
    // 3. Marking attendance associates record with allocation_id (Req 18.2)
    // =========================================================================

    /**
     * markAttendance creates a new record linked to the allocation_id.
     * Validates: Requirement 18.2
     */
    public function testMarkAttendanceCreatesRecordLinkedToAllocationId(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [101 => $this->makeAllocation(101, 5, 201, 10, 'A1')];

        $svc = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);

        // No attendance yet
        $this->assertNull($svc->getAttendanceRecord(101));

        $svc->markAttendance(101, 'Present');

        $record = $svc->getAttendanceRecord(101);
        $this->assertNotNull($record);
        $this->assertSame(101, $record['allocation_id']);
        $this->assertSame('Present', $record['status']);
    }

    /**
     * markAttendance updates an existing record (idempotent on allocation_id).
     * Validates: Requirement 18.2
     */
    public function testMarkAttendanceUpdatesExistingRecord(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [101 => $this->makeAllocation(101, 5, 201, 10, 'A1')];
        $attendance  = [101 => $this->makeAttendance(101, 'Present')];

        $svc = new TestableAttendanceIntegration($allocations, $attendance, [], $students, $rooms);

        $svc->markAttendance(101, 'Absent');

        $record = $svc->getAttendanceRecord(101);
        $this->assertSame('Absent', $record['status']);
        // attendance_id must remain the same (update, not insert)
        $this->assertSame(1010, $record['attendance_id']);
    }

    /**
     * After marking, the attendance sheet reflects the status alongside seat info.
     * Validates: Requirements 18.1, 18.2, 18.3
     */
    public function testAttendanceSheetReflectsMarkedStatus(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [101 => $this->makeAllocation(101, 5, 201, 10, 'A1')];

        $svc = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);
        $svc->markAttendance(101, 'Present');

        $rows = $svc->getAttendanceByRoom(5, '101');
        $this->assertCount(1, $rows);
        $this->assertSame('Present', $rows[0]['status']);
        $this->assertSame('A1', $rows[0]['seat_identifier']);
        $this->assertSame('101', $rows[0]['room_no']);
    }

    // =========================================================================
    // 4. After seat move, getAttendanceWithSeatHistory reflects new seat (Req 18.4)
    // =========================================================================

    /**
     * After a seat move, getAttendanceWithSeatHistory shows the new seat and
     * the history entry for the move.
     * Validates: Requirement 18.4
     */
    public function testAfterSeatMoveAttendanceReflectsNewSeat(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [101 => $this->makeAllocation(101, 5, 201, 10, 'A1')];
        $attendance  = [101 => $this->makeAttendance(101, 'Present')];

        $svc = new TestableAttendanceIntegration($allocations, $attendance, [], $students, $rooms);

        // Simulate seat move: A1 → B3
        $svc->simulateSeatMove(101, 'B3', 5, 201, 'A1', '2024-06-01 10:00:00');

        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        // Attendance still linked to same allocation_id, but seat is now B3
        $this->assertNotNull($result['attendance']);
        $this->assertSame('Present', $result['attendance']['status']);
        $this->assertSame('B3', $result['attendance']['seat_identifier']);
        $this->assertSame(101, $result['attendance']['allocation_id']);

        // History shows the move
        $this->assertCount(1, $result['seat_history']);
        $this->assertSame('move', $result['seat_history'][0]['adjustment_type']);
        $this->assertSame('A1', $result['seat_history'][0]['old_seat_position']);
        $this->assertSame('B3', $result['seat_history'][0]['new_seat_position']);
    }

    /**
     * Multiple seat moves accumulate in history, ordered chronologically.
     * Validates: Requirement 18.4
     */
    public function testMultipleSeatMovesAccumulateInHistory(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [101 => $this->makeAllocation(101, 5, 201, 10, 'A1')];

        $svc = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);

        $svc->simulateSeatMove(101, 'B3', 5, 201, 'A1', '2024-06-01 09:00:00');
        $svc->simulateSeatMove(101, 'C5', 5, 201, 'B3', '2024-06-01 10:00:00');

        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        $this->assertSame('C5', $result['attendance']['seat_identifier']);
        $this->assertCount(2, $result['seat_history']);
        $this->assertSame('A1', $result['seat_history'][0]['old_seat_position']);
        $this->assertSame('B3', $result['seat_history'][1]['old_seat_position']);
    }

    /**
     * Attendance is null when student has no allocation for the exam.
     * Validates: Requirement 18.4
     */
    public function testGetAttendanceWithSeatHistoryReturnsNullForUnallocatedStudent(): void
    {
        $students = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms    = [10  => $this->makeRoom(10, '101')];

        $svc    = new TestableAttendanceIntegration([], [], [], $students, $rooms);
        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        $this->assertNull($result['attendance']);
        $this->assertEmpty($result['seat_history']);
    }

    // =========================================================================
    // 5. getSeatChangeAuditForExam returns all changes with attendance status (Req 18.4)
    // =========================================================================

    /**
     * getSeatChangeAuditForExam returns all seat changes enriched with attendance status.
     * Validates: Requirement 18.4
     */
    public function testSeatChangeAuditIncludesAttendanceStatus(): void
    {
        $students = [
            201 => $this->makeStudent(201, 'CS001', 'Alice'),
            202 => $this->makeStudent(202, 'CS002', 'Bob'),
        ];
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'B3', 'manual'),
            102 => $this->makeAllocation(102, 5, 202, 10, 'A2', 'manual'),
        ];
        $attendance = [
            101 => $this->makeAttendance(101, 'Present'),
            // 102 not marked
        ];

        $svc = new TestableAttendanceIntegration($allocations, $attendance, [], $students, $rooms);
        $svc->simulateSeatMove(101, 'B3', 5, 201, 'A1', '2024-06-01 09:00:00');
        $svc->simulateSeatMove(102, 'A2', 5, 202, 'C5', '2024-06-01 10:00:00');

        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertCount(2, $rows);

        // Ordered DESC by created_at — Bob's move (10:00) comes first
        $this->assertSame(202, $rows[0]['student_id']);
        $this->assertNull($rows[0]['attendance_status']); // not marked

        $this->assertSame(201, $rows[1]['student_id']);
        $this->assertSame('Present', $rows[1]['attendance_status']);
        $this->assertSame('B3', $rows[1]['current_seat_identifier']);
        $this->assertSame('101', $rows[1]['current_room_no']);
    }

    /**
     * getSeatChangeAuditForExam returns empty array when no changes exist.
     * Validates: Requirement 18.4
     */
    public function testSeatChangeAuditEmptyWhenNoChanges(): void
    {
        $svc  = new TestableAttendanceIntegration([], [], [], [], []);
        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertIsArray($rows);
        $this->assertEmpty($rows);
    }

    /**
     * getSeatChangeAuditForExam excludes changes from other exams.
     * Validates: Requirement 18.4
     */
    public function testSeatChangeAuditFiltersOtherExams(): void
    {
        $students = [
            201 => $this->makeStudent(201, 'CS001', 'Alice'),
            202 => $this->makeStudent(202, 'CS002', 'Bob'),
        ];
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'A1'),
            102 => $this->makeAllocation(102, 7, 202, 10, 'B2'), // exam 7
        ];

        $svc = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);
        $svc->simulateSeatMove(101, 'A1', 5, 201, 'X1', '2024-06-01 09:00:00');
        // Manually add a log entry for exam 7
        $svc->simulateSeatMove(102, 'B2', 7, 202, 'Y1', '2024-06-01 10:00:00');

        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertCount(1, $rows);
        $this->assertSame(5, $rows[0]['exam_id']);
        $this->assertSame(201, $rows[0]['student_id']);
    }

    /**
     * getSeatChangeAuditForExam includes student details (roll_no, name) in each row.
     * Validates: Requirement 18.4
     */
    public function testSeatChangeAuditIncludesStudentDetails(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [101 => $this->makeAllocation(101, 5, 201, 10, 'A1')];

        $svc = new TestableAttendanceIntegration($allocations, [], [], $students, $rooms);
        $svc->simulateSeatMove(101, 'B2', 5, 201, 'A1', '2024-06-01 09:00:00');

        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertCount(1, $rows);
        $this->assertSame('CS001', $rows[0]['roll_no']);
        $this->assertSame('Alice', $rows[0]['student_name']);
    }
}
