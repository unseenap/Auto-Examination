<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Room.php';
require_once '../../classes/Validator.php';

$roomModel = new Room();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $roomNo = $data['room_no'] ?? '';
    $building = $data['building'] ?? '';
    $capacity = $data['capacity'] ?? '';
    
    // Validate
    if (empty($roomNo) || empty($building) || empty($capacity)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if (!is_numeric($capacity) || $capacity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid capacity']);
        exit;
    }
    
    $roomData = [
        'room_no' => Validator::sanitizeString($roomNo),
        'building' => Validator::sanitizeString($building),
        'capacity' => intval($capacity)
    ];
    
    if ($roomModel->create($roomData)) {
        echo json_encode(['success' => true, 'message' => 'Room created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create room']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
