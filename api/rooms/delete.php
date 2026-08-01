<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN]);

require_once '../../classes/Room.php';

$roomModel = new Room();

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $roomId = $data['room_id'] ?? '';
    
    if (empty($roomId)) {
        echo json_encode(['success' => false, 'message' => 'Room ID is required']);
        exit;
    }
    
    if ($roomModel->delete($roomId)) {
        echo json_encode(['success' => true, 'message' => 'Room deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete room']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
