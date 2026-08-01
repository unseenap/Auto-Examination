<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL, ROLE_FACULTY]);

require_once '../../classes/Attendance.php';

$attendanceModel = new Attendance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $attendanceId = $data['attendance_id'] ?? '';
    $status = $data['status'] ?? '';
    
    if (empty($attendanceId) || empty($status)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }
    
    if (!in_array($status, [STATUS_PRESENT, STATUS_ABSENT])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }
    
    if ($attendanceModel->markAttendance($attendanceId, $status)) {
        echo json_encode(['success' => true, 'message' => 'Attendance marked successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to mark attendance']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
