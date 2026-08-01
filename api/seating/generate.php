<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/SeatingAllocator.php';
require_once '../../classes/Exam.php';

$seatingAllocator = new SeatingAllocator();
$examModel = new Exam();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $examId = $data['exam_id'] ?? '';
    
    if (empty($examId)) {
        echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
        exit;
    }
    
    // Get exam details for filters
    $exam = $examModel->getById($examId);
    if (!$exam) {
        echo json_encode(['success' => false, 'message' => 'Exam not found']);
        exit;
    }
    
    $studentFilters = [
        'branch' => $exam['branch'],
        'semester' => $exam['semester']
    ];
    
    $result = $seatingAllocator->allocateSeating($examId, $studentFilters);
    
    echo json_encode($result);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
