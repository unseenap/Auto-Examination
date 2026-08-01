<?php
/**
 * Unit Tests for Backward Compatibility
 *
 * Tests legacy allocation detection and mixed allocation scenarios.
 *
 * Validates: Requirements 17.1, 17.2, 17.3, 17.4
 *
 * Uses an in-memory TestableSeatAllocationEngine that mirrors the query logic
 * of SeatAllocationEngine::hasLegacyAllocations() and
 * SeatAllocationEngine::getLegacyAllocationRooms() without a real database.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// TestableSeatAllocationEngine
//
// Pure in-memory implementation that mirrors the two backward-compatibility
// methods. Operates on arrays of allocations and rooms.
// ---------------------------------------------------------------------------

class TestableSeatAllocationEngine
{
    /** @var array[] seating_allocation rows */
    private array $allocations;

    /** @var array<int, array> rooms keyed by room_id */
    private array $rooms;

    public function __construct(array $allocations, array $rooms)
    {
        $this->allocations = $allocations;
        $this->rooms       = $rooms;
    }

    /**
     * Mirrors SeatAllocationEngine::hasLegacyAllocations()
     *
     * Returns true if any allocation for $examId has seat_position_id === null.
     */
    public function hasLegacyAllocations(int $examId): bool
    {
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId && $alloc['seat_position_id'] === null) {
                return true;
            }
        }
        return false;
    }

    /**
     * Mirrors SeatAllocationEngine::getLegacyAllocationRooms()
     *
     * Returns distinct rooms that have at least one legacy allocation
     * (seat_position_id IS NULL) for $examId, ordered by room_no ASC.
     */
    public function getLegacyAllocationRooms(int $examId): array
    {
        $roomIds = [];
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId && $alloc['seat_position_id'] === null) {
                $roomIds[$alloc['room_id']] = true;
            }
        }

        $result = [];
        foreach (array_keys($roomIds) as $roomId) {
            if (isset($this->rooms[$roomId])) {
                $result[] = $this->rooms[$roomId];
            }
        }

        // Order by room_no ASC
        usort($result, fn($a, $b) => strcmp($a['room_no'], $b['room_no']));

        return $result;
    }
}

// ---------------------------------------------------------------------------
// Test class
// ---------------------------------------------------------------------------

class BackwardCompatibilityTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function makeRoom(int $id, string $roomNo, bool $layoutConfigured = false): array
    {
        return [
            'room_id'           => $id,
            'room_no'           => $roomNo,
            'building'          => 'Main',
            'layout_configured' => $layoutConfigured,
        ];
    }

    /**
     * Legacy allocation: seat_position_id IS NULL, seat_identifier is null.
     * Validates: Requirement 17.1, 17.2
     */
    private function makeLegacyAllocation(int $allocId, int $examId, int $studentId, int $roomId): array
    {
        return [
            'allocation_id'    => $allocId,
            'exam_id'          => $examId,
            'student_id'       => $studentId,
            'room_id'          => $roomId,
            'seat_position_id' => null,
            'seat_identifier'  => null,
            'allocation_type'  => 'auto',
        ];
    }

    /**
     * New allocation: seat_position_id IS NOT NULL, seat_identifier is set.
     * Validates: Requirement 17.1
     */
    private function makeNewAllocation(
        int $allocId,
        int $examId,
        int $studentId,
        int $roomId,
        int $seatPositionId,
        string $seatIdentifier
    ): array {
        return [
            'allocation_id'    => $allocId,
            'exam_id'          => $examId,
            'student_id'       => $studentId,
            'room_id'          => $roomId,
            'seat_position_id' => $seatPositionId,
            'seat_identifier'  => $seatIdentifier,
            'allocation_type'  => 'auto',
        ];
    }

    // =========================================================================
    // hasLegacyAllocations() tests
    // =========================================================================

    /**
     * Returns true when exam has allocations with NULL seat_position_id.
     * Validates: Requirement 17.1
     */
    public function testHasLegacyAllocations_ReturnsTrueWhenLegacyExists(): void
    {
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            $this->makeLegacyAllocation(1, 5, 101, 10),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);

        $this->assertTrue($engine->hasLegacyAllocations(5));
    }

    /**
     * Returns false when all allocations have seat_position_id set.
     * Validates: Requirement 17.1
     */
    public function testHasLegacyAllocations_ReturnsFalseWhenAllNew(): void
    {
        $rooms = [10 => $this->makeRoom(10, '101', true)];
        $allocations = [
            $this->makeNewAllocation(1, 5, 101, 10, 1, 'A1'),
            $this->makeNewAllocation(2, 5, 102, 10, 2, 'A2'),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);

        $this->assertFalse($engine->hasLegacyAllocations(5));
    }

    /**
     * Returns false when exam has no allocations at all.
     * Validates: Requirement 17.1
     */
    public function testHasLegacyAllocations_ReturnsFalseWhenNoAllocations(): void
    {
        $engine = new TestableSeatAllocationEngine([], []);

        $this->assertFalse($engine->hasLegacyAllocations(5));
    }

    // =========================================================================
    // getLegacyAllocationRooms() tests
    // =========================================================================

    /**
     * Returns only rooms that have legacy allocations.
     * Validates: Requirement 17.2, 17.3
     */
    public function testGetLegacyAllocationRooms_ReturnsRoomsWithLegacyAllocations(): void
    {
        $rooms = [
            10 => $this->makeRoom(10, '101'),
            11 => $this->makeRoom(11, '102', true),
        ];
        $allocations = [
            $this->makeLegacyAllocation(1, 5, 101, 10),
            $this->makeNewAllocation(2, 5, 102, 11, 1, 'A1'),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);
        $result = $engine->getLegacyAllocationRooms(5);

        $this->assertCount(1, $result);
        $this->assertSame(10, $result[0]['room_id']);
        $this->assertSame('101', $result[0]['room_no']);
    }

    /**
     * Returns empty array when no legacy allocations exist.
     * Validates: Requirement 17.1
     */
    public function testGetLegacyAllocationRooms_ReturnsEmptyWhenNoLegacy(): void
    {
        $rooms = [10 => $this->makeRoom(10, '101', true)];
        $allocations = [
            $this->makeNewAllocation(1, 5, 101, 10, 1, 'A1'),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);
        $result = $engine->getLegacyAllocationRooms(5);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    // =========================================================================
    // Mixed legacy and new allocations
    // =========================================================================

    /**
     * Exam has both legacy and new allocations:
     * - hasLegacyAllocations() returns true
     * - getLegacyAllocationRooms() returns only the legacy rooms
     * Validates: Requirements 17.1, 17.2
     */
    public function testMixedAllocations_HasLegacyTrueAndOnlyLegacyRoomsReturned(): void
    {
        $rooms = [
            10 => $this->makeRoom(10, '101'),          // legacy room
            11 => $this->makeRoom(11, '102', true),    // new room
        ];
        $allocations = [
            $this->makeLegacyAllocation(1, 5, 101, 10),
            $this->makeLegacyAllocation(2, 5, 102, 10),
            $this->makeNewAllocation(3, 5, 103, 11, 1, 'A1'),
            $this->makeNewAllocation(4, 5, 104, 11, 2, 'A2'),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);

        $this->assertTrue($engine->hasLegacyAllocations(5));

        $legacyRooms = $engine->getLegacyAllocationRooms(5);
        $this->assertCount(1, $legacyRooms);
        $this->assertSame(10, $legacyRooms[0]['room_id']);
    }

    // =========================================================================
    // Legacy allocation display
    // =========================================================================

    /**
     * Legacy allocations have null seat_identifier (room-level only).
     * Validates: Requirement 17.2
     */
    public function testLegacyAllocation_HasNullSeatIdentifier(): void
    {
        $alloc = $this->makeLegacyAllocation(1, 5, 101, 10);

        $this->assertNull($alloc['seat_identifier']);
        $this->assertNull($alloc['seat_position_id']);
    }

    /**
     * New allocations have seat_identifier set.
     * Validates: Requirement 17.1
     */
    public function testNewAllocation_HasSeatIdentifierSet(): void
    {
        $alloc = $this->makeNewAllocation(1, 5, 101, 10, 1, 'B3');

        $this->assertSame('B3', $alloc['seat_identifier']);
        $this->assertSame(1, $alloc['seat_position_id']);
    }

    // =========================================================================
    // Migration workflow
    // =========================================================================

    /**
     * After configuring a layout for a legacy room (layout_configured = true),
     * the room still appears in getLegacyAllocationRooms() because the legacy
     * allocations (NULL seat_position_id) still exist — they are only removed
     * when allocations are regenerated.
     * Validates: Requirement 17.4
     */
    public function testMigrationWorkflow_RoomStillAppearsAfterLayoutConfigured(): void
    {
        // Room starts unconfigured with legacy allocations
        $rooms = [
            10 => $this->makeRoom(10, '101', false),
        ];
        $allocations = [
            $this->makeLegacyAllocation(1, 5, 101, 10),
            $this->makeLegacyAllocation(2, 5, 102, 10),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);

        // Before layout configuration
        $this->assertTrue($engine->hasLegacyAllocations(5));
        $this->assertCount(1, $engine->getLegacyAllocationRooms(5));

        // Simulate admin configuring the layout (layout_configured = true)
        // but NOT regenerating allocations — legacy rows still have NULL seat_position_id
        $rooms[10]['layout_configured'] = true;
        $engineAfterConfig = new TestableSeatAllocationEngine($allocations, $rooms);

        // Room still appears because legacy allocations (NULL seat_position_id) still exist
        $this->assertTrue($engineAfterConfig->hasLegacyAllocations(5));
        $legacyRooms = $engineAfterConfig->getLegacyAllocationRooms(5);
        $this->assertCount(1, $legacyRooms);
        $this->assertSame(10, $legacyRooms[0]['room_id']);
        $this->assertTrue((bool)$legacyRooms[0]['layout_configured']);
    }

    /**
     * After regenerating allocations (replacing legacy rows with new ones),
     * the room no longer appears in getLegacyAllocationRooms().
     * Validates: Requirement 17.4
     */
    public function testMigrationWorkflow_RoomDisappearsAfterAllocationRegenerated(): void
    {
        $rooms = [
            10 => $this->makeRoom(10, '101', true),
        ];

        // After regeneration: legacy allocations replaced with new ones
        $allocations = [
            $this->makeNewAllocation(10, 5, 101, 10, 1, 'A1'),
            $this->makeNewAllocation(11, 5, 102, 10, 2, 'A2'),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);

        $this->assertFalse($engine->hasLegacyAllocations(5));
        $this->assertEmpty($engine->getLegacyAllocationRooms(5));
    }

    /**
     * getLegacyAllocationRooms() returns rooms ordered by room_no ASC.
     * Validates: Requirement 17.3
     */
    public function testGetLegacyAllocationRooms_OrderedByRoomNo(): void
    {
        $rooms = [
            10 => $this->makeRoom(10, '103'),
            11 => $this->makeRoom(11, '101'),
            12 => $this->makeRoom(12, '102'),
        ];
        $allocations = [
            $this->makeLegacyAllocation(1, 5, 101, 10),
            $this->makeLegacyAllocation(2, 5, 102, 11),
            $this->makeLegacyAllocation(3, 5, 103, 12),
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);
        $result = $engine->getLegacyAllocationRooms(5);

        $this->assertCount(3, $result);
        $this->assertSame('101', $result[0]['room_no']);
        $this->assertSame('102', $result[1]['room_no']);
        $this->assertSame('103', $result[2]['room_no']);
    }

    /**
     * Legacy allocations from a different exam are not included.
     * Validates: Requirement 17.1
     */
    public function testHasLegacyAllocations_FiltersOtherExams(): void
    {
        $rooms = [10 => $this->makeRoom(10, '101')];
        $allocations = [
            $this->makeLegacyAllocation(1, 99, 101, 10), // different exam
        ];

        $engine = new TestableSeatAllocationEngine($allocations, $rooms);

        $this->assertFalse($engine->hasLegacyAllocations(5));
        $this->assertEmpty($engine->getLegacyAllocationRooms(5));
    }
}
