<?php
/**
 * Unit Tests for Attendance::getAttendanceWithSeatHistory() and
 * Attendance::getSeatChangeAuditForExam()
 *
 * Tests the seat change synchronization feature (task 10.3).
 *
 * Validates: Requirement 18.4
 *
 * Uses an in-memory TestableAttendance that mirrors the query logic without
 * a real database connection.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// TestableAttendance
//
// Pure in-memory implementation that mirrors the two new Attendance methods.
// Operates on arrays of allocations, attendance records, seat_adjustment_log
// entries, students, rooms, and users.
// ---------------------------------------------------------------------------

class TestableAttendance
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
     * Mirrors Attendance::getAttendanceWithSeatHistory()
     */
    public function getAttendanceWithSeatHistory(int $studentId, int $examId): array
    {
        // Find the allocation for this student + exam
        $allocation = null;
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId && $alloc['student_id'] === $studentId) {
                $allocation = $alloc;
                break;
            }
        }

        $attendance = null;
        if ($allocation !== null) {
            $allocId    = $allocation['allocation_id'];
            $student    = $this->students[$studentId] ?? [];
            $room       = $this->rooms[$allocation['room_id']] ?? [];
            $attendRec  = $this->attendanceRecords[$allocId] ?? null;

            $attendance = [
                'attendance_id'   => $attendRec['attendance_id'] ?? null,
                'allocation_id'   => $allocId,
                'status'          => $attendRec['status'] ?? null,
                'marked_at'       => $attendRec['marked_at'] ?? null,
                'seat_identifier' => $allocation['seat_identifier'],
                'room_id'         => $allocation['room_id'],
                'allocation_type' => $allocation['allocation_type'],
                'room_no'         => $room['room_no'] ?? null,
                'building'        => $room['building'] ?? null,
                'roll_no'         => $student['roll_no'] ?? null,
                'student_name'    => $student['name'] ?? null,
            ];
        }

        // Seat history for this student + exam, ordered chronologically
        $seatHistory = [];
        foreach ($this->adjustmentLog as $entry) {
            if ($entry['exam_id'] === $examId && $entry['student_id'] === $studentId) {
                $user = $this->users[$entry['adjusted_by']] ?? [];
                $seatHistory[] = array_merge($entry, [
                    'adjusted_by_name' => $user['username'] ?? null,
                ]);
            }
        }

        // Sort chronologically (ASC by created_at)
        usort($seatHistory, fn($a, $b) => strcmp($a['created_at'], $b['created_at']));

        return [
            'attendance'   => $attendance,
            'seat_history' => $seatHistory,
        ];
    }

    /**
     * Mirrors Attendance::getSeatChangeAuditForExam()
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
                'roll_no'                  => $student['roll_no'] ?? null,
                'student_name'             => $student['name'] ?? null,
                'attendance_status'        => $attendRec['status'] ?? null,
                'marked_at'                => $attendRec['marked_at'] ?? null,
                'current_seat_identifier'  => $allocation['seat_identifier'] ?? null,
                'current_room_no'          => $room['room_no'] ?? null,
                'adjusted_by_name'         => $user['username'] ?? null,
            ]);
        }

        // Sort DESC by created_at, then ASC by roll_no
        usort($rows, function ($a, $b) {
            $cmp = strcmp($b['created_at'], $a['created_at']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp($a['roll_no'] ?? '', $b['roll_no'] ?? '');
        });

        return $rows;
    }
}

// ---------------------------------------------------------------------------
// Test class
// ---------------------------------------------------------------------------

class AttendanceSeatHistoryTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeStudent(int $id, string $rollNo, string $name): array
    {
        return ['student_id' => $id, 'roll_no' => $rollNo, 'name' => $name];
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
        string $seatIdentifier,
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

    private function makeAttendance(int $allocId, string $status, string $markedAt = '2024-01-01 10:00:00'): array
    {
        return [
            'attendance_id' => $allocId * 10,
            'allocation_id' => $allocId,
            'status'        => $status,
            'marked_at'     => $markedAt,
        ];
    }

    private function makeLogEntry(
        int $logId,
        int $allocId,
        int $examId,
        int $studentId,
        string $oldSeat,
        string $newSeat,
        string $type,
        string $createdAt,
        int $adjustedBy = 1
    ): array {
        return [
            'log_id'           => $logId,
            'allocation_id'    => $allocId,
            'exam_id'          => $examId,
            'student_id'       => $studentId,
            'old_seat_position' => $oldSeat,
            'new_seat_position' => $newSeat,
            'old_room_id'      => 1,
            'new_room_id'      => 1,
            'adjusted_by'      => $adjustedBy,
            'reason'           => null,
            'adjustment_type'  => $type,
            'created_at'       => $createdAt,
        ];
    }

    // =========================================================================
    // getAttendanceWithSeatHistory() tests
    // =========================================================================

    /**
     * Student has an allocation, marked attendance, and one seat move.
     * Validates: Requirement 18.4
     */
    public function testGetAttendanceWithSeatHistory_WithMoveAndAttendance(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'B3', 'manual'),
        ];
        $attendance = [
            101 => $this->makeAttendance(101, 'Present'),
        ];
        $log = [
            $this->makeLogEntry(1, 101, 5, 201, 'A1', 'B3', 'move', '2024-01-01 09:00:00'),
        ];

        $svc    = new TestableAttendance($allocations, $attendance, $log, $students, $rooms);
        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        // Attendance reflects current seat (B3 after the move)
        $this->assertNotNull($result['attendance']);
        $this->assertSame('Present', $result['attendance']['status']);
        $this->assertSame('B3', $result['attendance']['seat_identifier']);
        $this->assertSame('101', $result['attendance']['room_no']);
        $this->assertSame('CS001', $result['attendance']['roll_no']);

        // Seat history has one entry
        $this->assertCount(1, $result['seat_history']);
        $this->assertSame('move', $result['seat_history'][0]['adjustment_type']);
        $this->assertSame('A1', $result['seat_history'][0]['old_seat_position']);
        $this->assertSame('B3', $result['seat_history'][0]['new_seat_position']);
    }

    /**
     * Student has an allocation but no attendance marked yet.
     * Validates: Requirement 18.4
     */
    public function testGetAttendanceWithSeatHistory_NoAttendanceMarked(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'A1'),
        ];

        $svc    = new TestableAttendance($allocations, [], [], $students, $rooms);
        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        $this->assertNotNull($result['attendance']);
        $this->assertNull($result['attendance']['status']);
        $this->assertSame('A1', $result['attendance']['seat_identifier']);
        $this->assertEmpty($result['seat_history']);
    }

    /**
     * Student has no allocation for the given exam — attendance is null.
     * Validates: Requirement 18.4
     */
    public function testGetAttendanceWithSeatHistory_NoAllocation(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];

        $svc    = new TestableAttendance([], [], [], $students, $rooms);
        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        $this->assertNull($result['attendance']);
        $this->assertEmpty($result['seat_history']);
    }

    /**
     * Student has multiple seat changes — history is returned in chronological order.
     * Validates: Requirement 18.4
     */
    public function testGetAttendanceWithSeatHistory_MultipleMovesOrderedChronologically(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'C5', 'manual'),
        ];
        $log = [
            // Intentionally out of order to verify sorting
            $this->makeLogEntry(3, 101, 5, 201, 'B3', 'C5', 'move', '2024-01-01 11:00:00'),
            $this->makeLogEntry(1, 101, 5, 201, 'A1', 'B3', 'move', '2024-01-01 09:00:00'),
            $this->makeLogEntry(2, 101, 5, 201, 'B3', 'B3', 'swap', '2024-01-01 10:00:00'),
        ];

        $svc    = new TestableAttendance($allocations, [], $log, $students, $rooms);
        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        $this->assertCount(3, $result['seat_history']);
        // Must be chronological (ASC)
        $this->assertSame('2024-01-01 09:00:00', $result['seat_history'][0]['created_at']);
        $this->assertSame('2024-01-01 10:00:00', $result['seat_history'][1]['created_at']);
        $this->assertSame('2024-01-01 11:00:00', $result['seat_history'][2]['created_at']);
    }

    /**
     * Log entries for a different exam are not included.
     * Validates: Requirement 18.4
     */
    public function testGetAttendanceWithSeatHistory_FiltersOtherExams(): void
    {
        $students    = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms       = [10  => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'A1'),
        ];
        $log = [
            $this->makeLogEntry(1, 101, 5, 201, 'A1', 'B2', 'move', '2024-01-01 09:00:00'),
            // Different exam — should be excluded
            $this->makeLogEntry(2, 200, 99, 201, 'X1', 'X2', 'move', '2024-01-01 10:00:00'),
        ];

        $svc    = new TestableAttendance($allocations, [], $log, $students, $rooms);
        $result = $svc->getAttendanceWithSeatHistory(201, 5);

        $this->assertCount(1, $result['seat_history']);
        $this->assertSame(5, $result['seat_history'][0]['exam_id']);
    }

    // =========================================================================
    // getSeatChangeAuditForExam() tests
    // =========================================================================

    /**
     * Returns all seat changes for an exam with attendance status enrichment.
     * Validates: Requirement 18.4
     */
    public function testGetSeatChangeAuditForExam_ReturnsAllChangesWithAttendance(): void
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
        $log = [
            $this->makeLogEntry(1, 101, 5, 201, 'A1', 'B3', 'move', '2024-01-01 09:00:00'),
            $this->makeLogEntry(2, 102, 5, 202, 'C5', 'A2', 'swap', '2024-01-01 10:00:00'),
        ];

        $svc  = new TestableAttendance($allocations, $attendance, $log, $students, $rooms);
        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertCount(2, $rows);

        // Rows are ordered DESC by created_at, so Bob's swap (10:00) comes first
        $this->assertSame(202, $rows[0]['student_id']);
        $this->assertSame('swap', $rows[0]['adjustment_type']);
        $this->assertNull($rows[0]['attendance_status']); // not marked

        $this->assertSame(201, $rows[1]['student_id']);
        $this->assertSame('move', $rows[1]['adjustment_type']);
        $this->assertSame('Present', $rows[1]['attendance_status']);
        $this->assertSame('B3', $rows[1]['current_seat_identifier']);
        $this->assertSame('101', $rows[1]['current_room_no']);
    }

    /**
     * Returns empty array when no seat changes exist for the exam.
     * Validates: Requirement 18.4
     */
    public function testGetSeatChangeAuditForExam_EmptyWhenNoChanges(): void
    {
        $svc  = new TestableAttendance([], [], [], [], []);
        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertIsArray($rows);
        $this->assertEmpty($rows);
    }

    /**
     * Entries from other exams are excluded.
     * Validates: Requirement 18.4
     */
    public function testGetSeatChangeAuditForExam_FiltersOtherExams(): void
    {
        $students = [
            201 => $this->makeStudent(201, 'CS001', 'Alice'),
            202 => $this->makeStudent(202, 'CS002', 'Bob'),
        ];
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'A1'),
            102 => $this->makeAllocation(102, 7, 202, 10, 'B2'),
        ];
        $log = [
            $this->makeLogEntry(1, 101, 5, 201, 'A1', 'B3', 'move', '2024-01-01 09:00:00'),
            $this->makeLogEntry(2, 102, 7, 202, 'C5', 'B2', 'move', '2024-01-01 10:00:00'), // exam 7
        ];

        $svc  = new TestableAttendance($allocations, [], $log, $students, $rooms);
        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertCount(1, $rows);
        $this->assertSame(5, $rows[0]['exam_id']);
        $this->assertSame(201, $rows[0]['student_id']);
    }

    /**
     * Student details (roll_no, name) are included in each audit row.
     * Validates: Requirement 18.4
     */
    public function testGetSeatChangeAuditForExam_IncludesStudentDetails(): void
    {
        $students = [201 => $this->makeStudent(201, 'CS001', 'Alice')];
        $rooms    = [10  => $this->makeRoom(10, '101')];
        $allocations = [
            101 => $this->makeAllocation(101, 5, 201, 10, 'A1'),
        ];
        $log = [
            $this->makeLogEntry(1, 101, 5, 201, 'A1', 'B3', 'move', '2024-01-01 09:00:00'),
        ];

        $svc  = new TestableAttendance($allocations, [], $log, $students, $rooms);
        $rows = $svc->getSeatChangeAuditForExam(5);

        $this->assertCount(1, $rows);
        $this->assertSame('CS001', $rows[0]['roll_no']);
        $this->assertSame('Alice', $rows[0]['student_name']);
    }
}
