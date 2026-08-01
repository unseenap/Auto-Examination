<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Room.php';

$roomModel = new Room();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $roomId = $_GET['id'] ?? null;
    $building = $_GET['building'] ?? null;
    
    if ($roomId) {
        $room = $roomModel->getById($roomId);
        if ($room) {
            echo json_encode(['success' => true, 'data' => $room]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Room not found']);
        }
    } else {
        $filters = [];
        if ($building) {
            $filters['building'] = $building;
        }
        
        $rooms = $roomModel->getAll($filters);
        echo json_encode(['success' => true, 'data' => $rooms]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
