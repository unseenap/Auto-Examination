<?php
/**
 * Property-Based Tests for SeatAllocationEngine
 *
 * Tests Properties 1, 2, 3, 7, 10, and 12 from the design document.
 *
 * **Validates: Requirements 3.3, 3.4, 3.5, 3.6, 3.9, 8.1, 8.2, 8.3, 8.6**
 *
 * Since this is a PHP project without a formal PBT framework, these tests
 * simulate property-based testing by generating 50+ random valid inputs and
 * asserting the property holds for ALL of them.
 * A fixed random seed is used for reproducibility.
 *
 * The pure allocation logic is extracted into TestableSeatAllocator, which
 * operates entirely on in-memory data structures — no database required.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// TestableSeatAllocator
//
// A pure-PHP reimplementation of the SeatAllocationEngine allocation algorithm
// that works entirely on in-memory arrays, making it testable without a DB.
// ---------------------------------------------------------------------------

/**
 * Represents a single allocation record produced by the allocator.
 */
class AllocationRecord
{
    public int    $studentId;
    public string $rollNo;
    public int    $roomId;
    public string $roomNo;
    public string $seatIdentifier;
    public string $rowLabel;
    public int    $columnNumber;

    public function __construct(
        int    $studentId,
        string $rollNo,
        int    $roomId,
        string $roomNo,
        string $seatIdentifier,
        string $rowLabel,
        int    $columnNumber
    ) {
        $this->studentId      = $studentId;
        $this->rollNo         = $rollNo;
        $this->roomId         = $roomId;
        $this->roomNo         = $roomNo;
        $this->seatIdentifier = $seatIdentifier;
        $this->rowLabel       = $rowLabel;
        $this->columnNumber   = $columnNumber;
    }
}

/**
 * Pure-PHP seat allocator that mirrors the algorithm in
 * SeatAllocationEngine::allocateSeats() without any database dependency.
 *
 * Input data shapes:
 *
 *   $students  — array of ['student_id' => int, 'roll_no' => string]
 *                Must already be sorted by roll_no ASC (caller's responsibility).
 *
 *   $rooms     — array of ['room_id' => int, 'room_no' => string, 'capacity' => int]
 *                Must already be sorted by room_no ASC (caller's responsibility).
 *
 *   $seatMap   — array keyed by room_id, each value is an array of seat rows:
 *                ['seat_identifier' => string, 'row_label' => string, 'column_number' => int]
 *                Each room's seats must already be sorted by row_label ASC,
 *                column_number ASC (caller's responsibility).
 */
class TestableSeatAllocator
{
    /** @var array[] */
    private array $students;

    /** @var array[] */
    private array $rooms;

    /** @var array<int, array[]> */
    private array $seatMap;

    /**
     * @param array[] $students  Sorted by roll_no ASC
     * @param array[] $rooms     Sorted by room_no ASC
     * @param array<int, array[]> $seatMap  Keyed by room_id, seats sorted by row_label/column_number
     */
    public function __construct(array $students, array $rooms, array $seatMap)
    {
        $this->students = $students;
        $this->rooms    = $rooms;
        $this->seatMap  = $seatMap;
    }

    /**
     * Run the allocation algorithm and return the result.
     *
     * @return array{success: bool, message: string, allocated: int, records: AllocationRecord[]}
     */
    public function allocate(): array
    {
        if (empty($this->students)) {
            return ['success' => false, 'message' => 'No students found', 'allocated' => 0, 'records' => []];
        }

        if (empty($this->rooms)) {
            return ['success' => false, 'message' => 'No rooms configured', 'allocated' => 0, 'records' => []];
        }

        $totalCapacity = array_sum(array_column($this->rooms, 'capacity'));
        $totalStudents = count($this->students);

        if ($totalStudents > $totalCapacity) {
            return [
                'success'   => false,
                'message'   => 'Insufficient capacity',
                'allocated' => 0,
                'records'   => [],
            ];
        }

        $records      = [];
        $studentIndex = 0;

        foreach ($this->rooms as $room) {
            if ($studentIndex >= $totalStudents) {
                break;
            }

            $seats = $this->seatMap[$room['room_id']] ?? [];

            foreach ($seats as $seat) {
                if ($studentIndex >= $totalStudents) {
                    break;
                }

                $student = $this->students[$studentIndex];

                $records[] = new AllocationRecord(
                    $student['student_id'],
                    $student['roll_no'],
                    $room['room_id'],
                    $room['room_no'],
                    $seat['seat_identifier'],
                    $seat['row_label'],
                    $seat['column_number']
                );

                $studentIndex++;
            }
        }

        $allocatedCount = count($records);

        return [
            'success'   => true,
            'message'   => "Successfully allocated $allocatedCount students",
            'allocated' => $allocatedCount,
            'records'   => $records,
        ];
    }
}

// ---------------------------------------------------------------------------
// Test data generators
// ---------------------------------------------------------------------------

/**
 * Generates a sorted list of students with unique student_id and roll_no.
 *
 * @param int $count Number of students to generate
 * @return array[]   Sorted by roll_no ASC
 */
function generateStudents(int $count): array
{
    $students = [];
    for ($i = 1; $i <= $count; $i++) {
        $students[] = [
            'student_id' => $i,
            'roll_no'    => sprintf('%04d', $i),   // "0001", "0002", ...
        ];
    }
    // Already sorted by roll_no ASC because we generate them in order.
    return $students;
}

/**
 * Converts a 1-based row index to a row label (A-Z, then AA-ZZ).
 */
function rowLabel(int $rowIndex): string
{
    if ($rowIndex <= 26) {
        return chr(64 + $rowIndex);
    }
    $first  = chr(64 + (int)(($rowIndex - 1) / 26));
    $second = chr(64 + (($rowIndex - 1) % 26) + 1);
    return $first . $second;
}

/**
 * Generates rooms and their seat maps.
 *
 * @param array[] $roomSpecs  Each element: ['rows' => int, 'cols' => int]
 * @return array{rooms: array[], seatMap: array<int, array[]>}
 */
function generateRoomsAndSeats(array $roomSpecs): array
{
    $rooms   = [];
    $seatMap = [];

    foreach ($roomSpecs as $idx => $spec) {
        $roomId   = $idx + 1;
        $rows     = $spec['rows'];
        $cols     = $spec['cols'];
        $capacity = $rows * $cols;

        $rooms[] = [
            'room_id'  => $roomId,
            'room_no'  => sprintf('%03d', $roomId),   // "001", "002", ...
            'capacity' => $capacity,
        ];

        $seats = [];
        for ($r = 1; $r <= $rows; $r++) {
            $label = rowLabel($r);
            for ($c = 1; $c <= $cols; $c++) {
                $seats[] = [
                    'seat_identifier' => $label . $c,
                    'row_label'       => $label,
                    'column_number'   => $c,
                ];
            }
        }
        // Seats are already in row_label ASC, column_number ASC order.
        $seatMap[$roomId] = $seats;
    }

    return ['rooms' => $rooms, 'seatMap' => $seatMap];
}

// ---------------------------------------------------------------------------
// Property test class
// ---------------------------------------------------------------------------

class SeatAllocationEnginePropertyTest extends TestCase
{
    /** Fixed seed for reproducible random inputs */
    private const SEED = 1337;

    /** Number of random scenarios per property */
    private const SAMPLES = 50;

    // =========================================================================
    // Property 1: Unique Seat Assignment
    // Validates: Requirements 8.1
    //
    // For any exam and any seat position, at most one student can be assigned
    // to that seat.
    // =========================================================================

    /**
     * **Validates: Requirements 8.1**
     *
     * Property 1: For 50 random scenarios, no two allocation records share the
     * same (room_id, seat_identifier) pair.
     */
    public function testProperty1_UniqueSeatAssignment(): void
    {
        mt_srand(self::SEED);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            [$students, $rooms, $seatMap] = $this->randomScenario();

            $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
            $result    = $allocator->allocate();

            $this->assertTrue($result['success'], "Allocation should succeed for scenario $i");

            /** @var AllocationRecord[] $records */
            $records = $result['records'];

            // Build a set of (room_id, seat_identifier) pairs and check for duplicates.
            $seen = [];
            foreach ($records as $rec) {
                $key = $rec->roomId . '|' . $rec->seatIdentifier;
                if (isset($seen[$key])) {
                    $failures[] = "Scenario $i: seat {$rec->seatIdentifier} in room {$rec->roomId} assigned to multiple students";
                }
                $seen[$key] = true;
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 1 violated: duplicate seat assignments found:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 2: Unique Student Assignment
    // Validates: Requirements 8.2
    //
    // For any exam, each student can be assigned to at most one seat.
    // =========================================================================

    /**
     * **Validates: Requirements 8.2**
     *
     * Property 2: For 50 random scenarios, no student_id appears in more than
     * one allocation record.
     */
    public function testProperty2_UniqueStudentAssignment(): void
    {
        mt_srand(self::SEED + 1);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            [$students, $rooms, $seatMap] = $this->randomScenario();

            $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
            $result    = $allocator->allocate();

            $this->assertTrue($result['success'], "Allocation should succeed for scenario $i");

            /** @var AllocationRecord[] $records */
            $records = $result['records'];

            $seen = [];
            foreach ($records as $rec) {
                if (isset($seen[$rec->studentId])) {
                    $failures[] = "Scenario $i: student {$rec->studentId} assigned to multiple seats";
                }
                $seen[$rec->studentId] = true;
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 2 violated: students assigned to multiple seats:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 3: Seat Belongs to Room
    // Validates: Requirements 8.3
    //
    // For any allocation, the seat position must belong to the specified room.
    // =========================================================================

    /**
     * **Validates: Requirements 8.3**
     *
     * Property 3: For 50 random scenarios, every allocation record's
     * seat_identifier must exist in the seat map for the record's room_id.
     */
    public function testProperty3_SeatBelongsToRoom(): void
    {
        mt_srand(self::SEED + 2);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            [$students, $rooms, $seatMap] = $this->randomScenario();

            $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
            $result    = $allocator->allocate();

            $this->assertTrue($result['success'], "Allocation should succeed for scenario $i");

            /** @var AllocationRecord[] $records */
            $records = $result['records'];

            // Build a lookup: room_id → set of valid seat identifiers.
            $validSeats = [];
            foreach ($seatMap as $roomId => $seats) {
                $validSeats[$roomId] = array_column($seats, 'seat_identifier');
            }

            foreach ($records as $rec) {
                if (!in_array($rec->seatIdentifier, $validSeats[$rec->roomId] ?? [], true)) {
                    $failures[] = "Scenario $i: seat {$rec->seatIdentifier} does not belong to room {$rec->roomId}";
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 3 violated: seat assigned to wrong room:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 7: Allocation Capacity Constraint
    // Validates: Requirements 8.6
    //
    // For any exam and room, the number of students allocated to that room
    // cannot exceed the room's capacity.
    // =========================================================================

    /**
     * **Validates: Requirements 8.6**
     *
     * Property 7: For 50 random scenarios, the count of allocation records
     * per room never exceeds that room's capacity.
     */
    public function testProperty7_AllocationCapacityConstraint(): void
    {
        mt_srand(self::SEED + 3);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            [$students, $rooms, $seatMap] = $this->randomScenario();

            $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
            $result    = $allocator->allocate();

            $this->assertTrue($result['success'], "Allocation should succeed for scenario $i");

            /** @var AllocationRecord[] $records */
            $records = $result['records'];

            // Build capacity lookup.
            $capacityByRoom = [];
            foreach ($rooms as $room) {
                $capacityByRoom[$room['room_id']] = $room['capacity'];
            }

            // Count allocations per room.
            $countByRoom = [];
            foreach ($records as $rec) {
                $countByRoom[$rec->roomId] = ($countByRoom[$rec->roomId] ?? 0) + 1;
            }

            foreach ($countByRoom as $roomId => $count) {
                $cap = $capacityByRoom[$roomId];
                if ($count > $cap) {
                    $failures[] = "Scenario $i: room $roomId has $count allocations but capacity is $cap";
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 7 violated: room over-allocated:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 10: Allocation Ordering
    // Validates: Requirements 3.3, 3.4, 3.5, 3.6
    //
    // For any automatic seat allocation, students must be assigned in ascending
    // order by roll number, to seats in ascending order (by room number, then
    // row label, then column number).
    // =========================================================================

    /**
     * **Validates: Requirements 3.3, 3.4, 3.5, 3.6**
     *
     * Property 10: For 50 random scenarios, the sequence of allocation records
     * must be ordered by (room_no ASC, row_label ASC, column_number ASC), and
     * the corresponding student roll numbers must be in non-decreasing order.
     */
    public function testProperty10_AllocationOrdering(): void
    {
        mt_srand(self::SEED + 4);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            [$students, $rooms, $seatMap] = $this->randomScenario();

            $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
            $result    = $allocator->allocate();

            $this->assertTrue($result['success'], "Allocation should succeed for scenario $i");

            /** @var AllocationRecord[] $records */
            $records = $result['records'];

            if (empty($records)) {
                continue;
            }

            // Verify seat order: room_no ASC → row_label ASC → column_number ASC.
            for ($j = 1; $j < count($records); $j++) {
                $prev = $records[$j - 1];
                $curr = $records[$j];

                $seatOrderOk = $this->compareSeatOrder($prev, $curr) <= 0;
                if (!$seatOrderOk) {
                    $failures[] = sprintf(
                        "Scenario $i, record $j: seat order violated — "
                        . "prev(room=%s, row=%s, col=%d) > curr(room=%s, row=%s, col=%d)",
                        $prev->roomNo, $prev->rowLabel, $prev->columnNumber,
                        $curr->roomNo, $curr->rowLabel, $curr->columnNumber
                    );
                }

                // Verify roll number order: must be non-decreasing.
                if ($curr->rollNo < $prev->rollNo) {
                    $failures[] = sprintf(
                        "Scenario $i, record $j: roll_no order violated — "
                        . "prev roll=%s > curr roll=%s",
                        $prev->rollNo, $curr->rollNo
                    );
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 10 violated: allocation ordering incorrect:\n"
            . implode("\n", array_slice($failures, 0, 20))
            . (count($failures) > 20 ? "\n... and " . (count($failures) - 20) . " more" : "")
        );
    }

    // =========================================================================
    // Property 12: Allocation Count Accuracy
    // Validates: Requirements 3.9
    //
    // The returned allocated count must equal the actual number of allocation
    // records created.
    // =========================================================================

    /**
     * **Validates: Requirements 3.9**
     *
     * Property 12: For 50 random scenarios, result['allocated'] must equal
     * count(result['records']).
     */
    public function testProperty12_AllocationCountAccuracy(): void
    {
        mt_srand(self::SEED + 5);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            [$students, $rooms, $seatMap] = $this->randomScenario();

            $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
            $result    = $allocator->allocate();

            $this->assertTrue($result['success'], "Allocation should succeed for scenario $i");

            $reportedCount = $result['allocated'];
            $actualCount   = count($result['records']);

            if ($reportedCount !== $actualCount) {
                $failures[] = "Scenario $i: reported allocated=$reportedCount but actual records=$actualCount";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 12 violated: allocated count mismatch:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Additional edge-case scenarios
    // =========================================================================

    /**
     * **Validates: Requirements 8.1, 8.2, 8.6**
     *
     * Exact capacity: when student count equals total capacity, every seat
     * must be filled and every student must be allocated.
     */
    public function testExactCapacity_AllStudentsAllocated(): void
    {
        $roomSpecs = [['rows' => 3, 'cols' => 4]];   // 12 seats
        $students  = generateStudents(12);
        ['rooms' => $rooms, 'seatMap' => $seatMap] = generateRoomsAndSeats($roomSpecs);

        $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
        $result    = $allocator->allocate();

        $this->assertTrue($result['success']);
        $this->assertSame(12, $result['allocated']);
        $this->assertCount(12, $result['records']);
    }

    /**
     * **Validates: Requirements 8.6**
     *
     * Excess capacity: when student count is less than total capacity, only
     * the required number of seats are used.
     */
    public function testExcessCapacity_OnlyRequiredSeatsUsed(): void
    {
        $roomSpecs = [['rows' => 5, 'cols' => 6]];   // 30 seats
        $students  = generateStudents(10);
        ['rooms' => $rooms, 'seatMap' => $seatMap] = generateRoomsAndSeats($roomSpecs);

        $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
        $result    = $allocator->allocate();

        $this->assertTrue($result['success']);
        $this->assertSame(10, $result['allocated']);
        $this->assertCount(10, $result['records']);
    }

    /**
     * **Validates: Requirements 3.3, 3.4**
     *
     * Multi-room ordering: students fill rooms in room_no order, and within
     * each room seats are filled in row_label / column_number order.
     */
    public function testMultiRoom_OrderingIsCorrect(): void
    {
        // Room 001: 2 rows × 2 cols = 4 seats (A1, A2, B1, B2)
        // Room 002: 2 rows × 2 cols = 4 seats (A1, A2, B1, B2)
        $roomSpecs = [['rows' => 2, 'cols' => 2], ['rows' => 2, 'cols' => 2]];
        $students  = generateStudents(6);   // 6 students, 8 seats total
        ['rooms' => $rooms, 'seatMap' => $seatMap] = generateRoomsAndSeats($roomSpecs);

        $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
        $result    = $allocator->allocate();

        $this->assertTrue($result['success']);
        $this->assertSame(6, $result['allocated']);

        /** @var AllocationRecord[] $records */
        $records = $result['records'];

        // First 4 students go to room 1, next 2 to room 2.
        $this->assertSame(1, $records[0]->roomId);
        $this->assertSame(1, $records[3]->roomId);
        $this->assertSame(2, $records[4]->roomId);
        $this->assertSame(2, $records[5]->roomId);

        // Within room 1: A1, A2, B1, B2
        $this->assertSame('A1', $records[0]->seatIdentifier);
        $this->assertSame('A2', $records[1]->seatIdentifier);
        $this->assertSame('B1', $records[2]->seatIdentifier);
        $this->assertSame('B2', $records[3]->seatIdentifier);

        // Roll numbers must be ascending across all records.
        for ($i = 1; $i < count($records); $i++) {
            $this->assertGreaterThanOrEqual(
                $records[$i - 1]->rollNo,
                $records[$i]->rollNo,
                "Roll numbers must be non-decreasing"
            );
        }
    }

    /**
     * **Validates: Requirements 3.9**
     *
     * Insufficient capacity: allocate() must return success=false and
     * allocated=0 when students exceed total capacity.
     */
    public function testInsufficientCapacity_ReturnsFailure(): void
    {
        $roomSpecs = [['rows' => 2, 'cols' => 3]];   // 6 seats
        $students  = generateStudents(10);             // 10 students
        ['rooms' => $rooms, 'seatMap' => $seatMap] = generateRoomsAndSeats($roomSpecs);

        $allocator = new TestableSeatAllocator($students, $rooms, $seatMap);
        $result    = $allocator->allocate();

        $this->assertFalse($result['success']);
        $this->assertSame(0, $result['allocated']);
        $this->assertEmpty($result['records']);
    }

    // =========================================================================
    // Private helpers
    // =========================================================================

    /**
     * Generate a random valid scenario: students, rooms, and seat map.
     * Total capacity is always >= student count.
     *
     * @return array{0: array[], 1: array[], 2: array<int, array[]>}
     */
    private function randomScenario(): array
    {
        $numStudents = mt_rand(1, 100);
        $numRooms    = mt_rand(1, 5);

        // Build room specs ensuring total capacity >= numStudents.
        $roomSpecs     = [];
        $totalCapacity = 0;

        for ($r = 0; $r < $numRooms; $r++) {
            $rows  = mt_rand(1, 10);
            $cols  = mt_rand(1, 10);
            $roomSpecs[]    = ['rows' => $rows, 'cols' => $cols];
            $totalCapacity += $rows * $cols;
        }

        // If capacity is still insufficient, add an extra room large enough.
        if ($totalCapacity < $numStudents) {
            $extra         = $numStudents - $totalCapacity;
            $roomSpecs[]   = ['rows' => $extra, 'cols' => 1];
        }

        $students = generateStudents($numStudents);
        ['rooms' => $rooms, 'seatMap' => $seatMap] = generateRoomsAndSeats($roomSpecs);

        return [$students, $rooms, $seatMap];
    }

    /**
     * Compare two allocation records by seat order:
     * room_no ASC → row_label generation order ASC → column_number ASC.
     *
     * Row labels are ordered by their generation index (1-based), not
     * lexicographically, so that single-letter labels (A-Z, indices 1-26)
     * always come before double-letter labels (AA-ZZ, indices 27+).
     *
     * Returns negative if $a < $b, 0 if equal, positive if $a > $b.
     */
    private function compareSeatOrder(AllocationRecord $a, AllocationRecord $b): int
    {
        $roomCmp = strcmp($a->roomNo, $b->roomNo);
        if ($roomCmp !== 0) {
            return $roomCmp;
        }

        $rowCmp = $this->rowLabelIndex($a->rowLabel) <=> $this->rowLabelIndex($b->rowLabel);
        if ($rowCmp !== 0) {
            return $rowCmp;
        }

        return $a->columnNumber <=> $b->columnNumber;
    }

    /**
     * Convert a row label back to its 1-based generation index.
     *
     * Single letter (A-Z)  → index 1-26
     * Double letter (AA-ZZ) → index 27+
     */
    private function rowLabelIndex(string $label): int
    {
        if (strlen($label) === 1) {
            return ord($label) - 64;   // A=1, B=2, ..., Z=26
        }
        // Double letter: first letter encodes the "group", second the offset.
        $first  = ord($label[0]) - 64;   // A=1, B=2, ...
        $second = ord($label[1]) - 64;   // A=1, B=2, ...
        return $first * 26 + $second;    // AA=27, AB=28, ..., AZ=52, BA=53, ...
    }
}
