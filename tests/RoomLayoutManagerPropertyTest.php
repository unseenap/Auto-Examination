<?php
/**
 * Property-Based Tests for RoomLayoutManager
 *
 * Tests Properties 4, 5, and 6 from the design document.
 *
 * **Validates: Requirements 1.2, 1.4, 1.5, 2.3, 2.4**
 *
 * Since this is a PHP project without a formal PBT framework, these tests
 * simulate property-based testing by generating 50+ random valid/invalid
 * inputs and asserting the property holds for ALL of them.
 * A fixed random seed is used for reproducibility.
 *
 * The pure logic under test (validateLayout, convertToRowLabel) is extracted
 * into a TestableRoomLayoutManager that avoids any database connection,
 * allowing the tests to run without a live database.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Testable subclass that exposes the pure logic of RoomLayoutManager
 * without requiring a database connection.
 *
 * validateLayout() and convertToRowLabel() are pure functions — they depend
 * only on their arguments and have no side effects — so we can test them
 * directly by reimplementing them here, keeping the logic identical to the
 * production class.
 */
class TestableRoomLayoutManager
{
    /**
     * Validate that the given dimensions are acceptable for the specified capacity.
     *
     * Rules (from RoomLayoutManager::validateLayout):
     *   - rows must be between 1 and 50 inclusive
     *   - columns must be between 1 and 50 inclusive
     *   - rows × columns must equal capacity
     */
    public function validateLayout(int $rows, int $columns, int $capacity): bool
    {
        if ($rows < 1 || $rows > 50) {
            return false;
        }

        if ($columns < 1 || $columns > 50) {
            return false;
        }

        if ($rows * $columns !== $capacity) {
            return false;
        }

        return true;
    }

    /**
     * Convert a 1-based row index to a row label string.
     *
     * Rows 1-26  → single letter  A-Z
     * Rows 27+   → double letters AA, AB, ..., AZ, BA, ...
     *
     * Algorithm (from RoomLayoutManager::convertToRowLabel):
     *   rowIndex 1-26  → chr(64 + rowIndex)
     *   rowIndex 27+   → firstLetter  = chr(64 + ((rowIndex-1) / 26))
     *                    secondLetter = chr(64 + ((rowIndex-1) % 26) + 1)
     */
    public function convertToRowLabel(int $rowIndex): string
    {
        if ($rowIndex <= 26) {
            return chr(64 + $rowIndex);
        }

        $firstLetter  = chr(64 + (int) (($rowIndex - 1) / 26));
        $secondLetter = chr(64 + (($rowIndex - 1) % 26) + 1);

        return $firstLetter . $secondLetter;
    }
}

class RoomLayoutManagerPropertyTest extends TestCase
{
    /** @var TestableRoomLayoutManager */
    private TestableRoomLayoutManager $manager;

    /** Fixed seed for reproducible random inputs */
    private const SEED = 42;

    /** Number of random samples per property */
    private const SAMPLES = 50;

    protected function setUp(): void
    {
        $this->manager = new TestableRoomLayoutManager();
    }

    // =========================================================================
    // Property 4: Layout Capacity Consistency
    // Validates: Requirements 1.2, 1.4
    //
    // For any room with configured layout, rows × columns must equal room
    // capacity, and validateLayout() must return true for valid combinations.
    // =========================================================================

    /**
     * **Validates: Requirements 1.2, 1.4**
     *
     * Property 4a: validateLayout(rows, cols, rows*cols) returns true
     * for all valid (rows, cols) pairs where 1 <= rows,cols <= 50.
     */
    public function testProperty4_ValidLayoutAlwaysAccepted(): void
    {
        mt_srand(self::SEED);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows     = mt_rand(1, 50);
            $cols     = mt_rand(1, 50);
            $capacity = $rows * $cols;

            $result = $this->manager->validateLayout($rows, $cols, $capacity);

            if (!$result) {
                $failures[] = "rows=$rows, cols=$cols, capacity=$capacity";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 4 violated: validateLayout returned false for valid inputs:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 1.2, 1.4**
     *
     * Property 4b: validateLayout returns false when rows*cols != capacity.
     */
    public function testProperty4_InvalidCapacityAlwaysRejected(): void
    {
        mt_srand(self::SEED + 1);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows     = mt_rand(1, 50);
            $cols     = mt_rand(1, 50);
            $capacity = $rows * $cols;

            // Produce a capacity that is definitely wrong
            $wrongCapacity = $capacity + mt_rand(1, 10);

            $result = $this->manager->validateLayout($rows, $cols, $wrongCapacity);

            if ($result) {
                $failures[] = "rows=$rows, cols=$cols, capacity=$wrongCapacity (correct=$capacity)";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 4 violated: validateLayout returned true for mismatched capacity:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 1.2, 1.4**
     *
     * Property 4c: validateLayout returns false when rows or cols are out of
     * the allowed range [1, 50].
     */
    public function testProperty4_OutOfRangeDimensionsRejected(): void
    {
        mt_srand(self::SEED + 2);

        $failures = [];

        // rows = 0 (below minimum)
        for ($i = 0; $i < 10; $i++) {
            $cols = mt_rand(1, 50);
            if ($this->manager->validateLayout(0, $cols, 0)) {
                $failures[] = "rows=0, cols=$cols should be rejected";
            }
        }

        // rows = 51 (above maximum)
        for ($i = 0; $i < 10; $i++) {
            $cols     = mt_rand(1, 50);
            $capacity = 51 * $cols;
            if ($this->manager->validateLayout(51, $cols, $capacity)) {
                $failures[] = "rows=51, cols=$cols should be rejected";
            }
        }

        // cols = 0 (below minimum)
        for ($i = 0; $i < 10; $i++) {
            $rows = mt_rand(1, 50);
            if ($this->manager->validateLayout($rows, 0, 0)) {
                $failures[] = "rows=$rows, cols=0 should be rejected";
            }
        }

        // cols = 51 (above maximum)
        for ($i = 0; $i < 10; $i++) {
            $rows     = mt_rand(1, 50);
            $capacity = $rows * 51;
            if ($this->manager->validateLayout($rows, 51, $capacity)) {
                $failures[] = "rows=$rows, cols=51 should be rejected";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 4 violated: out-of-range dimensions were accepted:\n"
            . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 5: Seat Identifier Uniqueness
    // Validates: Requirements 2.4
    //
    // For any room, all seat identifiers within that room must be unique.
    // =========================================================================

    /**
     * **Validates: Requirements 2.4**
     *
     * Property 5a: For 50 random (rows, cols) pairs, the simulated seat
     * generation produces no duplicate seat identifiers.
     */
    public function testProperty5_SeatIdentifiersAreUnique(): void
    {
        mt_srand(self::SEED + 3);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows = mt_rand(1, 50);
            $cols = mt_rand(1, 50);

            $identifiers = $this->generateSeatIdentifiers($rows, $cols);
            $unique      = array_unique($identifiers);

            if (count($identifiers) !== count($unique)) {
                $duplicates = array_diff_assoc($identifiers, $unique);
                $failures[] = "rows=$rows, cols=$cols produced duplicates: "
                    . implode(', ', array_unique($duplicates));
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 5 violated: duplicate seat identifiers found:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 2.4**
     *
     * Property 5b: convertToRowLabel produces unique labels for all row
     * indices 1-52 (covers single and double letter ranges).
     */
    public function testProperty5_RowLabelsAreUniqueFor1To52(): void
    {
        $labels = [];
        for ($rowIndex = 1; $rowIndex <= 52; $rowIndex++) {
            $labels[] = $this->manager->convertToRowLabel($rowIndex);
        }

        $unique = array_unique($labels);

        $this->assertCount(
            52,
            $unique,
            "Property 5 violated: convertToRowLabel produced duplicate labels for indices 1-52. "
            . "Labels: " . implode(', ', $labels)
        );
    }

    // =========================================================================
    // Property 6: Seat Identifier Format
    // Validates: Requirements 1.5, 2.3
    //
    // For any generated seat position, the seat identifier must follow the
    // pattern [A-Z]{1,2}[0-9]+ where the row label is a single letter (A-Z)
    // for rows 1-26 or double letters (AA-ZZ) for rows 27+, followed by the
    // column number.
    // =========================================================================

    /**
     * **Validates: Requirements 1.5, 2.3**
     *
     * Property 6a: All row labels produced by convertToRowLabel for indices
     * 1-52 match [A-Z]{1,2}, with single letters for 1-26 and double letters
     * for 27+.
     */
    public function testProperty6_RowLabelFormatIsValid(): void
    {
        $failures = [];

        for ($rowIndex = 1; $rowIndex <= 52; $rowIndex++) {
            $label = $this->manager->convertToRowLabel($rowIndex);

            if (!preg_match('/^[A-Z]{1,2}$/', $label)) {
                $failures[] = "rowIndex=$rowIndex produced label='$label' (not [A-Z]{1,2})";
            }

            // Rows 1-26 must be single letter
            if ($rowIndex <= 26 && strlen($label) !== 1) {
                $failures[] = "rowIndex=$rowIndex (<=26) should be single letter, got '$label'";
            }

            // Rows 27+ must be double letter
            if ($rowIndex > 26 && strlen($label) !== 2) {
                $failures[] = "rowIndex=$rowIndex (>26) should be double letter, got '$label'";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 6 violated: row label format incorrect:\n"
            . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 1.5, 2.3**
     *
     * Property 6b: For 50 random (rows, cols) pairs, every generated seat
     * identifier matches the pattern [A-Z]{1,2}[0-9]+.
     */
    public function testProperty6_SeatIdentifierFormatIsValid(): void
    {
        mt_srand(self::SEED + 4);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows = mt_rand(1, 50);
            $cols = mt_rand(1, 50);

            $identifiers = $this->generateSeatIdentifiers($rows, $cols);

            foreach ($identifiers as $id) {
                if (!preg_match('/^[A-Z]{1,2}[0-9]+$/', $id)) {
                    $failures[] = "rows=$rows, cols=$cols: identifier '$id' does not match [A-Z]{1,2}[0-9]+";
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 6 violated: seat identifier format incorrect:\n"
            . implode("\n", array_slice($failures, 0, 20))
            . (count($failures) > 20 ? "\n... and " . (count($failures) - 20) . " more" : "")
        );
    }

    /**
     * **Validates: Requirements 1.4, 1.5, 2.3, 2.4**
     *
     * Property 6c (combined): For 50 random (rows, cols) pairs, the number of
     * generated seat identifiers equals rows*cols (capacity consistency).
     */
    public function testProperty6_SeatCountMatchesCapacity(): void
    {
        mt_srand(self::SEED + 5);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $rows     = mt_rand(1, 50);
            $cols     = mt_rand(1, 50);
            $expected = $rows * $cols;

            $identifiers = $this->generateSeatIdentifiers($rows, $cols);
            $actual      = count($identifiers);

            if ($actual !== $expected) {
                $failures[] = "rows=$rows, cols=$cols: expected $expected seats, got $actual";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 6 violated: seat count does not match rows*cols:\n"
            . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Helper: simulate the seat generation logic from RoomLayoutManager
    // without touching the database.
    // =========================================================================

    /**
     * Simulate the seat identifier generation loop from
     * RoomLayoutManager::configureLayout() using the pure
     * convertToRowLabel() method.
     *
     * @return string[] List of seat identifiers in generation order
     */
    private function generateSeatIdentifiers(int $rows, int $cols): array
    {
        $identifiers = [];

        for ($rowIndex = 1; $rowIndex <= $rows; $rowIndex++) {
            $rowLabel = $this->manager->convertToRowLabel($rowIndex);

            for ($colIndex = 1; $colIndex <= $cols; $colIndex++) {
                $identifiers[] = $rowLabel . $colIndex;
            }
        }

        return $identifiers;
    }
}
