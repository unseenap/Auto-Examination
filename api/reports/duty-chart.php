<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Report.php';

$reportModel = new Report();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $examId = $_GET['exam_id'] ?? '';
    
    if (empty($examId)) {
        echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
        exit;
    }
    
    $dutyChart = $reportModel->getDutyChart($examId);
    
    echo json_encode(['success' => true, 'data' => $dutyChart]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
