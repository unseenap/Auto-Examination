<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL, ROLE_FACULTY]);

require_once '../../classes/Replacement.php';

$replacementModel = new Replacement();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $status = $_GET['status'] ?? '';
    $facultyId = $_GET['faculty_id'] ?? '';
    
    $filters = [];
    
    if ($status) {
        $filters['status'] = $status;
    }
    
    if ($facultyId) {
        $filters['faculty_id'] = $facultyId;
    } elseif ($_SESSION['role'] === ROLE_FACULTY) {
        // Faculty can only see their own requests
        $filters['faculty_id'] = $_SESSION['user_id'];
    }
    
    $requests = $replacementModel->getAll($filters);
    
    echo json_encode(['success' => true, 'data' => $requests]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
