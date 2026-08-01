<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Student.php';
require_once '../../classes/Validator.php';

$studentModel = new Student();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $rollNo = $data['roll_no'] ?? '';
    $name = $data['name'] ?? '';
    $branch = $data['branch'] ?? '';
    $semester = $data['semester'] ?? '';
    $section = $data['section'] ?? null;
    
    // Validate
    if (empty($rollNo) || empty($name) || empty($branch) || empty($semester)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    // Check duplicate
    $existing = $studentModel->getAll(['roll_no' => $rollNo]);
    if (!empty($existing)) {
        echo json_encode(['success' => false, 'message' => 'Roll number already exists']);
        exit;
    }
    
    $studentData = [
        'roll_no' => Validator::sanitizeString($rollNo),
        'name' => Validator::sanitizeString($name),
        'branch' => Validator::sanitizeString($branch),
        'semester' => $semester,
        'section' => $section ? Validator::sanitizeString($section) : null
    ];
    
    if ($studentModel->create($studentData)) {
        echo json_encode(['success' => true, 'message' => 'Student created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create student']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
