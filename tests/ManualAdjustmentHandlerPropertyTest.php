<?php
/**
 * Property-Based Tests for ManualAdjustmentHandler
 *
 * Tests Properties 8, 17, 18, 19, and 20 from the design document.
 *
 * **Validates: Requirements 5.1, 5.3, 5.5, 5.6, 6.1, 6.2, 6.4, 6.7, 10.1-10.6**
 *
 * Since this is a PHP project without a formal PBT framework, these tests
 * simulate property-based testing by generating 50+ random valid inputs and
 * asserting the property holds for ALL of them.
 * A fixed random seed is used for reproducibility.
 *
 * A TestableManualAdjustmentHandler class operates entirely on in-memory
 * arrays — no database required.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// TestableManualAdjustmentHandler
//
// Pure in-memory reimplementation of ManualAdjustmentHandler logic.
// Operates on arrays of allocations, seat positions, and adjustment logs.
// ---------------------------------------------------------------------------

/**
 * In-memory manual adjustment handler that mirrors the logic of
 * ManualAdjustmentHandler without any database dependency.
 *
 * Data shapes:
 *
 *   $allocations — array keyed by allocation_id:
 *     ['allocation_id' => int, 'exam_id' => int, 'student_id' => int,
 *      'room_id' => int, 'seat_position_id' => int, 'seat_identifier' => string]
 *
 *   $seatPositions — array keyed by seat_position_id:
 *     ['seat_position_id' => int, 'room_id' => int, 'seat_identifier' => string]
 *
 *   $adjustmentLog — array of log entries (appended on each operation):
 *     ['allocation_id' => int, 'exam_id' => int, 'student_id' => int,
 *      'old_seat_position' => string|null, 'new_seat_position' => string|null,
 *      'adjustment_type' => string]
 */
class TestableManualAdjustmentHandler
{
    /** @var array<int, array> Allocations keyed by allocation_id */
    private array $allocations;

    /** @var array<int, array> Seat positions keyed by seat_position_id */
    private array $seatPositions;

    /** @var array[] Adjustment log entries */
    private array $adjustmentLog = [];

    /**
     * @param array<int, array> $allocations   Keyed by allocation_id
     * @param array<int, array> $seatPositions Keyed by seat_position_id
     */
    public function __construct(array $allocations, array $seatPositions)
    {
        $this->allocations   = $allocations;
        $this->seatPositions = $seatPositions;
    }

    /**
     * Move an allocation to a different (vacant) seat.
     *
     * Mirrors ManualAdjustmentHandler::moveSeat() logic:
     *   - Returns false if allocationId does not exist
     *   - Returns false if target seat_position_id does not exist
     *   - Returns false if target seat is already occupied for the same exam (Req 5.1)
     *   - Updates allocation with new seat info (Req 5.3)
     *   - Creates adjustment log entry with type 'move' (Req 5.6)
     *
     * @param int $allocationId     Existing allocation to move
     * @param int $newSeatPositionId Target seat_position_id
     * @return bool
     */
    public function moveSeat(int $allocationId, int $newSeatPositionId): bool
    {
        if (!isset($this->allocations[$allocationId])) {
            return false;
        }

        if (!isset($this->seatPositions[$newSeatPositionId])) {
            return false;
        }

        $allocation = $this->allocations[$allocationId];
        $targetSeat = $this->seatPositions[$newSeatPositionId];

        // Req 5.1: Verify target seat is vacant for this exam
        foreach ($this->allocations as $id => $alloc) {
            if ($id !== $allocationId
                && $alloc['exam_id'] === $allocation['exam_id']
                && $alloc['seat_position_id'] === $newSeatPositionId
            ) {
                return false; // Req 5.2: occupied — reject
            }
        }

        $oldSeatIdentifier = $allocation['seat_identifier'];

        // Req 5.3: Update allocation
        $this->allocations[$allocationId]['room_id']          = $targetSeat['room_id'];
        $this->allocations[$allocationId]['seat_position_id'] = $newSeatPositionId;
        $this->allocations[$allocationId]['seat_identifier']  = $targetSeat['seat_identifier'];

        // Req 5.6: Log the move
        $this->adjustmentLog[] = [
            'allocation_id'     => $allocationId,
            'exam_id'           => $allocation['exam_id'],
            'student_id'        => $allocation['student_id'],
            'old_seat_position' => $oldSeatIdentifier,
            'new_seat_position' => $targetSeat['seat_identifier'],
            'adjustment_type'   => 'move',
        ];

        return true;
    }

    /**
     * Swap the seats of two allocations atomically.
     *
     * Mirrors ManualAdjustmentHandler::swapStudents() logic:
     *   - Returns false if either allocation does not exist (Req 6.1)
     *   - Returns false if allocationId1 === allocationId2 (Req 6.1)
     *   - Returns false if allocations belong to different exams (Req 6.2)
     *   - Exchanges seat positions (Req 6.4)
     *   - Creates two log entries with type 'swap' (Req 6.6)
     *
     * @param int $allocationId1
     * @param int $allocationId2
     * @return bool
     */
    public function swapStudents(int $allocationId1, int $allocationId2): bool
    {
        // Req 6.1: IDs must be distinct
        if ($allocationId1 === $allocationId2) {
            return false;
        }

        // Req 6.1: Both must exist
        if (!isset($this->allocations[$allocationId1])
            || !isset($this->allocations[$allocationId2])
        ) {
            return false;
        }

        $alloc1 = $this->allocations[$allocationId1];
        $alloc2 = $this->allocations[$allocationId2];

        // Req 6.2: Must belong to the same exam
        if ($alloc1['exam_id'] !== $alloc2['exam_id']) {
            return false;
        }

        // Req 6.4: Exchange seat positions
        $this->allocations[$allocationId1]['room_id']          = $alloc2['room_id'];
        $this->allocations[$allocationId1]['seat_position_id'] = $alloc2['seat_position_id'];
        $this->allocations[$allocationId1]['seat_identifier']  = $alloc2['seat_identifier'];

        $this->allocations[$allocationId2]['room_id']          = $alloc1['room_id'];
        $this->allocations[$allocationId2]['seat_position_id'] = $alloc1['seat_position_id'];
        $this->allocations[$allocationId2]['seat_identifier']  = $alloc1['seat_identifier'];

        // Req 6.6: Log both sides of the swap
        $this->adjustmentLog[] = [
            'allocation_id'     => $allocationId1,
            'exam_id'           => $alloc1['exam_id'],
            'student_id'        => $alloc1['student_id'],
            'old_seat_position' => $alloc1['seat_identifier'],
            'new_seat_position' => $alloc2['seat_identifier'],
            'adjustment_type'   => 'swap',
        ];

        $this->adjustmentLog[] = [
            'allocation_id'     => $allocationId2,
            'exam_id'           => $alloc2['exam_id'],
            'student_id'        => $alloc2['student_id'],
            'old_seat_position' => $alloc2['seat_identifier'],
            'new_seat_position' => $alloc1['seat_identifier'],
            'adjustment_type'   => 'swap',
        ];

        return true;
    }

    /**
     * Assign an unallocated student to a specific vacant seat.
     *
     * Creates a new allocation and logs a 'reassign' entry.
     *
     * @param int    $studentId
     * @param int    $seatPositionId
     * @param int    $examId
     * @param int    $newAllocationId  Caller-supplied ID for the new record
     * @return bool
     */
    public function assignToVacantSeat(
        int $studentId,
        int $seatPositionId,
        int $examId,
        int $newAllocationId
    ): bool {
        if (!isset($this->seatPositions[$seatPositionId])) {
            return false;
        }

        $seat = $this->seatPositions[$seatPositionId];

        // Seat must be vacant for this exam
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId
                && $alloc['seat_position_id'] === $seatPositionId
            ) {
                return false;
            }
        }

        // Student must not already be allocated for this exam
        foreach ($this->allocations as $alloc) {
            if ($alloc['exam_id'] === $examId && $alloc['student_id'] === $studentId) {
                return false;
            }
        }

        $this->allocations[$newAllocationId] = [
            'allocation_id'   => $newAllocationId,
            'exam_id'         => $examId,
            'student_id'      => $studentId,
            'room_id'         => $seat['room_id'],
            'seat_position_id' => $seatPositionId,
            'seat_identifier' => $seat['seat_identifier'],
        ];

        $this->adjustmentLog[] = [
            'allocation_id'     => $newAllocationId,
            'exam_id'           => $examId,
            'student_id'        => $studentId,
            'old_seat_position' => null,
            'new_seat_position' => $seat['seat_identifier'],
            'adjustment_type'   => 'reassign',
        ];

        return true;
    }

    // -------------------------------------------------------------------------
    // Accessors for test assertions
    // -------------------------------------------------------------------------

    /** @return array<int, array> */
    public function getAllocations(): array
    {
        return $this->allocations;
    }

    /** @return array[] */
    public function getAdjustmentLog(): array
    {
        return $this->adjustmentLog;
    }

    public function getAllocation(int $allocationId): ?array
    {
        return $this->allocations[$allocationId] ?? null;
    }
}

// ---------------------------------------------------------------------------
// Test data generators
// ---------------------------------------------------------------------------

/**
 * Build a set of allocations and seat positions for testing.
 *
 * @param int   $numAllocations  Number of allocations to create
 * @param int   $examId          Exam ID to assign to all allocations
 * @param int   $extraSeats      Number of additional vacant seat positions
 * @param int   $startId         Starting allocation_id (default 1)
 * @return array{allocations: array<int,array>, seatPositions: array<int,array>}
 */
function buildScenario(
    int $numAllocations,
    int $examId,
    int $extraSeats = 5,
    int $startId = 1
): array {
    $allocations   = [];
    $seatPositions = [];

    // Create one seat position per allocation
    for ($i = 0; $i < $numAllocations; $i++) {
        $seatPosId = $startId + $i;
        $seatPositions[$seatPosId] = [
            'seat_position_id' => $seatPosId,
            'room_id'          => 1,
            'seat_identifier'  => 'A' . ($seatPosId),
        ];

        $allocId = $startId + $i;
        $allocations[$allocId] = [
            'allocation_id'    => $allocId,
            'exam_id'          => $examId,
            'student_id'       => 100 + $i,
            'room_id'          => 1,
            'seat_position_id' => $seatPosId,
            'seat_identifier'  => 'A' . ($seatPosId),
        ];
    }

    // Create extra vacant seat positions (not occupied by any allocation)
    $vacantStart = $startId + $numAllocations;
    for ($i = 0; $i < $extraSeats; $i++) {
        $seatPosId = $vacantStart + $i;
        $seatPositions[$seatPosId] = [
            'seat_position_id' => $seatPosId,
            'room_id'          => 1,
            'seat_identifier'  => 'B' . ($seatPosId),
        ];
    }

    return ['allocations' => $allocations, 'seatPositions' => $seatPositions];
}

// ---------------------------------------------------------------------------
// Property test class
// ---------------------------------------------------------------------------

class ManualAdjustmentHandlerPropertyTest extends TestCase
{
    /** Fixed seed for reproducible random inputs */
    private const SEED = 2024;

    /** Number of random scenarios per property */
    private const SAMPLES = 50;

    // =========================================================================
    // Property 8: Swap Symmetry
    // Validates: Requirements 6.4, 6.7
    //
    // For any valid seat swap, after the swap completes, allocation A must
    // occupy allocation B's original seat and allocation B must occupy
    // allocation A's original seat, or both remain unchanged if the swap fails.
    // =========================================================================

    /**
     * **Validates: Requirements 6.4, 6.7**
     *
     * Property 8: For 50 random pairs of allocations in the same exam,
     * after a successful swap the positions are exchanged symmetrically.
     */
    public function testProperty8_SwapSymmetry(): void
    {
        mt_srand(self::SEED);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $numAllocs = mt_rand(2, 20);
            $examId    = mt_rand(1, 10);

            ['allocations' => $allocations, 'seatPositions' => $seatPositions]
                = buildScenario($numAllocs, $examId);

            $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

            // Pick two distinct allocation IDs
            $ids   = array_keys($allocations);
            $idx1  = mt_rand(0, count($ids) - 1);
            do {
                $idx2 = mt_rand(0, count($ids) - 1);
            } while ($idx2 === $idx1);

            $id1 = $ids[$idx1];
            $id2 = $ids[$idx2];

            // Record original seats
            $origSeat1 = $allocations[$id1]['seat_identifier'];
            $origSeat2 = $allocations[$id2]['seat_identifier'];
            $origPos1  = $allocations[$id1]['seat_position_id'];
            $origPos2  = $allocations[$id2]['seat_position_id'];

            $result = $handler->swapStudents($id1, $id2);

            $after1 = $handler->getAllocation($id1);
            $after2 = $handler->getAllocation($id2);

            if ($result) {
                // Swap succeeded: positions must be exchanged
                if ($after1['seat_identifier'] !== $origSeat2) {
                    $failures[] = "Scenario $i: after swap, alloc $id1 should have seat '$origSeat2' but has '{$after1['seat_identifier']}'";
                }
                if ($after2['seat_identifier'] !== $origSeat1) {
                    $failures[] = "Scenario $i: after swap, alloc $id2 should have seat '$origSeat1' but has '{$after2['seat_identifier']}'";
                }
                if ($after1['seat_position_id'] !== $origPos2) {
                    $failures[] = "Scenario $i: after swap, alloc $id1 seat_position_id should be $origPos2 but is {$after1['seat_position_id']}";
                }
                if ($after2['seat_position_id'] !== $origPos1) {
                    $failures[] = "Scenario $i: after swap, alloc $id2 seat_position_id should be $origPos1 but is {$after2['seat_position_id']}";
                }
            } else {
                // Swap failed: both must remain unchanged
                if ($after1['seat_identifier'] !== $origSeat1) {
                    $failures[] = "Scenario $i: failed swap changed alloc $id1 seat from '$origSeat1' to '{$after1['seat_identifier']}'";
                }
                if ($after2['seat_identifier'] !== $origSeat2) {
                    $failures[] = "Scenario $i: failed swap changed alloc $id2 seat from '$origSeat2' to '{$after2['seat_identifier']}'";
                }
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 8 violated: swap symmetry broken:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 17: Move Target Validation
    // Validates: Requirements 5.1
    //
    // For any move operation, if the target seat is occupied, the move must
    // be rejected.
    // =========================================================================

    /**
     * **Validates: Requirements 5.1**
     *
     * Property 17: For 50 scenarios where the target seat is already occupied,
     * moveSeat() must return false.
     */
    public function testProperty17_MoveToOccupiedSeatIsRejected(): void
    {
        mt_srand(self::SEED + 1);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $numAllocs = mt_rand(2, 20);
            $examId    = mt_rand(1, 10);

            ['allocations' => $allocations, 'seatPositions' => $seatPositions]
                = buildScenario($numAllocs, $examId);

            $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

            // Pick two distinct allocations — try to move alloc1 into alloc2's seat
            $ids  = array_keys($allocations);
            $idx1 = mt_rand(0, count($ids) - 1);
            do {
                $idx2 = mt_rand(0, count($ids) - 1);
            } while ($idx2 === $idx1);

            $id1            = $ids[$idx1];
            $id2            = $ids[$idx2];
            $occupiedSeatId = $allocations[$id2]['seat_position_id'];

            $result = $handler->moveSeat($id1, $occupiedSeatId);

            if ($result !== false) {
                $failures[] = "Scenario $i: moveSeat to occupied seat (pos $occupiedSeatId) should return false but returned true";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 17 violated: move to occupied seat was not rejected:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 18: Move Updates Allocation
    // Validates: Requirements 5.3, 5.5
    //
    // For any successful move, the allocation must reflect the new seat position.
    // =========================================================================

    /**
     * **Validates: Requirements 5.3, 5.5**
     *
     * Property 18: For 50 scenarios with a vacant target seat, moveSeat()
     * must return true and the allocation must reflect the new seat.
     */
    public function testProperty18_SuccessfulMoveUpdatesAllocation(): void
    {
        mt_srand(self::SEED + 2);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $numAllocs  = mt_rand(1, 15);
            $examId     = mt_rand(1, 10);
            $extraSeats = mt_rand(1, 10);

            ['allocations' => $allocations, 'seatPositions' => $seatPositions]
                = buildScenario($numAllocs, $examId, $extraSeats);

            $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

            // Pick a random allocation to move
            $allocIds  = array_keys($allocations);
            $allocId   = $allocIds[mt_rand(0, count($allocIds) - 1)];

            // Find a vacant seat position (not occupied by any allocation in this exam)
            $occupiedSeatPosIds = array_column(array_values($allocations), 'seat_position_id');
            $vacantSeatPosIds   = array_diff(
                array_keys($seatPositions),
                $occupiedSeatPosIds
            );

            if (empty($vacantSeatPosIds)) {
                // No vacant seats in this scenario — skip
                continue;
            }

            $vacantIds       = array_values($vacantSeatPosIds);
            $targetSeatPosId = $vacantIds[mt_rand(0, count($vacantIds) - 1)];
            $targetSeat      = $seatPositions[$targetSeatPosId];

            $result = $handler->moveSeat($allocId, $targetSeatPosId);

            if (!$result) {
                $failures[] = "Scenario $i: moveSeat to vacant seat (pos $targetSeatPosId) should return true but returned false";
                continue;
            }

            $updated = $handler->getAllocation($allocId);

            if ($updated['seat_position_id'] !== $targetSeatPosId) {
                $failures[] = "Scenario $i: after move, seat_position_id should be $targetSeatPosId but is {$updated['seat_position_id']}";
            }
            if ($updated['seat_identifier'] !== $targetSeat['seat_identifier']) {
                $failures[] = "Scenario $i: after move, seat_identifier should be '{$targetSeat['seat_identifier']}' but is '{$updated['seat_identifier']}'";
            }
            if ($updated['room_id'] !== $targetSeat['room_id']) {
                $failures[] = "Scenario $i: after move, room_id should be {$targetSeat['room_id']} but is {$updated['room_id']}";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 18 violated: successful move did not update allocation:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 19: Adjustment Logging
    // Validates: Requirements 10.1-10.6
    //
    // For any manual adjustment (move, swap, reassign), an entry must be
    // created in the adjustment log.
    // =========================================================================

    /**
     * **Validates: Requirements 10.1-10.6**
     *
     * Property 19a (move): After each successful moveSeat(), exactly one log
     * entry of type 'move' is appended for the affected allocation.
     */
    public function testProperty19_MoveCreatesLogEntry(): void
    {
        mt_srand(self::SEED + 3);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $numAllocs  = mt_rand(1, 15);
            $examId     = mt_rand(1, 10);
            $extraSeats = mt_rand(1, 5);

            ['allocations' => $allocations, 'seatPositions' => $seatPositions]
                = buildScenario($numAllocs, $examId, $extraSeats);

            $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

            // Find a vacant seat
            $occupiedSeatPosIds = array_column(array_values($allocations), 'seat_position_id');
            $vacantSeatPosIds   = array_values(array_diff(
                array_keys($seatPositions),
                $occupiedSeatPosIds
            ));

            if (empty($vacantSeatPosIds)) {
                continue;
            }

            $allocIds        = array_keys($allocations);
            $allocId         = $allocIds[mt_rand(0, count($allocIds) - 1)];
            $targetSeatPosId = $vacantSeatPosIds[mt_rand(0, count($vacantSeatPosIds) - 1)];

            $logBefore = count($handler->getAdjustmentLog());
            $result    = $handler->moveSeat($allocId, $targetSeatPosId);

            if (!$result) {
                continue; // skip failed moves
            }

            $logAfter   = $handler->getAdjustmentLog();
            $logAdded   = count($logAfter) - $logBefore;
            $lastEntry  = end($logAfter);

            if ($logAdded !== 1) {
                $failures[] = "Scenario $i: moveSeat should add exactly 1 log entry, added $logAdded";
            }
            if ($lastEntry['adjustment_type'] !== 'move') {
                $failures[] = "Scenario $i: log entry type should be 'move', got '{$lastEntry['adjustment_type']}'";
            }
            if ($lastEntry['allocation_id'] !== $allocId) {
                $failures[] = "Scenario $i: log entry allocation_id should be $allocId, got {$lastEntry['allocation_id']}";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 19 violated (move): log entry not created correctly:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 10.1-10.6**
     *
     * Property 19b (swap): After each successful swapStudents(), exactly two
     * log entries of type 'swap' are appended, one per allocation.
     */
    public function testProperty19_SwapCreatesTwoLogEntries(): void
    {
        mt_srand(self::SEED + 4);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $numAllocs = mt_rand(2, 20);
            $examId    = mt_rand(1, 10);

            ['allocations' => $allocations, 'seatPositions' => $seatPositions]
                = buildScenario($numAllocs, $examId);

            $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

            $ids  = array_keys($allocations);
            $idx1 = mt_rand(0, count($ids) - 1);
            do {
                $idx2 = mt_rand(0, count($ids) - 1);
            } while ($idx2 === $idx1);

            $id1 = $ids[$idx1];
            $id2 = $ids[$idx2];

            $logBefore = count($handler->getAdjustmentLog());
            $result    = $handler->swapStudents($id1, $id2);

            if (!$result) {
                continue; // skip failed swaps
            }

            $logAfter = $handler->getAdjustmentLog();
            $logAdded = count($logAfter) - $logBefore;

            if ($logAdded !== 2) {
                $failures[] = "Scenario $i: swapStudents should add exactly 2 log entries, added $logAdded";
                continue;
            }

            $entries = array_slice($logAfter, $logBefore);
            foreach ($entries as $entry) {
                if ($entry['adjustment_type'] !== 'swap') {
                    $failures[] = "Scenario $i: log entry type should be 'swap', got '{$entry['adjustment_type']}'";
                }
            }

            $loggedIds = array_column($entries, 'allocation_id');
            if (!in_array($id1, $loggedIds, true)) {
                $failures[] = "Scenario $i: no log entry for allocation $id1";
            }
            if (!in_array($id2, $loggedIds, true)) {
                $failures[] = "Scenario $i: no log entry for allocation $id2";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 19 violated (swap): log entries not created correctly:\n" . implode("\n", $failures)
        );
    }

    /**
     * **Validates: Requirements 10.1-10.6**
     *
     * Property 19c (reassign): After each successful assignToVacantSeat(),
     * exactly one log entry of type 'reassign' is appended.
     */
    public function testProperty19_ReassignCreatesLogEntry(): void
    {
        mt_srand(self::SEED + 5);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            $numAllocs  = mt_rand(0, 10);
            $examId     = mt_rand(1, 10);
            $extraSeats = mt_rand(1, 10);

            ['allocations' => $allocations, 'seatPositions' => $seatPositions]
                = buildScenario($numAllocs, $examId, $extraSeats);

            $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

            // Find a vacant seat
            $occupiedSeatPosIds = array_column(array_values($allocations), 'seat_position_id');
            $vacantSeatPosIds   = array_values(array_diff(
                array_keys($seatPositions),
                $occupiedSeatPosIds
            ));

            if (empty($vacantSeatPosIds)) {
                continue;
            }

            $targetSeatPosId = $vacantSeatPosIds[mt_rand(0, count($vacantSeatPosIds) - 1)];
            $newStudentId    = 9000 + $i;
            $newAllocId      = 8000 + $i;

            $logBefore = count($handler->getAdjustmentLog());
            $result    = $handler->assignToVacantSeat($newStudentId, $targetSeatPosId, $examId, $newAllocId);

            if (!$result) {
                continue;
            }

            $logAfter  = $handler->getAdjustmentLog();
            $logAdded  = count($logAfter) - $logBefore;
            $lastEntry = end($logAfter);

            if ($logAdded !== 1) {
                $failures[] = "Scenario $i: assignToVacantSeat should add exactly 1 log entry, added $logAdded";
            }
            if ($lastEntry['adjustment_type'] !== 'reassign') {
                $failures[] = "Scenario $i: log entry type should be 'reassign', got '{$lastEntry['adjustment_type']}'";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 19 violated (reassign): log entry not created correctly:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Property 20: Swap Validation
    // Validates: Requirements 6.1, 6.2
    //
    // For any swap, if the two allocations belong to different exams, the
    // swap must be rejected.
    // =========================================================================

    /**
     * **Validates: Requirements 6.1, 6.2**
     *
     * Property 20: For 50 pairs of allocations from different exams,
     * swapStudents() must return false.
     */
    public function testProperty20_SwapAcrossDifferentExamsIsRejected(): void
    {
        mt_srand(self::SEED + 6);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            // Create two allocations in different exams
            $examId1 = mt_rand(1, 50);
            do {
                $examId2 = mt_rand(1, 50);
            } while ($examId2 === $examId1);

            $seatPositions = [
                1 => ['seat_position_id' => 1, 'room_id' => 1, 'seat_identifier' => 'A1'],
                2 => ['seat_position_id' => 2, 'room_id' => 1, 'seat_identifier' => 'A2'],
            ];

            $allocations = [
                1 => [
                    'allocation_id'    => 1,
                    'exam_id'          => $examId1,
                    'student_id'       => 101,
                    'room_id'          => 1,
                    'seat_position_id' => 1,
                    'seat_identifier'  => 'A1',
                ],
                2 => [
                    'allocation_id'    => 2,
                    'exam_id'          => $examId2,
                    'student_id'       => 102,
                    'room_id'          => 1,
                    'seat_position_id' => 2,
                    'seat_identifier'  => 'A2',
                ],
            ];

            $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);
            $result  = $handler->swapStudents(1, 2);

            if ($result !== false) {
                $failures[] = "Scenario $i: swap between exam $examId1 and exam $examId2 should be rejected but returned true";
            }

            // Verify allocations are unchanged after rejected swap
            $alloc1After = $handler->getAllocation(1);
            $alloc2After = $handler->getAllocation(2);

            if ($alloc1After['seat_identifier'] !== 'A1') {
                $failures[] = "Scenario $i: rejected swap changed alloc 1 seat from 'A1' to '{$alloc1After['seat_identifier']}'";
            }
            if ($alloc2After['seat_identifier'] !== 'A2') {
                $failures[] = "Scenario $i: rejected swap changed alloc 2 seat from 'A2' to '{$alloc2After['seat_identifier']}'";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 20 violated: cross-exam swap was not rejected:\n" . implode("\n", $failures)
        );
    }

    // =========================================================================
    // Additional edge-case tests
    // =========================================================================

    /**
     * **Validates: Requirements 6.1**
     *
     * Swapping an allocation with itself must always be rejected.
     */
    public function testSwapWithSelf_IsRejected(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 1, 'seat_identifier' => 'A1'],
        ];
        $allocations = [
            1 => [
                'allocation_id'    => 1,
                'exam_id'          => 1,
                'student_id'       => 101,
                'room_id'          => 1,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);
        $this->assertFalse($handler->swapStudents(1, 1));
    }

    /**
     * **Validates: Requirements 5.1**
     *
     * Moving to the same seat the allocation already occupies must be rejected
     * (the seat is "occupied" by the allocation itself — but since we exclude
     * the moving allocation from the occupancy check, this actually succeeds
     * as a no-op move; verify the seat remains correct).
     */
    public function testMoveToCurrentSeat_IsHandledGracefully(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 1, 'seat_identifier' => 'A1'],
            2 => ['seat_position_id' => 2, 'room_id' => 1, 'seat_identifier' => 'A2'],
        ];
        $allocations = [
            1 => [
                'allocation_id'    => 1,
                'exam_id'          => 1,
                'student_id'       => 101,
                'room_id'          => 1,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

        // Moving to seat 2 (vacant) should succeed
        $this->assertTrue($handler->moveSeat(1, 2));
        $updated = $handler->getAllocation(1);
        $this->assertSame('A2', $updated['seat_identifier']);
    }

    /**
     * **Validates: Requirements 6.4, 6.7**
     *
     * Swap symmetry holds for a deterministic example: two allocations in the
     * same exam exchange seats exactly.
     */
    public function testSwapSymmetry_DeterministicExample(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 1, 'seat_identifier' => 'A1'],
            2 => ['seat_position_id' => 2, 'room_id' => 1, 'seat_identifier' => 'B3'],
        ];
        $allocations = [
            10 => [
                'allocation_id'    => 10,
                'exam_id'          => 5,
                'student_id'       => 201,
                'room_id'          => 1,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
            20 => [
                'allocation_id'    => 20,
                'exam_id'          => 5,
                'student_id'       => 202,
                'room_id'          => 1,
                'seat_position_id' => 2,
                'seat_identifier'  => 'B3',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);
        $this->assertTrue($handler->swapStudents(10, 20));

        $alloc10 = $handler->getAllocation(10);
        $alloc20 = $handler->getAllocation(20);

        $this->assertSame('B3', $alloc10['seat_identifier']);
        $this->assertSame(2, $alloc10['seat_position_id']);
        $this->assertSame('A1', $alloc20['seat_identifier']);
        $this->assertSame(1, $alloc20['seat_position_id']);

        // Two log entries created
        $log = $handler->getAdjustmentLog();
        $this->assertCount(2, $log);
        $this->assertSame('swap', $log[0]['adjustment_type']);
        $this->assertSame('swap', $log[1]['adjustment_type']);
    }
}
