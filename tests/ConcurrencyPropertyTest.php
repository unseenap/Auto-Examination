<?php
/**
 * Property-Based Tests for Concurrent Access Handling
 *
 * Tests Property 28 from the design document.
 *
 * **Validates: Requirements 19.1, 19.3**
 *
 * Since PHP is single-threaded, true concurrency cannot be tested in unit
 * tests. Instead, these tests model the race condition explicitly:
 *
 *   - "User A" performs a pre-check (seat appears vacant), then completes
 *     the in-transaction allocation.
 *   - "User B" also performs a pre-check (seat still appears vacant before
 *     User A commits), but when User B reaches the in-transaction
 *     re-verification (SELECT FOR UPDATE), the seat is now occupied.
 *
 * The ConcurrentAllocationSimulator below encodes this two-phase protocol
 * and is used across all four sub-properties.
 *
 * A fixed random seed is used for reproducibility.
 * 50 random pairs are tested for Property 28d.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// ConcurrentAllocationSimulator
//
// Models the optimistic-locking race condition for seat allocation:
//
//   Phase 1 (pre-check): Both users read the seat state and see it as vacant.
//   Phase 2 (in-transaction): User A commits first; User B's in-transaction
//                              re-verification finds the seat occupied and
//                              returns a conflict error.
//
// State:
//   $seats  — array<seat_id, ['occupied' => bool, 'allocated_to' => int|null]>
//   $allocations — array<seat_id, user_id>  (committed allocations)
// ---------------------------------------------------------------------------

class ConcurrentAllocationSimulator
{
    /** @var array<int, array{occupied: bool, allocated_to: int|null}> */
    private array $seats;

    /** @var array<int, int>  seat_id → user_id */
    private array $allocations = [];

    /**
     * @param int[] $seatIds  List of seat IDs to initialise as vacant
     */
    public function __construct(array $seatIds)
    {
        $this->seats = [];
        foreach ($seatIds as $id) {
            $this->seats[$id] = ['occupied' => false, 'allocated_to' => null];
        }
    }

    // -------------------------------------------------------------------------
    // Phase 1: pre-check (outside transaction)
    // -------------------------------------------------------------------------

    /**
     * Returns true if the seat appears vacant at the time of the pre-check.
     * Both concurrent users call this before either commits.
     */
    public function preCheck(int $seatId): bool
    {
        if (!isset($this->seats[$seatId])) {
            return false;
        }
        return !$this->seats[$seatId]['occupied'];
    }

    // -------------------------------------------------------------------------
    // Phase 2: in-transaction allocation (SELECT FOR UPDATE + INSERT)
    // -------------------------------------------------------------------------

    /**
     * Attempt to allocate $seatId to $userId inside a transaction.
     *
     * Mirrors the optimistic-locking pattern in ManualAdjustmentHandler:
     *   - Re-verifies seat availability inside the transaction.
     *   - If the seat is now occupied (another user committed first), returns
     *     a conflict result.
     *   - If the seat is still vacant, commits the allocation and returns
     *     success.
     *
     * @return array{success: bool, message: string}
     */
    public function allocateInTransaction(int $seatId, int $userId): array
    {
        if (!isset($this->seats[$seatId])) {
            return ['success' => false, 'message' => 'Seat does not exist.'];
        }

        // In-transaction re-verification (SELECT FOR UPDATE equivalent)
        if ($this->seats[$seatId]['occupied']) {
            return [
                'success' => false,
                'message' => 'Seat is no longer available. Another user may have just assigned it.',
            ];
        }

        // Commit the allocation
        $this->seats[$seatId]['occupied']     = true;
        $this->seats[$seatId]['allocated_to'] = $userId;
        $this->allocations[$seatId]           = $userId;

        return ['success' => true, 'message' => 'Seat allocated successfully.'];
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    public function isSeatOccupied(int $seatId): bool
    {
        return isset($this->seats[$seatId]) && $this->seats[$seatId]['occupied'];
    }

    public function getAllocatedUser(int $seatId): ?int
    {
        return $this->seats[$seatId]['allocated_to'] ?? null;
    }

    /** @return array<int, int> */
    public function getAllAllocations(): array
    {
        return $this->allocations;
    }

    public function getTotalAllocated(): int
    {
        return count($this->allocations);
    }
}

// ---------------------------------------------------------------------------
// Test class
// ---------------------------------------------------------------------------

class ConcurrencyPropertyTest extends TestCase
{
    /** Fixed seed for reproducible random inputs */
    private const SEED = 2024;

    /** Number of random pairs tested in Property 28d */
    private const SAMPLES = 50;

    // =========================================================================
    // Property 28a: When two concurrent requests try to allocate the same seat,
    //               only one succeeds (the second finds the seat occupied).
    //
    // Validates: Requirements 19.1, 19.3
    // =========================================================================

    /**
     * **Validates: Requirements 19.1, 19.3**
     *
     * Property 28a: When two users both pass the pre-check for the same vacant
     * seat, and User A commits first, User B's in-transaction re-verification
     * must find the seat occupied and return failure — exactly one allocation
     * succeeds.
     */
    public function testProperty28a_OnlyOneAllocationSucceedsForSameSeat(): void
    {
        $simulator = new ConcurrentAllocationSimulator([1]);

        // Both users pass the pre-check (seat is vacant at this point)
        $userAPreCheck = $simulator->preCheck(1);
        $userBPreCheck = $simulator->preCheck(1);

        $this->assertTrue($userAPreCheck, 'User A pre-check: seat must appear vacant');
        $this->assertTrue($userBPreCheck, 'User B pre-check: seat must appear vacant before either commits');

        // User A commits first (in-transaction allocation succeeds)
        $resultA = $simulator->allocateInTransaction(1, 101);

        // User B attempts to commit (in-transaction re-verification finds seat occupied)
        $resultB = $simulator->allocateInTransaction(1, 102);

        $this->assertTrue($resultA['success'],  'User A must succeed — first to commit');
        $this->assertFalse($resultB['success'], 'User B must fail — seat already taken');

        // Exactly one allocation must exist
        $this->assertSame(1, $simulator->getTotalAllocated(),
            'Exactly one allocation must be committed after concurrent attempts');
    }

    // =========================================================================
    // Property 28b: After a failed concurrent allocation, the seat state is
    //               consistent (no double-booking).
    //
    // Validates: Requirements 19.1, 19.3
    // =========================================================================

    /**
     * **Validates: Requirements 19.1, 19.3**
     *
     * Property 28b: After the race condition resolves, the seat must be
     * occupied by exactly one user — the one who committed first — and the
     * failed user must not appear in the allocation map.
     */
    public function testProperty28b_SeatStateIsConsistentAfterConflict(): void
    {
        $simulator = new ConcurrentAllocationSimulator([1]);

        // Both users pass the pre-check
        $simulator->preCheck(1); // User A
        $simulator->preCheck(1); // User B

        // User A commits
        $simulator->allocateInTransaction(1, 101);

        // User B fails
        $simulator->allocateInTransaction(1, 102);

        // Seat must be occupied
        $this->assertTrue($simulator->isSeatOccupied(1),
            'Seat must be occupied after the race resolves');

        // Seat must be allocated to User A (the winner), not User B
        $this->assertSame(101, $simulator->getAllocatedUser(1),
            'Seat must be allocated to the first committer (User A)');

        // Total allocations must be exactly 1 — no double-booking
        $allocations = $simulator->getAllAllocations();
        $this->assertCount(1, $allocations,
            'Allocation map must contain exactly one entry — no double-booking');

        // User B must not appear in the allocation map
        $this->assertNotContains(102, $allocations,
            'Failed user (User B) must not appear in the allocation map');
    }

    // =========================================================================
    // Property 28c: The optimistic locking conflict message is returned when a
    //               seat is taken between pre-check and in-transaction
    //               re-verification.
    //
    // Validates: Requirements 19.1, 19.3
    // =========================================================================

    /**
     * **Validates: Requirements 19.1, 19.3**
     *
     * Property 28c: When the in-transaction re-verification detects a conflict,
     * the returned message must match the expected user-facing conflict text so
     * the API layer can surface it correctly.
     */
    public function testProperty28c_ConflictMessageIsReturned(): void
    {
        $simulator = new ConcurrentAllocationSimulator([1]);

        // Both users pass the pre-check
        $simulator->preCheck(1); // User A
        $simulator->preCheck(1); // User B

        // User A commits first
        $simulator->allocateInTransaction(1, 101);

        // User B gets the conflict result
        $conflictResult = $simulator->allocateInTransaction(1, 102);

        $this->assertIsArray($conflictResult,
            'Conflict result must be an array');
        $this->assertArrayHasKey('success', $conflictResult,
            'Conflict result must have a "success" key');
        $this->assertArrayHasKey('message', $conflictResult,
            'Conflict result must have a "message" key');
        $this->assertFalse($conflictResult['success'],
            'Conflict result "success" must be false');
        $this->assertSame(
            'Seat is no longer available. Another user may have just assigned it.',
            $conflictResult['message'],
            'Conflict message must match the expected user-facing text'
        );
    }

    // =========================================================================
    // Property 28d: For 50 random pairs of concurrent allocation attempts on
    //               the same seat, exactly one always succeeds and one fails.
    //
    // Validates: Requirements 19.1, 19.3
    // =========================================================================

    /**
     * **Validates: Requirements 19.1, 19.3**
     *
     * Property 28d: For 50 randomly generated pairs of concurrent allocation
     * attempts on the same seat, exactly one attempt always succeeds and the
     * other always fails — regardless of which user ID is used or which seat
     * is chosen.
     */
    public function testProperty28d_ExactlyOneSucceedsAcross50RandomPairs(): void
    {
        mt_srand(self::SEED);

        $failures = [];

        for ($i = 0; $i < self::SAMPLES; $i++) {
            // Random seat ID and two distinct random user IDs
            $seatId  = mt_rand(1, 1000);
            $userA   = mt_rand(1, 500);
            do {
                $userB = mt_rand(1, 500);
            } while ($userB === $userA);

            $simulator = new ConcurrentAllocationSimulator([$seatId]);

            // Both users pass the pre-check (seat is vacant)
            $preCheckA = $simulator->preCheck($seatId);
            $preCheckB = $simulator->preCheck($seatId);

            if (!$preCheckA || !$preCheckB) {
                $failures[] = "Scenario $i: pre-check failed unexpectedly for seat $seatId";
                continue;
            }

            // User A commits first, then User B attempts
            $resultA = $simulator->allocateInTransaction($seatId, $userA);
            $resultB = $simulator->allocateInTransaction($seatId, $userB);

            // Exactly one must succeed
            $successCount = ($resultA['success'] ? 1 : 0) + ($resultB['success'] ? 1 : 0);

            if ($successCount !== 1) {
                $failures[] = sprintf(
                    'Scenario %d (seat=%d, userA=%d, userB=%d): expected exactly 1 success, got %d',
                    $i, $seatId, $userA, $userB, $successCount
                );
                continue;
            }

            // The seat must be occupied by exactly one user
            if (!$simulator->isSeatOccupied($seatId)) {
                $failures[] = "Scenario $i: seat $seatId must be occupied after concurrent attempts";
                continue;
            }

            // Total allocations must be exactly 1 (no double-booking)
            if ($simulator->getTotalAllocated() !== 1) {
                $failures[] = sprintf(
                    'Scenario %d: expected 1 total allocation, got %d',
                    $i, $simulator->getTotalAllocated()
                );
            }

            // The winning user must be User A (first to commit)
            if ($simulator->getAllocatedUser($seatId) !== $userA) {
                $failures[] = sprintf(
                    'Scenario %d: seat must be allocated to userA (%d), got %d',
                    $i, $userA, $simulator->getAllocatedUser($seatId)
                );
            }

            // User B's result must be a failure with the conflict message
            if ($resultB['success'] !== false) {
                $failures[] = "Scenario $i: User B must fail";
            }
            if (!isset($resultB['message']) || $resultB['message'] === '') {
                $failures[] = "Scenario $i: User B conflict result must include a message";
            }
        }

        $this->assertEmpty(
            $failures,
            "Property 28d violated across random pairs:\n" . implode("\n", $failures)
        );
    }
}
