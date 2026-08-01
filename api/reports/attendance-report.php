<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../includes/session.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Database.php';

$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $examId = $_GET['exam_id'] ?? '';
    
    if (empty($examId)) {
        echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
        exit;
    }
    
    // Get attendance summary
    $sql = "SELECT 
                e.exam_name, e.date, e.session,
                COUNT(DISTINCT a.student_id) as total_students,
                SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as absent_count,
                (SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) / COUNT(DISTINCT a.student_id) * 100) as attendance_percentage
            FROM exams e
            LEFT JOIN attendance a ON e.exam_id = a.exam_id
            WHERE e.exam_id = ?
            GROUP BY e.exam_id";
    
    $summary = $db->fetchOne($sql, [STATUS_PRESENT, STATUS_ABSENT, STATUS_PRESENT, $examId]);
    
    // Get room-wise breakdown
    $sql = "SELECT 
                r.room_no, r.building,
                COUNT(DISTINCT a.student_id) as total_students,
                SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as absent_count
            FROM rooms r
            LEFT JOIN attendance a ON r.room_id = a.room_id AND a.exam_id = ?
            WHERE a.attendance_id IS NOT NULL
            GROUP BY r.room_id
            ORDER BY r.room_no ASC";
    
    $roomWise = $db->fetchAll($sql, [STATUS_PRESENT, STATUS_ABSENT, $examId]);
    
    echo json_encode([
        'success' => true, 
        'data' => [
            'summary' => $summary,
            'room_wise' => $roomWise
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
