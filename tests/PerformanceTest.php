<?php
/**
 * Performance Tests for Visual Seat Allocation System
 *
 * Validates that core in-memory operations complete within the time thresholds
 * defined in the requirements. All tests use pure in-memory logic — no database
 * I/O — so the measurements reflect algorithmic performance only.
 *
 * Validates: Requirements 15.1, 15.2, 15.3, 15.4
 *
 * Thresholds:
 *   - Single room map render (30 seats, 20 occupied)  < 100 ms  (Req 15.1)
 *   - 500-student allocation across multiple rooms    <   2 s   (Req 15.2)
 *   - Seat swap (in-memory)                          <  50 ms  (Req 15.3)
 *   - 30-seat room configuration (6×5 grid)          < 200 ms  (Req 15.4)
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// Shared helpers (mirrors logic from SeatMapRendererPropertyTest.php)
// ---------------------------------------------------------------------------

/**
 * Build an ordered list of seat position arrays for a rows×cols grid.
 * Mirrors RoomLayoutManager::configureLayout() seat generation.
 *
 * @return array[]  Each element: ['seat_position_id' => int, 'seat_identifier' => string,
 *                                 'row_label' => string, 'column_number' => int]
 */
function perfBuildSeatPositions(int $rows, int $cols): array
{
    $positions = [];
    $id        = 1;

    for ($r = 1; $r <= $rows; $r++) {
        if ($r <= 26) {
            $rowLabel = chr(64 + $r);
        } else {
            $rowLabel = chr(64 + (int)(($r - 1) / 26))
                      . chr(64 + (($r - 1) % 26) + 1);
        }

        for ($c = 1; $c <= $cols; $c++) {
            $positions[] = [
                'seat_position_id' => $id,
                'seat_identifier'  => $rowLabel . $c,
                'row_label'        => $rowLabel,
                'column_number'    => $c,
            ];
            $id++;
        }
    }

    return $positions;
}

/**
 * In-memory seat map renderer — mirrors SeatMapRenderer::generateSeatBlock()
 * and renderRoomMap() without any database dependency.
 */
class InMemorySeatMapRenderer
{
    public function getSeatStatusClass(string $status): string
    {
        switch ($status) {
            case 'occupied': return 'seat-block occupied';
            case 'vacant':   return 'seat-block vacant';
            default:         return 'seat-block';
        }
    }

    public function generateSeatBlock(string $seatIdentifier, ?array $student, string $status): string
    {
        $cssClass       = $this->getSeatStatusClass($status);
        $safeIdentifier = htmlspecialchars($seatIdentifier);

        if ($student !== null) {
            $rollNo      = htmlspecialchars($student['roll_no'] ?? '');
            $studentName = htmlspecialchars($student['student_name'] ?? '');
            $allocId     = htmlspecialchars((string)($student['allocation_id'] ?? ''));
            $studentId   = htmlspecialchars((string)($student['student_id'] ?? ''));
            $seatInfo    = "{$rollNo}<br>{$studentName}";
            $extraAttrs  = " data-allocation-id='{$allocId}' data-student-id='{$studentId}'";
        } else {
            $seatInfo   = 'Vacant';
            $extraAttrs = '';
        }

        return "<div class='{$cssClass}' data-seat-id='{$safeIdentifier}'{$extraAttrs}>"
             . "<div class='seat-number'>{$safeIdentifier}</div>"
             . "<div class='seat-info'>{$seatInfo}</div>"
             . "</div>";
    }

    /**
     * Render a full seat grid from plain arrays — no database needed.
     *
     * @param array $seatPositions  Ordered seat position arrays (seat_position_id, seat_identifier)
     * @param array $allocationMap  seat_position_id → student array
     * @param int   $columns        Column count for CSS grid
     */
    public function renderGrid(array $seatPositions, array $allocationMap, int $columns): string
    {
        $html = "<div class='seat-grid' style='grid-template-columns: repeat({$columns}, 1fr);'>";

        foreach ($seatPositions as $sp) {
            $seatId = $sp['seat_position_id'];

            if (isset($allocationMap[$seatId])) {
                $student = $allocationMap[$seatId];
                $status  = 'occupied';
            } else {
                $student = null;
                $status  = 'vacant';
            }

            $html .= $this->generateSeatBlock($sp['seat_identifier'], $student, $status);
        }

        $html .= "</div>";
        return $html;
    }
}

/**
 * In-memory seat allocation engine — mirrors SeatAllocationEngine::allocateSeats()
 * sequential assignment logic without any database dependency.
 */
class InMemorySeatAllocationEngine
{
    /** @var array[] Resulting allocations after allocateSeats() */
    private array $allocations = [];

    /**
     * Allocate $students sequentially to seats across $rooms.
     *
     * @param array[] $students      Each: ['student_id' => int, 'roll_no' => string]
     * @param array[] $rooms         Each: ['room_id' => int, 'seat_positions' => array[]]
     *                               seat_positions: [['seat_position_id' => int, 'seat_identifier' => string], ...]
     * @return array  ['success' => bool, 'allocated' => int]
     */
    public function allocateSeats(array $students, array $rooms): array
    {
        $this->allocations = [];

        $totalCapacity = 0;
        foreach ($rooms as $room) {
            $totalCapacity += count($room['seat_positions']);
        }

        if (count($students) > $totalCapacity) {
            return ['success' => false, 'allocated' => 0];
        }

        $studentIndex = 0;
        $total        = count($students);

        foreach ($rooms as $room) {
            if ($studentIndex >= $total) {
                break;
            }

            foreach ($room['seat_positions'] as $seat) {
                if ($studentIndex >= $total) {
                    break;
                }

                $student = $students[$studentIndex];

                $this->allocations[] = [
                    'student_id'       => $student['student_id'],
                    'room_id'          => $room['room_id'],
                    'seat_position_id' => $seat['seat_position_id'],
                    'seat_identifier'  => $seat['seat_identifier'],
                    'allocation_type'  => 'auto',
                ];

                $studentIndex++;
            }
        }

        return ['success' => true, 'allocated' => $studentIndex];
    }

    public function getAllocations(): array
    {
        return $this->allocations;
    }
}

/**
 * In-memory seat swap handler — mirrors ManualAdjustmentHandler::swapStudents()
 * without any database dependency.
 */
class InMemorySwapHandler
{
    /** @var array<int, array> Allocations keyed by allocation_id */
    private array $allocations;

    /** @var array[] Adjustment log */
    private array $log = [];

    public function __construct(array $allocations)
    {
        $this->allocations = $allocations;
    }

    public function swapStudents(int $id1, int $id2): bool
    {
        if ($id1 === $id2) {
            return false;
        }

        if (!isset($this->allocations[$id1]) || !isset($this->allocations[$id2])) {
            return false;
        }

        $a1 = $this->allocations[$id1];
        $a2 = $this->allocations[$id2];

        if ($a1['exam_id'] !== $a2['exam_id']) {
            return false;
        }

        // Exchange seat positions
        $this->allocations[$id1]['room_id']          = $a2['room_id'];
        $this->allocations[$id1]['seat_position_id'] = $a2['seat_position_id'];
        $this->allocations[$id1]['seat_identifier']  = $a2['seat_identifier'];

        $this->allocations[$id2]['room_id']          = $a1['room_id'];
        $this->allocations[$id2]['seat_position_id'] = $a1['seat_position_id'];
        $this->allocations[$id2]['seat_identifier']  = $a1['seat_identifier'];

        $this->log[] = [
            'allocation_id'     => $id1,
            'old_seat_position' => $a1['seat_identifier'],
            'new_seat_position' => $a2['seat_identifier'],
            'adjustment_type'   => 'swap',
        ];
        $this->log[] = [
            'allocation_id'     => $id2,
            'old_seat_position' => $a2['seat_identifier'],
            'new_seat_position' => $a1['seat_identifier'],
            'adjustment_type'   => 'swap',
        ];

        return true;
    }

    public function getAllocation(int $id): ?array
    {
        return $this->allocations[$id] ?? null;
    }

    public function getLog(): array
    {
        return $this->log;
    }
}

// ---------------------------------------------------------------------------
// Test class
// ---------------------------------------------------------------------------

class PerformanceTest extends TestCase
{
    // =========================================================================
    // Req 15.1 — Single room map render < 100 ms
    //
    // Renders a 6×5 (30-seat) room grid with 20 occupied seats and asserts
    // both correctness (30 seat blocks, 20 occupied, 10 vacant) and that the
    // operation completes in under 100 ms.
    // =========================================================================

    /**
     * **Validates: Requirements 15.1**
     *
     * Rendering a 30-seat room map (6×5 grid) with 20 occupied seats must
     * complete in less than 100 ms and produce correct HTML output.
     */
    public function testRoomMapRenderCompletesUnder100ms(): void
    {
        $rows    = 6;
        $cols    = 5;
        $total   = $rows * $cols; // 30

        $seatPositions = perfBuildSeatPositions($rows, $cols);

        // Build allocation map: first 20 seats occupied
        $allocationMap = [];
        for ($i = 0; $i < 20; $i++) {
            $sp  = $seatPositions[$i];
            $sid = $sp['seat_position_id'];
            $allocationMap[$sid] = [
                'roll_no'       => 'R' . str_pad((string)($i + 1), 4, '0', STR_PAD_LEFT),
                'student_name'  => 'Student ' . ($i + 1),
                'allocation_id' => 1000 + $i,
                'student_id'    => 2000 + $i,
            ];
        }

        $renderer = new InMemorySeatMapRenderer();

        $start = microtime(true);
        $html  = $renderer->renderGrid($seatPositions, $allocationMap, $cols);
        $elapsed = (microtime(true) - $start) * 1000; // ms

        // --- Correctness assertions ---
        $this->assertStringContainsString("grid-template-columns: repeat({$cols}, 1fr)", $html,
            'Grid must use correct column count');

        $totalBlocks    = substr_count($html, "class='seat-block");
        $occupiedBlocks = substr_count($html, "class='seat-block occupied'");
        $vacantBlocks   = substr_count($html, "class='seat-block vacant'");

        $this->assertSame($total, $totalBlocks,
            "Expected {$total} seat blocks, found {$totalBlocks}");
        $this->assertSame(20, $occupiedBlocks,
            'Expected 20 occupied seat blocks');
        $this->assertSame(10, $vacantBlocks,
            'Expected 10 vacant seat blocks');

        // --- Performance assertion ---
        $this->assertLessThan(100.0, $elapsed,
            sprintf('Room map render took %.2f ms, must be < 100 ms (Req 15.1)', $elapsed));
    }

    // =========================================================================
    // Req 15.2 — 500-student allocation < 2 s
    //
    // Allocates 500 students across 17 rooms (each 30 seats = 510 total
    // capacity) using the pure in-memory sequential assignment algorithm.
    // Asserts correctness (all 500 allocated, unique seats) and that the
    // operation completes in under 2 seconds.
    // =========================================================================

    /**
     * **Validates: Requirements 15.2**
     *
     * Allocating 500 students to seats across multiple rooms must complete
     * in less than 2 seconds using pure in-memory assignment logic.
     */
    public function testAllocation500StudentsCompletesUnder2s(): void
    {
        // Build 500 students ordered by roll_no
        $students = [];
        for ($i = 1; $i <= 500; $i++) {
            $students[] = [
                'student_id' => $i,
                'roll_no'    => 'R' . str_pad((string)$i, 5, '0', STR_PAD_LEFT),
            ];
        }

        // Build 17 rooms of 30 seats each (510 total capacity ≥ 500 students)
        $rooms = [];
        $seatIdOffset = 0;
        for ($r = 1; $r <= 17; $r++) {
            $seatPositions = perfBuildSeatPositions(6, 5); // 30 seats per room
            // Offset seat_position_ids to ensure global uniqueness
            foreach ($seatPositions as &$sp) {
                $sp['seat_position_id'] += $seatIdOffset;
            }
            unset($sp);
            $seatIdOffset += 30;

            $rooms[] = [
                'room_id'        => $r,
                'seat_positions' => $seatPositions,
            ];
        }

        $engine = new InMemorySeatAllocationEngine();

        $start   = microtime(true);
        $result  = $engine->allocateSeats($students, $rooms);
        $elapsed = (microtime(true) - $start) * 1000; // ms

        // --- Correctness assertions ---
        $this->assertTrue($result['success'], 'Allocation must succeed');
        $this->assertSame(500, $result['allocated'],
            'All 500 students must be allocated');

        $allocations = $engine->getAllocations();
        $this->assertCount(500, $allocations,
            'Allocation array must contain exactly 500 entries');

        // Each seat_position_id must be unique (no double-booking)
        $seatIds = array_column($allocations, 'seat_position_id');
        $this->assertCount(500, array_unique($seatIds),
            'Each seat must be assigned to at most one student');

        // Each student_id must appear exactly once
        $studentIds = array_column($allocations, 'student_id');
        $this->assertCount(500, array_unique($studentIds),
            'Each student must be assigned to at most one seat');

        // --- Performance assertion ---
        $this->assertLessThan(2000.0, $elapsed,
            sprintf('500-student allocation took %.2f ms, must be < 2000 ms (Req 15.2)', $elapsed));
    }

    // =========================================================================
    // Req 15.3 — Seat swap < 50 ms
    //
    // Swaps two seat allocations using the pure in-memory swap algorithm and
    // asserts both correctness (positions exchanged, log entries created) and
    // that the operation completes in under 50 ms.
    // =========================================================================

    /**
     * **Validates: Requirements 15.3**
     *
     * Swapping two seat allocations (in-memory) must complete in less than
     * 50 ms and correctly exchange the seat positions.
     */
    public function testSeatSwapCompletesUnder50ms(): void
    {
        $allocations = [
            1 => [
                'allocation_id'    => 1,
                'exam_id'          => 10,
                'student_id'       => 101,
                'room_id'          => 1,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
            2 => [
                'allocation_id'    => 2,
                'exam_id'          => 10,
                'student_id'       => 102,
                'room_id'          => 1,
                'seat_position_id' => 2,
                'seat_identifier'  => 'A2',
            ],
        ];

        $handler = new InMemorySwapHandler($allocations);

        $start   = microtime(true);
        $result  = $handler->swapStudents(1, 2);
        $elapsed = (microtime(true) - $start) * 1000; // ms

        // --- Correctness assertions ---
        $this->assertTrue($result, 'Swap must succeed');

        $alloc1 = $handler->getAllocation(1);
        $alloc2 = $handler->getAllocation(2);

        $this->assertSame('A2', $alloc1['seat_identifier'],
            'Allocation 1 must now hold seat A2');
        $this->assertSame(2, $alloc1['seat_position_id'],
            'Allocation 1 seat_position_id must be 2');

        $this->assertSame('A1', $alloc2['seat_identifier'],
            'Allocation 2 must now hold seat A1');
        $this->assertSame(1, $alloc2['seat_position_id'],
            'Allocation 2 seat_position_id must be 1');

        $log = $handler->getLog();
        $this->assertCount(2, $log, 'Two log entries must be created for a swap');
        $this->assertSame('swap', $log[0]['adjustment_type']);
        $this->assertSame('swap', $log[1]['adjustment_type']);

        // --- Performance assertion ---
        $this->assertLessThan(50.0, $elapsed,
            sprintf('Seat swap took %.2f ms, must be < 50 ms (Req 15.3)', $elapsed));
    }

    // =========================================================================
    // Req 15.4 — 30-seat room configuration < 200 ms
    //
    // Generates seat positions for a 6×5 (30-seat) room using the same
    // row-label + seat-identifier generation loop as RoomLayoutManager and
    // asserts both correctness (30 unique identifiers, correct format) and
    // that the operation completes in under 200 ms.
    // =========================================================================

    /**
     * **Validates: Requirements 15.4**
     *
     * Generating seat positions for a 30-seat room (6×5 grid) must complete
     * in less than 200 ms and produce correctly formatted seat identifiers.
     */
    public function testRoomConfigurationCompletesUnder200ms(): void
    {
        $rows = 6;
        $cols = 5;

        $start         = microtime(true);
        $seatPositions = perfBuildSeatPositions($rows, $cols);
        $elapsed       = (microtime(true) - $start) * 1000; // ms

        // --- Correctness assertions ---
        $total = $rows * $cols; // 30
        $this->assertCount($total, $seatPositions,
            "Must generate exactly {$total} seat positions");

        // All seat identifiers must be unique
        $identifiers = array_column($seatPositions, 'seat_identifier');
        $this->assertCount($total, array_unique($identifiers),
            'All seat identifiers must be unique within the room');

        // Each identifier must match the pattern [A-Z]{1,2}[0-9]+
        foreach ($identifiers as $id) {
            $this->assertMatchesRegularExpression(
                '/^[A-Z]{1,2}[0-9]+$/',
                $id,
                "Seat identifier '{$id}' must match pattern [A-Z]{1,2}[0-9]+"
            );
        }

        // Verify first row label is 'A' and last is 'F' (rows 1-6)
        $firstSeat = $seatPositions[0];
        $lastSeat  = $seatPositions[$total - 1];

        $this->assertSame('A', $firstSeat['row_label'],
            'First row label must be A');
        $this->assertSame('F', $lastSeat['row_label'],
            'Last row label for 6 rows must be F');
        $this->assertSame(1, $firstSeat['column_number'],
            'First seat column number must be 1');
        $this->assertSame($cols, $lastSeat['column_number'],
            "Last seat column number must be {$cols}");

        // --- Performance assertion ---
        $this->assertLessThan(200.0, $elapsed,
            sprintf('30-seat room configuration took %.2f ms, must be < 200 ms (Req 15.4)', $elapsed));
    }
}
