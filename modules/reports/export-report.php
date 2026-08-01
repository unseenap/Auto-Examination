<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Report.php';
require_once '../../classes/Exam.php';

// Check authentication
checkAuth();

// Only admin and exam cell can export reports
if (!in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    redirect('../../index.php');
}

$reportModel = new Report();
$examModel = new Exam();

// Get report type
$reportType = isset($_GET['type']) ? $_GET['type'] : '';
$examId = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $reportType . '_report_' . date('Y-m-d') . '.csv"');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for Excel UTF-8 support
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

switch ($reportType) {
    case 'duty-chart':
        if (!$examId) {
            die('Exam ID required');
        }
        
        $dutyChart = $reportModel->getDutyChart($examId);
        
        // Headers
        fputcsv($output, ['Duty Chart Report']);
        fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        fputcsv($output, ['Room No', 'Building', 'Faculty Name', 'Department', 'Exam Name', 'Date', 'Session']);
        
        // Data
        foreach ($dutyChart as $duty) {
            fputcsv($output, [
                $duty['room_no'],
                $duty['building'],
                $duty['faculty_name'],
                $duty['department'],
                $duty['exam_name'],
                $duty['date'],
                $duty['session']
            ]);
        }
        break;
        
    case 'faculty-duty':
        $facultyReport = $reportModel->getFacultyDutyReport();
        
        // Headers
        fputcsv($output, ['Faculty Duty Report']);
        fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        fputcsv($output, ['Faculty ID', 'Name', 'Department', 'Designation', 'Total Duties', 'Current Duties']);
        
        // Data
        foreach ($facultyReport as $faculty) {
            fputcsv($output, [
                $faculty['faculty_id'],
                $faculty['name'],
                $faculty['department'],
                $faculty['designation'],
                $faculty['total_duties'],
                $faculty['current_duties']
            ]);
        }
        break;
        
    case 'attendance':
        if (!$examId) {
            die('Exam ID required');
        }
        
        $db = new Database();
        
        // Get attendance data
        $sql = "SELECT 
                    s.roll_no, s.name, s.branch, s.semester,
                    r.room_no, a.status
                FROM attendance a
                JOIN students s ON a.student_id = s.student_id
                JOIN rooms r ON a.room_id = r.room_id
                WHERE a.exam_id = ?
                ORDER BY r.room_no ASC, s.roll_no ASC";
        
        $attendanceData = $db->fetchAll($sql, [$examId]);
        
        // Headers
        fputcsv($output, ['Attendance Report']);
        fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        fputcsv($output, ['Roll No', 'Name', 'Branch', 'Semester', 'Room No', 'Status']);
        
        // Data
        foreach ($attendanceData as $record) {
            fputcsv($output, [
                $record['roll_no'],
                $record['name'],
                $record['branch'],
                $record['semester'],
                $record['room_no'],
                $record['status']
            ]);
        }
        break;
        
    case 'room-utilization':
        $roomUtilization = $reportModel->getRoomUtilization($examId);
        
        // Headers
        fputcsv($output, ['Room Utilization Report']);
        fputcsv($output, ['Generated on: ' . date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        fputcsv($output, ['Room No', 'Building', 'Capacity', 'Allocated Seats', 'Available Seats', 'Utilization %']);
        
        // Data
        foreach ($roomUtilization as $room) {
            fputcsv($output, [
                $room['room_no'],
                $room['building'],
                $room['capacity'],
                $room['allocated_seats'],
                $room['capacity'] - $room['allocated_seats'],
                round($room['utilization_percent'], 2) . '%'
            ]);
        }
        break;
        
    default:
        die('Invalid report type');
}

fclose($output);
exit;
?>
