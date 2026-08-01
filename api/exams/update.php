<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/Validator.php';

$examModel = new Exam();

if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? null;
    $examName = $data['exam_name'] ?? '';
    $date = $data['date'] ?? '';
    $session = $data['session'] ?? '';
    $branch = $data['branch'] ?? null;
    $semester = $data['semester'] ?? null;
    
    if (!$id || empty($examName) || empty($date) || empty($session)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if ($examModel->update(
        $id,
        Validator::sanitizeString($examName),
        $date,
        $session,
        $branch ? Validator::sanitizeString($branch) : null,
        $semester
    )) {
        echo json_encode(['success' => true, 'message' => 'Exam updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update exam']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
