<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Student.php';

$studentModel = new Student();

$filters = [];
if (isset($_GET['branch'])) $filters['branch'] = $_GET['branch'];
if (isset($_GET['semester'])) $filters['semester'] = $_GET['semester'];
if (isset($_GET['section'])) $filters['section'] = $_GET['section'];

$students = $studentModel->getAll($filters);

echo json_encode(['success' => true, 'data' => $students]);
?>
