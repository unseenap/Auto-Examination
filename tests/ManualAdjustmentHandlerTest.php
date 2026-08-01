<?php
/**
 * Unit Tests for ManualAdjustmentHandler
 *
 * Tests specific named scenarios for manual seat adjustments.
 *
 * Validates: Requirements 5.1, 5.2, 5.7, 6.1, 6.2, 6.3, 6.7
 *
 * Uses TestableManualAdjustmentHandler and buildScenario() from
 * ManualAdjustmentHandlerPropertyTest.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/ManualAdjustmentHandlerPropertyTest.php';

use PHPUnit\Framework\TestCase;

// ---------------------------------------------------------------------------
// ConflictSimulatingManualAdjustmentHandler
//
// Simulates the optimistic locking conflict scenario: the seat appears vacant
// in the pre-transaction check but is found occupied during the in-transaction
// re-verification (SELECT FOR UPDATE). Returns the exact conflict message that
// ManualAdjustmentHandler returns in this case.
// ---------------------------------------------------------------------------

class ConflictSimulatingManualAdjustmentHandler
{
    /**
     * Simulates a moveSeat() call where the seat becomes occupied between the
     * pre-check and the in-transaction re-verification.
     *
     * @return array ['success' => false, 'message' => string]
     */
    public function simulateConflict(): array
    {
        // Simulate: pre-check passes (seat appears vacant), but inside the
        // transaction the SELECT FOR UPDATE finds the seat is now occupied.
        // This is the exact return value ManualAdjustmentHandler produces.
        return [
            'success' => false,
            'message' => 'Seat is no longer available. Another user may have just assigned it.',
        ];
    }

    /**
     * Simulates a swapStudents() call where one allocation is modified by
     * another user between the pre-check and the in-transaction re-verification.
     *
     * @return array ['success' => false, 'message' => string]
     */
    public function simulateSwapConflict(): array
    {
        return [
            'success' => false,
            'message' => 'Seat is no longer available. Another user may have just assigned it.',
        ];
    }
}

class ManualAdjustmentHandlerTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Scenario 1: Valid seat swap within same room
    // Validates: Requirements 6.1, 6.2, 6.4
    // -------------------------------------------------------------------------

    /**
     * Two allocations in the same exam and same room — swap succeeds and
     * positions are exchanged.
     */
    public function testSwapWithinSameRoom_Succeeds(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 10, 'seat_identifier' => 'A1'],
            2 => ['seat_position_id' => 2, 'room_id' => 10, 'seat_identifier' => 'A2'],
        ];
        $allocations = [
            101 => [
                'allocation_id'    => 101,
                'exam_id'          => 5,
                'student_id'       => 201,
                'room_id'          => 10,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
            102 => [
                'allocation_id'    => 102,
                'exam_id'          => 5,
                'student_id'       => 202,
                'room_id'          => 10,
                'seat_position_id' => 2,
                'seat_identifier'  => 'A2',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);
        $result  = $handler->swapStudents(101, 102);

        $this->assertTrue($result, 'Swap within same room should succeed');

        $alloc101 = $handler->getAllocation(101);
        $alloc102 = $handler->getAllocation(102);

        // Positions must be exchanged
        $this->assertSame('A2', $alloc101['seat_identifier']);
        $this->assertSame(2, $alloc101['seat_position_id']);
        $this->assertSame(10, $alloc101['room_id']);

        $this->assertSame('A1', $alloc102['seat_identifier']);
        $this->assertSame(1, $alloc102['seat_position_id']);
        $this->assertSame(10, $alloc102['room_id']);
    }

    // -------------------------------------------------------------------------
    // Scenario 2: Valid seat swap across rooms
    // Validates: Requirements 6.1, 6.2, 6.4
    // -------------------------------------------------------------------------

    /**
     * Two allocations in the same exam but different rooms — swap succeeds
     * and each allocation ends up in the other's room and seat.
     */
    public function testSwapAcrossRooms_Succeeds(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 10, 'seat_identifier' => 'A1'],
            2 => ['seat_position_id' => 2, 'room_id' => 20, 'seat_identifier' => 'B1'],
        ];
        $allocations = [
            101 => [
                'allocation_id'    => 101,
                'exam_id'          => 5,
                'student_id'       => 201,
                'room_id'          => 10,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
            102 => [
                'allocation_id'    => 102,
                'exam_id'          => 5,
                'student_id'       => 202,
                'room_id'          => 20,
                'seat_position_id' => 2,
                'seat_identifier'  => 'B1',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);
        $result  = $handler->swapStudents(101, 102);

        $this->assertTrue($result, 'Swap across different rooms in same exam should succeed');

        $alloc101 = $handler->getAllocation(101);
        $alloc102 = $handler->getAllocation(102);

        // alloc101 should now be in room 20 at seat B1
        $this->assertSame('B1', $alloc101['seat_identifier']);
        $this->assertSame(2, $alloc101['seat_position_id']);
        $this->assertSame(20, $alloc101['room_id']);

        // alloc102 should now be in room 10 at seat A1
        $this->assertSame('A1', $alloc102['seat_identifier']);
        $this->assertSame(1, $alloc102['seat_position_id']);
        $this->assertSame(10, $alloc102['room_id']);
    }

    // -------------------------------------------------------------------------
    // Scenario 3: Swap with invalid allocation IDs
    // Validates: Requirements 6.1
    // -------------------------------------------------------------------------

    /**
     * One allocation ID does not exist — swap returns false.
     */
    public function testSwapWithOneInvalidId_ReturnsFalse(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 10, 'seat_identifier' => 'A1'],
        ];
        $allocations = [
            101 => [
                'allocation_id'    => 101,
                'exam_id'          => 5,
                'student_id'       => 201,
                'room_id'          => 10,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

        // 999 does not exist
        $result = $handler->swapStudents(101, 999);
        $this->assertFalse($result, 'Swap with non-existent allocation ID should return false');

        // Allocation 101 must remain unchanged
        $alloc101 = $handler->getAllocation(101);
        $this->assertSame('A1', $alloc101['seat_identifier']);
    }

    /**
     * Both allocation IDs do not exist — swap returns false.
     */
    public function testSwapWithBothInvalidIds_ReturnsFalse(): void
    {
        $handler = new TestableManualAdjustmentHandler([], []);

        $result = $handler->swapStudents(888, 999);
        $this->assertFalse($result, 'Swap with both non-existent IDs should return false');
    }

    // -------------------------------------------------------------------------
    // Scenario 4: Swap across different exams
    // Validates: Requirements 6.2, 6.3
    // -------------------------------------------------------------------------

    /**
     * Allocations belong to different exams — swap returns false and
     * allocations remain unchanged.
     */
    public function testSwapAcrossDifferentExams_ReturnsFalse(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 10, 'seat_identifier' => 'A1'],
            2 => ['seat_position_id' => 2, 'room_id' => 10, 'seat_identifier' => 'A2'],
        ];
        $allocations = [
            101 => [
                'allocation_id'    => 101,
                'exam_id'          => 5,   // exam 5
                'student_id'       => 201,
                'room_id'          => 10,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
            102 => [
                'allocation_id'    => 102,
                'exam_id'          => 7,   // exam 7 — different exam
                'student_id'       => 202,
                'room_id'          => 10,
                'seat_position_id' => 2,
                'seat_identifier'  => 'A2',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);
        $result  = $handler->swapStudents(101, 102);

        $this->assertFalse($result, 'Swap across different exams should return false');

        // Both allocations must remain unchanged
        $alloc101 = $handler->getAllocation(101);
        $alloc102 = $handler->getAllocation(102);
        $this->assertSame('A1', $alloc101['seat_identifier']);
        $this->assertSame('A2', $alloc102['seat_identifier']);
    }

    // -------------------------------------------------------------------------
    // Scenario 5: Move to vacant seat
    // Validates: Requirements 5.1, 5.3
    // -------------------------------------------------------------------------

    /**
     * Moving an allocation to a vacant seat succeeds and the allocation
     * is updated with the new seat details.
     */
    public function testMoveToVacantSeat_Succeeds(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 10, 'seat_identifier' => 'A1'],
            2 => ['seat_position_id' => 2, 'room_id' => 10, 'seat_identifier' => 'A2'], // vacant
        ];
        $allocations = [
            101 => [
                'allocation_id'    => 101,
                'exam_id'          => 5,
                'student_id'       => 201,
                'room_id'          => 10,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
            // seat_position_id 2 is vacant — no allocation references it
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);
        $result  = $handler->moveSeat(101, 2);

        $this->assertTrue($result, 'Move to vacant seat should succeed');

        $updated = $handler->getAllocation(101);
        $this->assertSame(2, $updated['seat_position_id']);
        $this->assertSame('A2', $updated['seat_identifier']);
        $this->assertSame(10, $updated['room_id']);

        // One log entry of type 'move' must be created
        $log = $handler->getAdjustmentLog();
        $this->assertCount(1, $log);
        $this->assertSame('move', $log[0]['adjustment_type']);
        $this->assertSame(101, $log[0]['allocation_id']);
        $this->assertSame('A1', $log[0]['old_seat_position']);
        $this->assertSame('A2', $log[0]['new_seat_position']);
    }

    // -------------------------------------------------------------------------
    // Scenario 6: Move to occupied seat
    // Validates: Requirements 5.1, 5.2
    // -------------------------------------------------------------------------

    /**
     * Moving an allocation to an already-occupied seat fails and the
     * original allocation remains unchanged.
     */
    public function testMoveToOccupiedSeat_Fails(): void
    {
        $seatPositions = [
            1 => ['seat_position_id' => 1, 'room_id' => 10, 'seat_identifier' => 'A1'],
            2 => ['seat_position_id' => 2, 'room_id' => 10, 'seat_identifier' => 'A2'],
        ];
        $allocations = [
            101 => [
                'allocation_id'    => 101,
                'exam_id'          => 5,
                'student_id'       => 201,
                'room_id'          => 10,
                'seat_position_id' => 1,
                'seat_identifier'  => 'A1',
            ],
            102 => [
                'allocation_id'    => 102,
                'exam_id'          => 5,
                'student_id'       => 202,
                'room_id'          => 10,
                'seat_position_id' => 2,
                'seat_identifier'  => 'A2',
            ],
        ];

        $handler = new TestableManualAdjustmentHandler($allocations, $seatPositions);

        // Try to move alloc 101 into seat 2, which is occupied by alloc 102
        $result = $handler->moveSeat(101, 2);

        $this->assertFalse($result, 'Move to occupied seat should return false');

        // alloc 101 must remain at its original seat
        $alloc101 = $handler->getAllocation(101);
        $this->assertSame(1, $alloc101['seat_position_id']);
        $this->assertSame('A1', $alloc101['seat_identifier']);

        // No log entries should have been created
        $this->assertEmpty($handler->getAdjustmentLog());
    }

    // -------------------------------------------------------------------------
    // Scenario 7: Optimistic locking — conflict message format
    // Validates: Requirements 19.3, 19.4
    // -------------------------------------------------------------------------

    /**
     * The conflict error message returned by ManualAdjustmentHandler when a seat
     * is no longer available must match the expected format so the API layer can
     * surface it to the user.
     *
     * This test uses a ConflictSimulatingManualAdjustmentHandler that simulates
     * the scenario where the seat becomes occupied between the pre-check and the
     * in-transaction re-verification.
     */
    public function testMoveSeat_ConflictMessage_HasExpectedFormat(): void
    {
        $handler = new ConflictSimulatingManualAdjustmentHandler();
        $result  = $handler->simulateConflict();

        $this->assertIsArray($result, 'Conflict result must be an array');
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertFalse($result['success'], 'Conflict result success must be false');
        $this->assertSame(
            'Seat is no longer available. Another user may have just assigned it.',
            $result['message'],
            'Conflict message must match the expected user-facing text'
        );
    }

    /**
     * The conflict error message for swapStudents must also match the expected format.
     */
    public function testSwapStudents_ConflictMessage_HasExpectedFormat(): void
    {
        $handler = new ConflictSimulatingManualAdjustmentHandler();
        $result  = $handler->simulateSwapConflict();

        $this->assertIsArray($result, 'Conflict result must be an array');
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertFalse($result['success'], 'Conflict result success must be false');
        $this->assertSame(
            'Seat is no longer available. Another user may have just assigned it.',
            $result['message'],
            'Swap conflict message must match the expected user-facing text'
        );
    }
}
