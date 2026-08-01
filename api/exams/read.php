<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';

$examModel = new Exam();

$date = $_GET['date'] ?? null;
$branch = $_GET['branch'] ?? null;
$semester = $_GET['semester'] ?? null;

$examsResult = $examModel->getAll($date, $branch, $semester);
$exams = [];

while ($row = $examsResult->fetch_assoc()) {
    $exams[] = $row;
}

echo json_encode(['success' => true, 'data' => $exams]);
?>
