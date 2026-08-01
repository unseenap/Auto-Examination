<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL, ROLE_FACULTY]);

require_once '../../classes/InvigilationAllocator.php';

$invigilationAllocator = new InvigilationAllocator();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $examId = $_GET['exam_id'] ?? '';
    $facultyId = $_GET['faculty_id'] ?? '';
    
    if (empty($examId)) {
        echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
        exit;
    }
    
    if ($facultyId) {
        // Get allocation for specific faculty
        $allocation = $invigilationAllocator->getFacultyDuties($facultyId, $examId);
    } else {
        // Get all allocations for exam
        $allocation = $invigilationAllocator->getAllocation($examId);
    }
    
    echo json_encode(['success' => true, 'data' => $allocation]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
