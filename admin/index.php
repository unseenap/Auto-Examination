<?php
require_once '../config/config.php';
require_once '../utils/helpers.php';
session_start();
require_once '../includes/session.php';

checkRole([ROLE_ADMIN]);

require_once '../classes/Student.php';
require_once '../classes/Faculty.php';
require_once '../classes/Room.php';
require_once '../classes/Exam.php';

$studentModel = new Student();
$facultyModel = new Faculty();
$roomModel = new Room();
$examModel = new Exam();

$totalStudents = $studentModel->getCount();
$totalFaculty = $facultyModel->getCount();
$totalRooms = $roomModel->getCount();

// Get upcoming exams
$upcomingExams = $examModel->getUpcoming();

$page_title = 'Admin Dashboard';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Admin Dashboard</h1>
            <p>Welcome to the Exam Management System</p>
        </div>
        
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
                    <h3><?php echo count($upcomingExams); ?></h3>
                    <p>Upcoming Exams</p>
                </div>
            </div>
        </div>
        
        <div class="quick-actions">
            <a href="../modules/students/add-student.php" class="btn btn-primary">Add Student</a>
            <a href="../modules/faculty/add-faculty.php" class="btn btn-primary">Add Faculty</a>
            <a href="../modules/rooms/add-room.php" class="btn btn-primary">Add Room</a>
            <a href="../modules/exams/add-exam.php" class="btn btn-success">Create Exam</a>
        </div>
        
        <div class="table-container">
            <h2>Upcoming Exams</h2>
            <?php if (!empty($upcomingExams)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th>Date</th>
                            <th>Session</th>
                            <th>Branch</th>
                            <th>Semester</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcomingExams as $exam): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($exam['exam_name']); ?></td>
                                <td><?php echo formatDate($exam['date']); ?></td>
                                <td><?php echo htmlspecialchars($exam['session']); ?></td>
                                <td><?php echo htmlspecialchars($exam['branch'] ?? 'All'); ?></td>
                                <td><?php echo htmlspecialchars($exam['semester'] ?? 'All'); ?></td>
                                <td class="table-actions">
                                    <a href="../modules/seating/generate-seating.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-primary">Seating</a>
                                    <a href="../modules/invigilation/allocate-invigilators.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-success">Invigilation</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No upcoming exams scheduled</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
