<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Database.php';

$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $allocationId = $data['allocation_id'] ?? '';
    $roomId = $data['room_id'] ?? '';
    
    if (empty($allocationId) || empty($roomId)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if ($db->update('seating_allocation', ['room_id' => $roomId], 'allocation_id = ?', [$allocationId])) {
        echo json_encode(['success' => true, 'message' => 'Allocation updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update allocation']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
