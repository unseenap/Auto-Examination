<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Faculty.php';

$facultyModel = new Faculty();

$department = $_GET['department'] ?? null;
$available = isset($_GET['available']) ? (int)$_GET['available'] : null;

$facultyResult = $facultyModel->getAll($department, $available);
$faculty = [];

while ($row = $facultyResult->fetch_assoc()) {
    $faculty[] = $row;
}

echo json_encode(['success' => true, 'data' => $faculty]);
?>
