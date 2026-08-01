<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL, ROLE_FACULTY]);

require_once '../../classes/Attendance.php';

$attendanceModel = new Attendance();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $examId = $_GET['exam_id'] ?? '';
    $roomId = $_GET['room_id'] ?? '';
    
    if (empty($examId)) {
        echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
        exit;
    }
    
    $filters = ['exam_id' => $examId];
    if ($roomId) {
        $filters['room_id'] = $roomId;
    }
    
    $attendance = $attendanceModel->getAttendance($filters);
    
    echo json_encode(['success' => true, 'data' => $attendance]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
