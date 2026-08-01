<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/SeatingAllocator.php';

$seatingAllocator = new SeatingAllocator();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $examId = $_GET['exam_id'] ?? '';
    $roomWise = $_GET['room_wise'] ?? false;
    
    if (empty($examId)) {
        echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
        exit;
    }
    
    if ($roomWise) {
        $allocation = $seatingAllocator->getRoomWiseAllocation($examId);
    } else {
        $allocation = $seatingAllocator->getAllocation($examId);
    }
    
    echo json_encode(['success' => true, 'data' => $allocation]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
