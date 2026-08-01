<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Student.php';

$studentModel = new Student();

// Get student ID
$studentId = $_GET['id'] ?? null;

if (!$studentId || !is_numeric($studentId)) {
    $_SESSION['error_message'] = 'Invalid student ID';
    redirect('index.php');
}

// Get student details
$student = $studentModel->getById($studentId);

if (!$student) {
    $_SESSION['error_message'] = 'Student not found';
    redirect('index.php');
}

$page_title = 'View Student';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Student Details</h1>
            <div>
                <a href="edit-student.php?id=<?php echo $studentId; ?>" class="btn btn-warning">Edit</a>
                <a href="index.php" class="btn btn-secondary">Back to List</a>
            </div>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['success_message']); 
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Student Information -->
        <div class="details-card">
            <h2>Personal Information</h2>
            <div class="details-grid">
                <div class="detail-item">
                    <label>Roll Number:</label>
                    <span><?php echo htmlspecialchars($student['roll_no']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Name:</label>
                    <span><?php echo htmlspecialchars($student['name']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Branch:</label>
                    <span><?php echo htmlspecialchars($BRANCHES[$student['branch']] ?? $student['branch']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Semester:</label>
                    <span><?php echo htmlspecialchars($student['semester']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Section:</label>
                    <span><?php echo htmlspecialchars($student['section'] ?? 'Not assigned'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Registered:</label>
                    <span><?php echo formatDateTime($student['created_at']); ?></span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <a href="edit-student.php?id=<?php echo $studentId; ?>" class="btn btn-warning">Edit Details</a>
            <a href="delete-student.php?id=<?php echo $studentId; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this student?');">Delete Student</a>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
