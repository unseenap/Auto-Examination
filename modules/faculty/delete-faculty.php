<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Faculty.php';

$facultyModel = new Faculty();

// Get faculty ID
$facultyId = $_GET['id'] ?? null;

if (!$facultyId || !is_numeric($facultyId)) {
    $_SESSION['error_message'] = 'Invalid faculty ID';
    redirect('index.php');
}

// Get faculty details for confirmation
$faculty = $facultyModel->getById($facultyId);

if (!$faculty) {
    $_SESSION['error_message'] = 'Faculty member not found';
    redirect('index.php');
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'yes') {
        if ($facultyModel->delete($facultyId)) {
            $_SESSION['success_message'] = 'Faculty member deleted successfully';
            redirect('index.php');
        } else {
            $_SESSION['error_message'] = 'Failed to delete faculty member. Please try again.';
        }
    } else {
        redirect('view-faculty.php?id=' . $facultyId);
    }
}

$page_title = 'Delete Faculty';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Delete Faculty</h1>
            <a href="view-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-secondary">Cancel</a>
        </div>

        <div class="alert alert-danger">
            <h3>⚠ Warning: This action cannot be undone!</h3>
            <p>You are about to delete the following faculty member:</p>
        </div>

        <div class="details-card">
            <h2>Faculty Details</h2>
            <div class="details-grid">
                <div class="detail-item">
                    <label>Name:</label>
                    <span><?php echo htmlspecialchars($faculty['name']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Department:</label>
                    <span><?php echo htmlspecialchars($faculty['department']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Designation:</label>
                    <span><?php echo htmlspecialchars($faculty['designation']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Email:</label>
                    <span><?php echo htmlspecialchars($faculty['email'] ?? 'Not provided'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Phone:</label>
                    <span><?php echo htmlspecialchars($faculty['phone'] ?? 'Not provided'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Total Duties:</label>
                    <span><?php echo $faculty['total_duties']; ?></span>
                </div>
            </div>
        </div>

        <div class="alert alert-warning">
            <h3>This will also delete:</h3>
            <ul>
                <li>All invigilation duty assignments for this faculty</li>
                <li>All replacement requests made by this faculty</li>
                <li>Historical duty records</li>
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
                    <a href="view-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
