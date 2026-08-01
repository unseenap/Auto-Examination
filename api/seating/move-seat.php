<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/ManualAdjustmentHandler.php';
require_once '../../classes/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Type validation: allocation_id must be an actual integer (Req 14.1)
if (!isset($data['allocation_id']) || !is_int($data['allocation_id'])) {
    error_log("seating/move-seat: invalid input - 'allocation_id' must be an integer, got: " . json_encode($data['allocation_id'] ?? null));
    echo json_encode(['success' => false, 'message' => "Invalid input: 'allocation_id' must be an integer"]);
    exit;
}

$allocationId = $data['allocation_id'];

// Range validation: positive integer (Req 14.1)
if ($allocationId <= 0) {
    error_log("seating/move-seat: invalid input - allocation_id must be a positive integer, got: $allocationId");
    echo json_encode(['success' => false, 'message' => 'Invalid input: allocation_id must be a positive integer']);
    exit;
}

$newSeatPosition = isset($data['new_seat_position']) ? trim($data['new_seat_position']) : '';

// Type validation: new_room_id must be an integer if provided (Req 14.1)
$newRoomId = 0;
if (isset($data['new_room_id'])) {
    if (!is_int($data['new_room_id'])) {
        error_log("seating/move-seat: invalid input - 'new_room_id' must be an integer, got: " . json_encode($data['new_room_id']));
        echo json_encode(['success' => false, 'message' => "Invalid input: 'new_room_id' must be an integer"]);
        exit;
    }
    $newRoomId = $data['new_room_id'];
    if ($newRoomId < 0) {
        error_log("seating/move-seat: invalid input - new_room_id must be a non-negative integer, got: $newRoomId");
        echo json_encode(['success' => false, 'message' => 'Invalid input: new_room_id must be a non-negative integer']);
        exit;
    }
}

if (!$allocationId || $newSeatPosition === '') {
    error_log("seating/move-seat: invalid input - missing required fields");
    echo json_encode(['success' => false, 'message' => 'Missing required fields: allocation_id, new_seat_position']);
    exit;
}

$handler = new ManualAdjustmentHandler();
$result = $handler->moveSeat($allocationId, $newSeatPosition, $newRoomId);

if ($result['success']) {
    echo json_encode(['success' => true, 'message' => 'Student moved to seat ' . htmlspecialchars($newSeatPosition) . ' successfully']);
} else {
    // Req 16.3: If target seat is occupied, include occupying student's info
    if ($result['message'] === 'Target seat is already occupied.') {
        $db = new Database();
        // Determine the room to search (same logic as ManualAdjustmentHandler)
        $targetRoomId = ($newRoomId !== 0) ? $newRoomId : null;
        if ($targetRoomId === null) {
            $alloc = $db->fetchOne(
                "SELECT room_id, exam_id FROM seating_allocation WHERE allocation_id = ?",
                [$allocationId]
            );
            $targetRoomId = $alloc ? intval($alloc['room_id']) : 0;
            $examId = $alloc ? intval($alloc['exam_id']) : 0;
        } else {
            $alloc = $db->fetchOne(
                "SELECT exam_id FROM seating_allocation WHERE allocation_id = ?",
                [$allocationId]
            );
            $examId = $alloc ? intval($alloc['exam_id']) : 0;
        }

        $occupant = null;
        if ($targetRoomId && $examId) {
            $occupant = $db->fetchOne(
                "SELECT s.roll_no, s.name
                 FROM seating_allocation sa
                 JOIN seat_positions sp ON sa.seat_position_id = sp.seat_position_id
                 JOIN students s ON sa.student_id = s.student_id
                 WHERE sa.exam_id = ? AND sa.room_id = ? AND sp.seat_identifier = ?",
                [$examId, $targetRoomId, $newSeatPosition]
            );
        }

        if ($occupant) {
            $msg = 'Target seat ' . htmlspecialchars($newSeatPosition) . ' is already occupied by '
                 . htmlspecialchars($occupant['name']) . ' (' . htmlspecialchars($occupant['roll_no']) . ').';
        } else {
            $msg = $result['message'];
        }
        echo json_encode(['success' => false, 'message' => $msg]);
    } else {
        echo json_encode(['success' => false, 'message' => $result['message']]);
    }
}
?>
