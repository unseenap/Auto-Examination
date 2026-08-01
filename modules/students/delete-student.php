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

// Get student details for confirmation
$student = $studentModel->getById($studentId);

if (!$student) {
    $_SESSION['error_message'] = 'Student not found';
    redirect('index.php');
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes') {
        if ($studentModel->delete($studentId)) {
            $_SESSION['success_message'] = 'Student deleted successfully';
            redirect('index.php');
        } else {
            $_SESSION['error_message'] = 'Failed to delete student. Please try again.';
        }
    } else {
        redirect('view-student.php?id=' . $studentId);
    }
}

$page_title = 'Delete Student';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Delete Student</h1>
            <a href="view-student.php?id=<?php echo $studentId; ?>" class="btn btn-secondary">Cancel</a>
        </div>

        <div class="alert alert-danger">
            <h3>⚠ Warning: This action cannot be undone!</h3>
            <p>You are about to delete the following student:</p>
        </div>

        <div class="details-card">
            <h2>Student Details</h2>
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
            </div>
        </div>

        <div class="alert alert-warning">
            <h3>This will also delete:</h3>
            <ul>
                <li>All seating allocations for this student</li>
                <li>All attendance records for this student</li>
            </ul>
        </div>

        <div class="form-container">
            <form method="POST" action="" class="form">
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="confirm_delete" value="yes" required>
                        I understand that this action cannot be undone and all related data will be permanently deleted.
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-danger">Confirm Delete</button>
                    <a href="view-student.php?id=<?php echo $studentId; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
