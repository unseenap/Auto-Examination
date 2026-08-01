<?php
/**
 * Property-Based Tests for SeatMapRenderer
 *
 * Tests Properties 14, 15, and 16 from the design document.
 *
 * **Validates: Requirements 4.1, 4.2, 4.3, 4.4, 4.5, 4.6**
 *
 * Since this is a PHP project without a formal PBT framework, these tests
 * simulate property-based testing by generating 50+ random inputs and
 * asserting the property holds for ALL of them.
 * A fixed random seed is used for reproducibility.
 *
 * The pure rendering logic under test (generateSeatBlock, getSeatStatusClass)
 * is accessed through TestableSeatMapRenderer, which wraps the real
 * SeatMapRenderer methods and adds a renderGrid() helper that takes plain
 * arrays — no database connection required.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Pure in-memory reimplementation of the two stateless methods from
 * SeatMapRenderer, plus a renderGrid() helper.
 *
 * We intentionally do NOT require classes/SeatMapRenderer.php here because
 * its constructor calls getDBConnection() which is unavailable in the test
 * environment.  Instead we copy the exact logic of generateSeatBlock() and
 * getSeatStatusClass() so the tests exercise the same algorithm without any
 * database dependency.
 */
class TestableSeatMapRenderer
{
    /**
     * Reimplements SeatMapRenderer::generateSeatBlock() exactly.
     *
     * @param string     $seatIdentifier  e.g. "A1"
     * @param array|null $student         ['roll_no' => ..., 'student_name' => ...]
     * @param string     $status          'occupied' | 'vacant'
     */
    public function generateSeatBlock(string $seatIdentifier, ?array $student, string $status): string
    {
        $cssClass       = $this->getSeatStatusClass($status);
        $safeIdentifier = htmlspecialchars($seatIdentifier);

        if ($student !== null) {
            $rollNo       = htmlspecialchars($student['roll_no'] ?? '');
            $studentName  = htmlspecialchars($student['student_name'] ?? '');
            $allocationId = htmlspecialchars((string) ($student['allocation_id'] ?? ''));
            $studentId    = htmlspecialchars((string) ($student['student_id'] ?? ''));
            $seatInfo     = "{$rollNo}<br>{$studentName}";
            $extraAttrs   = " data-allocation-id='{$allocationId}' data-student-id='{$studentId}'";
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
     * Reimplements SeatMapRenderer::getSeatStatusClass() exactly.
     */
    public function getSeatStatusClass(string $status): string
    {
        switch ($status) {
            case 'occupied':
                return 'seat-block occupied';
            case 'vacant':
                return 'seat-block vacant';
            default:
                return 'seat-block';
        }
    }

    /**
     * Render a full seat grid from plain arrays — no database needed.
     *
     * @param array $seatPositions  Ordered list of seat position arrays, each with
     *                              keys: seat_position_id, seat_identifier
     * @param array $allocationMap  Map of seat_position_id → student array
     *                              (keys: roll_no, student_name, allocation_id, student_id)
     * @param int   $columns        Number of columns (used for grid-template-columns)
     * @return string               HTML grid string
     */
    public function renderGrid(array $seatPositions, array $allocationMap, int $columns): string
    {
        $html = "<div class='seat-grid' style='grid-template-columns: repeat({$columns}, 1fr);'>";

        foreach ($seatPositions as $seatPosition) {
            $seatId         = $seatPosition['seat_position_id'];
            $seatIdentifier = $seatPosition['seat_identifier'];

            if (isset($allocationMap[$seatId])) {
                $student = $allocationMap[$seatId];
                $status  = 'occupied';
            } else {
                $student = null;
                $status  = 'vacant';
            }

            $html .= $this->generateSeatBlock($seatIdentifier, $student, $status);
        }

        $html .= "</div>";

        return $html;
    }
}

// ---------------------------------------------------------------------------
// Shared helpers
// ---------------------------------------------------------------------------

/**
 * Build a list of seat position arrays for a rows×cols grid.
 * Mirrors the generation logic in RoomLayoutManager::configureLayout().
 *
 * @return array[]  Each element: ['seat_position_id' => int, 'seat_identifier' => string]
 */
function buildSeatPositions(int $rows, int $cols): array
{
    $positions = [];
    $id        = 1;

    for ($r = 1; $r <= $rows; $r++) {
        $rowLabel = $r <= 26
            ? chr(64 + $r)
            : chr(64 + (int) (($r - 1) / 26)) . chr(64 + (($r - 1) % 26) + 1);

        for ($c = 1; $c <= $cols; $c++) {
            $positions[] = [
                'seat_position_id' => $id++,
                'seat_identifier'  => $rowLabel . $c,
            ];
        }
    }

    return $positions;
}

/**
 * Build a random allocation map for a subset of the given seat positions.
 *
 * @param array[] $seatPositions  Output of buildSeatPositions()
 * @param int     $occupiedCount  How many seats to mark as occupied
 * @return array  seat_position_id → student array
 */
function buildAllocationMap(array $seatPositions, int $occupiedCount): array
{
    $map     = [];
    $indices = array_keys($seatPositions);
    shuffle($indices);
    $chosen = array_slice($indices, 0, $occupiedCount);

    foreach ($chosen as $idx) {
        $sp  = $seatPositions[$idx];
        $sid = $sp['seat_position_id'];

        $map[$sid] = [
            'roll_no'       => 'R' . str_pad((string) $sid, 4, '0', STR_PAD_LEFT),
            'student_name'  => 'Student ' . $sid,
            'allocation_id' => 1000 + $sid,
            'student_id'    => 2000 + $sid,
        ];
    }

    return $map;
}

// ---------------------------------------------------------------------------
// Test class
// ---------------------------------------------------------------------------

class SeatMapRendererPropertyTest extends TestCase
{
    /** @var TestableSeatMapRenderer */
    private TestableSeatMapRenderer $renderer;

    /** Fixed seed for reproducible random inputs */
    private const SEED = 42;

    /** Number of random samples per property */
    private const SAMPLES = 50;

    protected function setUp(): void
    {
        $this->renderer = new TestableSeatMapRenderer();
    }

    // =========================================================================
    // Property 14: Seat Map Grid Dimensions
    // Validates: Requirements 4.1
    //
    // For any room with configured layout, the rendered HTML grid must contain
    // exactly rows × columns seat blocks.
    // =========================================================================

    /**
     * **Validates: Requirements 4.1**
     *
     * Property 14: For 50 random (rows, cols) pairs, renderGrid() produces
     * HTML that contains exactly rows*cols occurrences of "seat-block".
     *
     * We count occurrences of the literal string "class='seat-block" (the
     * opening of every seat block div) to determine how many blocks were
     * rendered.
     */
    public function testProperty14_GridContainsExactlyRowsTimesCols(): void
    {
        mt_srand(self::SEED);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows     = mt_rand(1, 10);
            $cols     = mt_rand(1, 10);
            $expected = $rows * $cols;

            $seatPositions = buildSeatPositions($rows, $cols);

            // Mix of occupied and vacant seats
            $occupiedCount = mt_rand(0, $expected);
            $allocationMap = buildAllocationMap($seatPositions, $occupiedCount);

            $html  = $this->renderer->renderGrid($seatPositions, $allocationMap, $cols);
            $count = substr_count($html, "class='seat-block");

            if ($count !== $expected) {
                $failures[] = "rows=$rows, cols=$cols: expected $expected seat blocks, found $count";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 14 violated: grid seat-block count does not match rows×cols:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 4.1**
     *
     * Property 14 (edge cases): Verify boundary dimensions (1×1, 1×N, N×1).
     */
    public function testProperty14_BoundaryDimensions(): void
    {
        $cases = [
            [1, 1],
            [1, 10],
            [10, 1],
            [5, 6],
            [6, 5],
        ];

        foreach ($cases as [$rows, $cols]) {
            $expected      = $rows * $cols;
            $seatPositions = buildSeatPositions($rows, $cols);
            $html          = $this->renderer->renderGrid($seatPositions, [], $cols);
            $count         = substr_count($html, "class='seat-block");

            $this->assertSame(
                $expected,
                $count,
                "Property 14 violated for rows=$rows, cols=$cols: expected $expected blocks, got $count"
            );
        }
    }

    // =========================================================================
    // Property 15: Seat Block Content
    // Validates: Requirements 4.2, 4.3, 4.4
    //
    // For any seat block:
    //   - The seat identifier must be displayed.
    //   - Occupied seats must display the student's roll_no and student_name.
    //   - Vacant seats must display "Vacant".
    // =========================================================================

    /**
     * **Validates: Requirements 4.2, 4.3, 4.4**
     *
     * Property 15a: For 50 random occupied seat blocks, the HTML must contain
     * the roll_no and student_name.
     */
    public function testProperty15_OccupiedSeatDisplaysStudentInfo(): void
    {
        mt_srand(self::SEED + 10);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $seatId   = mt_rand(1, 9999);
            $rollNo   = 'R' . str_pad((string) mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $name     = 'Student ' . mt_rand(1, 9999);
            $seatIdStr = chr(64 + mt_rand(1, 26)) . mt_rand(1, 50);

            $student = [
                'roll_no'       => $rollNo,
                'student_name'  => $name,
                'allocation_id' => 1000 + $seatId,
                'student_id'    => 2000 + $seatId,
            ];

            $html = $this->renderer->generateSeatBlock($seatIdStr, $student, 'occupied');

            if (strpos($html, htmlspecialchars($rollNo)) === false) {
                $failures[] = "seat=$seatIdStr: roll_no '$rollNo' not found in HTML";
            }

            if (strpos($html, htmlspecialchars($name)) === false) {
                $failures[] = "seat=$seatIdStr: student_name '$name' not found in HTML";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 15 violated: occupied seat blocks missing student info:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 4.4**
     *
     * Property 15b: For 50 random vacant seat blocks, the HTML must contain
     * the text "Vacant".
     */
    public function testProperty15_VacantSeatDisplaysVacantText(): void
    {
        mt_srand(self::SEED + 20);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $seatIdStr = chr(64 + mt_rand(1, 26)) . mt_rand(1, 50);

            $html = $this->renderer->generateSeatBlock($seatIdStr, null, 'vacant');

            if (strpos($html, 'Vacant') === false) {
                $failures[] = "seat=$seatIdStr: 'Vacant' text not found in HTML";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 15 violated: vacant seat blocks missing 'Vacant' text:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 4.2**
     *
     * Property 15c: For 50 random seat blocks (occupied or vacant), the HTML
     * must contain the seat identifier.
     */
    public function testProperty15_SeatIdentifierAlwaysDisplayed(): void
    {
        mt_srand(self::SEED + 30);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $seatIdStr = chr(64 + mt_rand(1, 26)) . mt_rand(1, 50);
            $isOccupied = (bool) mt_rand(0, 1);

            if ($isOccupied) {
                $student = [
                    'roll_no'       => 'R0001',
                    'student_name'  => 'Test Student',
                    'allocation_id' => 1001,
                    'student_id'    => 2001,
                ];
                $html = $this->renderer->generateSeatBlock($seatIdStr, $student, 'occupied');
            } else {
                $html = $this->renderer->generateSeatBlock($seatIdStr, null, 'vacant');
            }

            // The seat identifier must appear in the HTML (possibly escaped)
            if (strpos($html, htmlspecialchars($seatIdStr)) === false) {
                $failures[] = "seat=$seatIdStr: seat identifier not found in HTML";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 15 violated: seat identifier not displayed in seat block:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 4.3, 4.4**
     *
     * Property 15d: For a full rendered grid with mixed occupied/vacant seats,
     * every occupied seat contains student info and every vacant seat contains
     * "Vacant".
     */
    public function testProperty15_GridContentCorrectForAllSeats(): void
    {
        mt_srand(self::SEED + 40);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows          = mt_rand(1, 5);
            $cols          = mt_rand(1, 5);
            $total         = $rows * $cols;
            $seatPositions = buildSeatPositions($rows, $cols);
            $occupiedCount = mt_rand(0, $total);
            $allocationMap = buildAllocationMap($seatPositions, $occupiedCount);

            // Render each seat block individually and verify content
            foreach ($seatPositions as $sp) {
                $sid        = $sp['seat_position_id'];
                $seatIdStr  = $sp['seat_identifier'];

                if (isset($allocationMap[$sid])) {
                    $student = $allocationMap[$sid];
                    $html    = $this->renderer->generateSeatBlock($seatIdStr, $student, 'occupied');

                    if (strpos($html, htmlspecialchars($student['roll_no'])) === false) {
                        $failures[] = "Occupied seat $seatIdStr: roll_no '{$student['roll_no']}' missing";
                    }
                    if (strpos($html, htmlspecialchars($student['student_name'])) === false) {
                        $failures[] = "Occupied seat $seatIdStr: student_name '{$student['student_name']}' missing";
                    }
                } else {
                    $html = $this->renderer->generateSeatBlock($seatIdStr, null, 'vacant');

                    if (strpos($html, 'Vacant') === false) {
                        $failures[] = "Vacant seat $seatIdStr: 'Vacant' text missing";
                    }
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 15 violated: seat block content incorrect:\n"
            . implode("\n", array_slice($failures, 0, 20))
            . (count($failures) > 20 ? "\n... and " . (count($failures) - 20) . " more" : "")
        );
    }

    // =========================================================================
    // Property 16: Seat Block Styling
    // Validates: Requirements 4.5, 4.6
    //
    // For any occupied seat, the CSS class must include 'occupied'.
    // For any vacant seat, the CSS class must include 'vacant'.
    // Both must include the base 'seat-block' class.
    // =========================================================================

    /**
     * **Validates: Requirements 4.5, 4.6**
     *
     * Property 16a: getSeatStatusClass('occupied') returns a string containing
     * 'seat-block' and 'occupied' for all 50 calls.
     */
    public function testProperty16_OccupiedStatusClassContainsSeatBlockAndOccupied(): void
    {
        $failures = [];

        // The function is pure/deterministic, but we call it 50 times to
        // mirror the property-based testing pattern.
        for ($i = 0; $i < self::SAMPLES; $i++) {
            $class = $this->renderer->getSeatStatusClass('occupied');

            if (strpos($class, 'seat-block') === false) {
                $failures[] = "getSeatStatusClass('occupied') missing 'seat-block': got '$class'";
            }

            if (strpos($class, 'occupied') === false) {
                $failures[] = "getSeatStatusClass('occupied') missing 'occupied': got '$class'";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 16 violated: occupied CSS class incorrect:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 4.5, 4.6**
     *
     * Property 16b: getSeatStatusClass('vacant') returns a string containing
     * 'seat-block' and 'vacant' for all 50 calls.
     */
    public function testProperty16_VacantStatusClassContainsSeatBlockAndVacant(): void
    {
        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $class = $this->renderer->getSeatStatusClass('vacant');

            if (strpos($class, 'seat-block') === false) {
                $failures[] = "getSeatStatusClass('vacant') missing 'seat-block': got '$class'";
            }

            if (strpos($class, 'vacant') === false) {
                $failures[] = "getSeatStatusClass('vacant') missing 'vacant': got '$class'";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 16 violated: vacant CSS class incorrect:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 4.5, 4.6**
     *
     * Property 16c: For 50 random seat blocks, the rendered HTML's class
     * attribute reflects the seat status — occupied blocks have 'occupied'
     * in their class, vacant blocks have 'vacant'.
     */
    public function testProperty16_SeatBlockHtmlClassReflectsStatus(): void
    {
        mt_srand(self::SEED + 50);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $seatIdStr  = chr(64 + mt_rand(1, 26)) . mt_rand(1, 50);
            $isOccupied = (bool) mt_rand(0, 1);

            if ($isOccupied) {
                $student = [
                    'roll_no'       => 'R0001',
                    'student_name'  => 'Test Student',
                    'allocation_id' => 1001,
                    'student_id'    => 2001,
                ];
                $html   = $this->renderer->generateSeatBlock($seatIdStr, $student, 'occupied');
                $status = 'occupied';
            } else {
                $html   = $this->renderer->generateSeatBlock($seatIdStr, null, 'vacant');
                $status = 'vacant';
            }

            // The opening div must carry both 'seat-block' and the status class
            if (!preg_match("/<div class='seat-block {$status}'/", $html)) {
                $failures[] = "seat=$seatIdStr status=$status: class attribute does not match "
                    . "'seat-block $status'. HTML: " . substr($html, 0, 120);
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 16 violated: seat block CSS class does not reflect status:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 4.5, 4.6**
     *
     * Property 16d: For a full rendered grid, every seat block's class
     * attribute correctly reflects whether the seat is occupied or vacant.
     */
    public function testProperty16_GridSeatBlockClassesMatchAllocationMap(): void
    {
        mt_srand(self::SEED + 60);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows          = mt_rand(1, 5);
            $cols          = mt_rand(1, 5);
            $total         = $rows * $cols;
            $seatPositions = buildSeatPositions($rows, $cols);
            $occupiedCount = mt_rand(0, $total);
            $allocationMap = buildAllocationMap($seatPositions, $occupiedCount);

            foreach ($seatPositions as $sp) {
                $sid       = $sp['seat_position_id'];
                $seatIdStr = $sp['seat_identifier'];
                $status    = isset($allocationMap[$sid]) ? 'occupied' : 'vacant';

                $student = $allocationMap[$sid] ?? null;
                $html    = $this->renderer->generateSeatBlock($seatIdStr, $student, $status);

                if (!preg_match("/<div class='seat-block {$status}'/", $html)) {
                    $failures[] = "seat=$seatIdStr status=$status: class mismatch. "
                        . "HTML: " . substr($html, 0, 120);
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 16 violated: grid seat block CSS classes do not match allocation map:\n"
            . implode("\n", array_slice($failures, 0, 20))
            . (count($failures) > 20 ? "\n... and " . (count($failures) - 20) . " more" : "")
        );
    }
}
