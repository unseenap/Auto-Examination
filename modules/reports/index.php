<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Report.php';
require_once '../../classes/Exam.php';
require_once '../../classes/Student.php';
require_once '../../classes/Faculty.php';
require_once '../../classes/Room.php';

$reportModel = new Report();
$examModel = new Exam();
$studentModel = new Student();
$facultyModel = new Faculty();
$roomModel = new Room();

// Get statistics
$totalStudents = $studentModel->getCount();
$totalFaculty = $facultyModel->getCount();
$totalRooms = $roomModel->getCount();

// Get all exams for report generation
$exams = $examModel->getAll();
$upcomingExams = count(array_filter($exams, function($exam) {
    return strtotime($exam['date']) >= strtotime('today');
}));

$page_title = 'Reports Dashboard';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Reports Dashboard</h1>
        </div>

        <!-- Statistics -->
        <div class="dashboard-cards">
            <div class="dashboard-card">
                <div class="dashboard-card-icon blue">
                    <span>👨‍🎓</span>
                </div>
                <div class="dashboard-card-content">
                    <h3><?php echo $totalStudents; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="dashboard-card-icon green">
                    <span>👨‍🏫</span>
                </div>
                <div class="dashboard-card-content">
                    <h3><?php echo $totalFaculty; ?></h3>
                    <p>Total Faculty</p>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="dashboard-card-icon orange">
                    <span>🏫</span>
                </div>
                <div class="dashboard-card-content">
                    <h3><?php echo $totalRooms; ?></h3>
                    <p>Total Rooms</p>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="dashboard-card-icon red">
                    <span>📝</span>
                </div>
                <div class="dashboard-card-content">
                    <h3><?php echo $upcomingExams; ?></h3>
                    <p>Upcoming Exams</p>
                </div>
            </div>
        </div>

        <!-- Report Categories -->
        <div class="report-categories">
            <h2>Available Reports</h2>
            
            <div class="report-grid">
                <div class="report-card">
                    <h3>📊 Duty Chart Report</h3>
                    <p>Room-wise invigilation duty allocation for exams</p>
                    <a href="duty-chart.php" class="btn btn-primary">Generate Report</a>
                </div>

                <div class="report-card">
                    <h3>👨‍🏫 Faculty Duty Report</h3>
                    <p>Faculty-wise duty allocation and workload analysis</p>
                    <a href="faculty-duty-report.php" class="btn btn-primary">Generate Report</a>
                </div>

                <div class="report-card">
                    <h3>✅ Attendance Summary</h3>
                    <p>Exam-wise attendance statistics and reports</p>
                    <a href="attendance-summary.php" class="btn btn-primary">Generate Report</a>
                </div>

                <div class="report-card">
                    <h3>🏫 Room Utilization</h3>
                    <p>Room usage statistics and capacity analysis</p>
                    <a href="room-utilization.php" class="btn btn-primary">Generate Report</a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.report-card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.report-card h3 {
    margin-bottom: 10px;
    color: #333;
}

.report-card p {
    color: #666;
    margin-bottom: 15px;
}
</style>

<?php require_once '../../includes/footer.php'; ?>
