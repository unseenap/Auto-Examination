<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/SeatAllocationEngine.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Type and range validation: exam_id must be a positive integer (Req 14.1)
if (!isset($_GET['exam_id']) || !ctype_digit((string)$_GET['exam_id'])) {
    error_log("seating/available-seats: invalid input - 'exam_id' must be a positive integer, got: " . json_encode($_GET['exam_id'] ?? null));
    echo json_encode(['success' => false, 'message' => "Invalid input: 'exam_id' must be a positive integer"]);
    exit;
}

$examId = (int)$_GET['exam_id'];
if ($examId <= 0) {
    error_log("seating/available-seats: invalid input - exam_id must be a positive integer, got: $examId");
    echo json_encode(['success' => false, 'message' => 'Invalid input: exam_id must be a positive integer']);
    exit;
}

// Type and range validation: room_id must be a positive integer (Req 14.1)
if (!isset($_GET['room_id']) || !ctype_digit((string)$_GET['room_id'])) {
    error_log("seating/available-seats: invalid input - 'room_id' must be a positive integer, got: " . json_encode($_GET['room_id'] ?? null));
    echo json_encode(['success' => false, 'message' => "Invalid input: 'room_id' must be a positive integer"]);
    exit;
}

$roomId = (int)$_GET['room_id'];
if ($roomId <= 0) {
    error_log("seating/available-seats: invalid input - room_id must be a positive integer, got: $roomId");
    echo json_encode(['success' => false, 'message' => 'Invalid input: room_id must be a positive integer']);
    exit;
}

$engine = new SeatAllocationEngine();
$seats  = $engine->getAvailableSeats($examId, $roomId);

echo json_encode([
    'success' => true,
    'seats'   => $seats,
]);
