<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Report.php';

$reportModel = new Report();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $facultyReport = $reportModel->getFacultyDutyReport();
    
    echo json_encode(['success' => true, 'data' => $facultyReport]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
