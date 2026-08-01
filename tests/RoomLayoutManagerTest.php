<?php
/**
 * Unit Tests for RoomLayoutManager
 *
 * Tests validateLayout() and convertToRowLabel() with specific named cases.
 *
 * Validates: Requirements 1.1, 1.2, 1.3, 11.1, 11.2, 11.3, 11.4, 11.5, 11.6
 *
 * Uses TestableRoomLayoutManager from RoomLayoutManagerPropertyTest.php to
 * avoid requiring a database connection.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// Reuse the testable stub defined in the property test file.
// If it has already been loaded (e.g. when running the full suite), the
// require_once is a no-op.
require_once __DIR__ . '/RoomLayoutManagerPropertyTest.php';

class RoomLayoutManagerTest extends TestCase
{
    private TestableRoomLayoutManager $manager;

    protected function setUp(): void
    {
        $this->manager = new TestableRoomLayoutManager();
    }

    // =========================================================================
    // 1. Valid layout configurations
    // Validates: Requirements 1.1, 1.2, 11.1, 11.2, 11.3, 11.4
    // =========================================================================

    /**
     * @dataProvider validLayoutProvider
     */
    public function testValidateLayout_ReturnsTrueForValidInputs(
        int $rows,
        int $cols,
        int $capacity,
        string $description
    ): void {
        $this->assertTrue(
            $this->manager->validateLayout($rows, $cols, $capacity),
            "Expected validateLayout to return true for: $description"
        );
    }

    public static function validLayoutProvider(): array
    {
        return [
            'typical 5x6 room'       => [5,  6,  30,  '5 rows × 6 cols = 30'],
            'typical 10x5 room'      => [10, 5,  50,  '10 rows × 5 cols = 50'],
            'square 4x4 room'        => [4,  4,  16,  '4 rows × 4 cols = 16'],
            'single row 1x10'        => [1,  10, 10,  '1 row × 10 cols = 10'],
            'single column 10x1'     => [10, 1,  10,  '10 rows × 1 col = 10'],
            'minimum 1x1'            => [1,  1,  1,   '1 row × 1 col = 1'],
            'maximum 50x50'          => [50, 50, 2500, '50 rows × 50 cols = 2500'],
            'boundary 1x50'          => [1,  50, 50,  '1 row × 50 cols = 50'],
            'boundary 50x1'          => [50, 1,  50,  '50 rows × 1 col = 50'],
            'rows at max boundary'   => [50, 2,  100, '50 rows × 2 cols = 100'],
            'cols at max boundary'   => [2,  50, 100, '2 rows × 50 cols = 100'],
        ];
    }

    // =========================================================================
    // 2. Invalid dimensions — mismatch with capacity
    // Validates: Requirements 1.2, 1.3, 11.6
    // =========================================================================

    /**
     * @dataProvider invalidCapacityProvider
     */
    public function testValidateLayout_ReturnsFalseWhenCapacityMismatches(
        int $rows,
        int $cols,
        int $capacity,
        string $description
    ): void {
        $this->assertFalse(
            $this->manager->validateLayout($rows, $cols, $capacity),
            "Expected validateLayout to return false for: $description"
        );
    }

    public static function invalidCapacityProvider(): array
    {
        return [
            'capacity one too high'  => [5,  6,  31,  '5×6=30 but capacity=31'],
            'capacity one too low'   => [5,  6,  29,  '5×6=30 but capacity=29'],
            'capacity zero'          => [5,  6,  0,   '5×6=30 but capacity=0'],
            'capacity doubled'       => [4,  4,  32,  '4×4=16 but capacity=32'],
            'capacity halved'        => [10, 5,  25,  '10×5=50 but capacity=25'],
            'completely wrong value' => [3,  3,  100, '3×3=9 but capacity=100'],
        ];
    }

    // =========================================================================
    // 3. Boundary values for validateLayout
    // Validates: Requirements 11.1, 11.2, 11.3, 11.4, 11.6
    // =========================================================================

    public function testValidateLayout_AcceptsMinimumLayout_1x1(): void
    {
        $this->assertTrue(
            $this->manager->validateLayout(1, 1, 1),
            '1×1 layout with capacity 1 should be valid'
        );
    }

    public function testValidateLayout_AcceptsMaximumLayout_50x50(): void
    {
        $this->assertTrue(
            $this->manager->validateLayout(50, 50, 2500),
            '50×50 layout with capacity 2500 should be valid'
        );
    }

    public function testValidateLayout_AcceptsBoundary_1x50(): void
    {
        $this->assertTrue(
            $this->manager->validateLayout(1, 50, 50),
            '1×50 layout with capacity 50 should be valid'
        );
    }

    public function testValidateLayout_AcceptsBoundary_50x1(): void
    {
        $this->assertTrue(
            $this->manager->validateLayout(50, 1, 50),
            '50×1 layout with capacity 50 should be valid'
        );
    }

    public function testValidateLayout_RejectsRowsOfZero(): void
    {
        $this->assertFalse(
            $this->manager->validateLayout(0, 5, 0),
            'rows=0 should be rejected (below minimum of 1)'
        );
    }

    public function testValidateLayout_RejectsRowsAbove50(): void
    {
        $this->assertFalse(
            $this->manager->validateLayout(51, 1, 51),
            'rows=51 should be rejected (above maximum of 50)'
        );
    }

    public function testValidateLayout_RejectsColumnsOfZero(): void
    {
        $this->assertFalse(
            $this->manager->validateLayout(5, 0, 0),
            'cols=0 should be rejected (below minimum of 1)'
        );
    }

    public function testValidateLayout_RejectsColumnsAbove50(): void
    {
        $this->assertFalse(
            $this->manager->validateLayout(1, 51, 51),
            'cols=51 should be rejected (above maximum of 50)'
        );
    }

    // =========================================================================
    // 4. Row label conversion edge cases
    // Validates: Requirements 2.1, 2.2
    // =========================================================================

    /**
     * @dataProvider rowLabelProvider
     */
    public function testConvertToRowLabel_ProducesExpectedLabel(
        int $rowIndex,
        string $expectedLabel,
        string $description
    ): void {
        $this->assertSame(
            $expectedLabel,
            $this->manager->convertToRowLabel($rowIndex),
            $description
        );
    }

    public static function rowLabelProvider(): array
    {
        return [
            'first row'                  => [1,  'A',  'rowIndex=1 should produce "A"'],
            'mid single-letter range'    => [13, 'M',  'rowIndex=13 should produce "M"'],
            'last single-letter row'     => [26, 'Z',  'rowIndex=26 should produce "Z"'],
            'first double-letter row'    => [27, 'AA', 'rowIndex=27 should produce "AA"'],
            'second double-letter row'   => [28, 'AB', 'rowIndex=28 should produce "AB"'],
            'end of first double prefix' => [52, 'AZ', 'rowIndex=52 should produce "AZ"'],
            'start of second prefix'     => [53, 'BA', 'rowIndex=53 should produce "BA"'],
        ];
    }

    public function testConvertToRowLabel_RowIndex1_ReturnsA(): void
    {
        $this->assertSame('A', $this->manager->convertToRowLabel(1));
    }

    public function testConvertToRowLabel_RowIndex26_ReturnsZ(): void
    {
        $this->assertSame('Z', $this->manager->convertToRowLabel(26));
    }

    public function testConvertToRowLabel_RowIndex27_ReturnsAA(): void
    {
        $this->assertSame('AA', $this->manager->convertToRowLabel(27));
    }

    public function testConvertToRowLabel_RowIndex52_ReturnsAZ(): void
    {
        $this->assertSame('AZ', $this->manager->convertToRowLabel(52));
    }

    public function testConvertToRowLabel_RowIndex53_ReturnsBA(): void
    {
        $this->assertSame('BA', $this->manager->convertToRowLabel(53));
    }
}
