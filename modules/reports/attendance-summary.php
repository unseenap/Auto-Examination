<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Exam.php';
require_once '../../classes/Attendance.php';

// Check authentication
checkAuth();

// Only admin and exam cell can view reports
if (!in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    redirect('../../index.php');
}

$examModel = new Exam();
$attendanceModel = new Attendance();

// Get exam filter
$examId = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;

// Get all exams for filter
$exams = $examModel->getAll();

// Get attendance summary if exam selected
$attendanceSummary = [];
if ($examId) {
    $sql = "SELECT 
                e.exam_name, e.date, e.session,
                COUNT(DISTINCT sa.student_id) as total_students,
                SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as absent_count,
                (SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) / COUNT(DISTINCT sa.student_id) * 100) as attendance_percentage
            FROM exams e
            LEFT JOIN seating_allocation sa ON e.exam_id = sa.exam_id
            LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
            WHERE e.exam_id = ?
            GROUP BY e.exam_id";
    
    $db = new Database();
    $result = $db->fetchOne($sql, [STATUS_PRESENT, STATUS_ABSENT, STATUS_PRESENT, $examId]);
    
    if ($result) {
        $attendanceSummary = $result;
        
        // Get room-wise breakdown
        $sql = "SELECT 
                    r.room_no, r.building,
                    COUNT(DISTINCT sa.student_id) as total_students,
                    SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END) as absent_count
                FROM rooms r
                JOIN seating_allocation sa ON r.room_id = sa.room_id
                LEFT JOIN attendance a ON sa.allocation_id = a.allocation_id
                WHERE sa.exam_id = ?
                GROUP BY r.room_id
                ORDER BY r.room_no ASC";
        
        $roomWiseData = $db->fetchAll($sql, [STATUS_PRESENT, STATUS_ABSENT, $examId]);
    }
}

$pageTitle = 'Attendance Summary';
include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Attendance Summary Report</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Reports</a> / 
                <span>Attendance Summary</span>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Attendance Summary</h3>
                <div class="card-actions">
                    <?php if ($examId): ?>
                        <button onclick="window.print()" class="btn btn-primary">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                        <a href="export-report.php?type=attendance&exam_id=<?php echo $examId; ?>" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Export to Excel
                        </a>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Filter -->
                <div class="filter-section">
                    <form method="GET" action="" class="filter-form">
                        <div class="form-group">
                            <label for="exam_id">Select Exam:</label>
                            <select name="exam_id" id="exam_id" class="form-control" onchange="this.form.submit()">
                                <option value="">-- Select Exam --</option>
                                <?php foreach ($exams as $exam): ?>
                                    <option value="<?php echo $exam['exam_id']; ?>" 
                                            <?php echo $examId == $exam['exam_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($exam['exam_name']); ?> - 
                                        <?php echo formatDate($exam['date']); ?> 
                                        (<?php echo $exam['session']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>

                <?php if (!$examId): ?>
                    <div class="alert alert-info">
                        Please select an exam to view attendance summary.
                    </div>
                <?php elseif (empty($attendanceSummary) || $attendanceSummary['total_students'] == 0): ?>
                    <div class="alert alert-warning">
                        No attendance data available for the selected exam.
                    </div>
                <?php else: ?>
                    <!-- Overall Summary -->
                    <div class="summary-cards">
                        <div class="summary-card">
                            <h4>Total Students</h4>
                            <p class="summary-value"><?php echo $attendanceSummary['total_students']; ?></p>
                        </div>
                        <div class="summary-card success">
                            <h4>Present</h4>
                            <p class="summary-value"><?php echo $attendanceSummary['present_count']; ?></p>
                        </div>
                        <div class="summary-card danger">
                            <h4>Absent</h4>
                            <p class="summary-value"><?php echo $attendanceSummary['absent_count']; ?></p>
                        </div>
                        <div class="summary-card info">
                            <h4>Attendance %</h4>
                            <p class="summary-value"><?php echo round($attendanceSummary['attendance_percentage'], 2); ?>%</p>
                        </div>
                    </div>

                    <!-- Room-wise Breakdown -->
                    <?php if (!empty($roomWiseData)): ?>
                        <h4 style="margin-top: 30px;">Room-wise Breakdown</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Room No</th>
                                        <th>Building</th>
                                        <th>Total Students</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Attendance %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($roomWiseData as $room): ?>
                                        <tr>
                                            <td><?php echo $room['room_no']; ?></td>
                                            <td><?php echo htmlspecialchars($room['building']); ?></td>
                                            <td><?php echo $room['total_students']; ?></td>
                                            <td class="text-success"><?php echo $room['present_count']; ?></td>
                                            <td class="text-danger"><?php echo $room['absent_count']; ?></td>
                                            <td>
                                                <?php 
                                                $percentage = $room['total_students'] > 0 
                                                    ? round(($room['present_count'] / $room['total_students']) * 100, 2) 
                                                    : 0;
                                                echo $percentage . '%';
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
