<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';

$examModel = new Exam();

// Get exam ID
$examId = $_GET['id'] ?? null;

if (!$examId || !is_numeric($examId)) {
    $_SESSION['error_message'] = 'Invalid exam ID';
    redirect('index.php');
}

// Get exam details for confirmation
$exam = $examModel->getById($examId);

if (!$exam) {
    $_SESSION['error_message'] = 'Exam not found';
    redirect('index.php');
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes') {
        if ($examModel->delete($examId)) {
            $_SESSION['success_message'] = 'Exam deleted successfully';
            redirect('index.php');
        } else {
            $_SESSION['error_message'] = 'Failed to delete exam. Please try again.';
        }
    } else {
        redirect('view-exam.php?id=' . $examId);
    }
}

$page_title = 'Delete Exam';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Delete Exam</h1>
            <a href="view-exam.php?id=<?php echo $examId; ?>" class="btn btn-secondary">Cancel</a>
        </div>

        <div class="alert alert-danger">
            <h3>⚠ Warning: This action cannot be undone!</h3>
            <p>You are about to delete the following exam:</p>
        </div>

        <div class="details-card">
            <h2>Exam Details</h2>
            <div class="details-grid">
                <div class="detail-item">
                    <label>Exam Name:</label>
                    <span><?php echo htmlspecialchars($exam['exam_name']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Date:</label>
                    <span><?php echo formatDate($exam['date']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Session:</label>
                    <span><?php echo htmlspecialchars($exam['session']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Branch:</label>
                    <span><?php echo htmlspecialchars($exam['branch'] ?? 'All Branches'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Semester:</label>
                    <span><?php echo htmlspecialchars($exam['semester'] ?? 'All Semesters'); ?></span>
                </div>
            </div>
        </div>

        <div class="alert alert-warning">
            <h3>This will also delete:</h3>
            <ul>
                <li>All seating allocations for this exam</li>
                <li>All invigilation allocations for this exam</li>
                <li>All attendance records for this exam</li>
                <li>All replacement requests related to this exam</li>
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
                    <a href="view-exam.php?id=<?php echo $examId; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
