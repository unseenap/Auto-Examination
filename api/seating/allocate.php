<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/SeatAllocationEngine.php';
require_once '../../classes/Exam.php';

$examModel = new Exam();
$engine    = new SeatAllocationEngine();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method', 'allocated' => 0]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Type validation: exam_id must be an actual integer (Req 14.1)
if (!isset($data['exam_id']) || !is_int($data['exam_id'])) {
    error_log("seating/allocate: invalid input - 'exam_id' must be an integer, got: " . json_encode($data['exam_id'] ?? null));
    echo json_encode(['success' => false, 'message' => "Invalid input: 'exam_id' must be an integer", 'allocated' => 0]);
    exit;
}

$examId = $data['exam_id'];

// Range validation: positive integer (Req 14.1)
if ($examId <= 0) {
    error_log("seating/allocate: invalid input - exam_id must be a positive integer, got: $examId");
    echo json_encode(['success' => false, 'message' => 'Invalid input: exam_id must be a positive integer', 'allocated' => 0]);
    exit;
}

$branch   = isset($data['branch'])   ? trim($data['branch'])   : '';
$semester = isset($data['semester']) ? trim($data['semester']) : '';

// HTML-escape optional string fields for safe output (Req 14.3)
$branchEscaped   = htmlspecialchars($branch,   ENT_QUOTES, 'UTF-8');
$semesterEscaped = htmlspecialchars($semester, ENT_QUOTES, 'UTF-8');

$exam = $examModel->getById($examId);
if (!$exam) {
    error_log("seating/allocate: invalid input - exam_id $examId not found in database");
    echo json_encode(['success' => false, 'message' => 'Exam not found', 'allocated' => 0]);
    exit;
}

// Build optional student filters
$studentFilters = [];
if ($branch !== '') {
    $studentFilters['branch'] = $branchEscaped;
}
if ($semester !== '') {
    $studentFilters['semester'] = $semesterEscaped;
}

$result = $engine->allocateSeats($examId, $studentFilters);

echo json_encode([
    'success'   => $result['success'],
    'message'   => htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8'),
    'allocated' => $result['allocated'],
]);
?>
