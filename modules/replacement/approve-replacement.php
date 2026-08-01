<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Replacement.php';
require_once '../../classes/Faculty.php';
require_once '../../classes/Validator.php';

// Check authentication
checkAuth();

// Only admin and exam cell can approve replacements
if (!in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    redirect('../../index.php');
}

$replacementModel = new Replacement();
$facultyModel = new Faculty();
$validator = new Validator();

// Get replacement ID
$replacementId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$replacementId) {
    $_SESSION['error'] = 'Invalid replacement request';
    redirect('view-requests.php');
}

// Get replacement details
$replacement = $replacementModel->getById($replacementId);

if (!$replacement || $replacement['status'] !== REPLACEMENT_PENDING) {
    $_SESSION['error'] = 'Replacement request not found or already processed';
    redirect('view-requests.php');
}

// Get available faculty for the exam date
$sql = "SELECT f.* FROM faculty f
        WHERE f.faculty_id != ? 
        AND f.faculty_id NOT IN (
            SELECT ia.faculty_id FROM invigilation_allocation ia
            WHERE ia.exam_id = ?
        )
        ORDER BY f.total_duties ASC, f.name ASC";

$db = new Database();
$availableFaculty = $db->fetchAll($sql, [$replacement['original_faculty_id'], $replacement['exam_id']]);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'approve') {
        $replacementFacultyId = $validator->sanitize($_POST['replacement_faculty_id']);
        
        if (empty($replacementFacultyId)) {
            $_SESSION['error'] = 'Please select a replacement faculty';
        } else {
            $result = $replacementModel->approveRequest($replacementId, $replacementFacultyId);
            
            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
                redirect('view-requests.php');
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
    } elseif ($action === 'reject') {
        $reason = $validator->sanitize($_POST['rejection_reason']);
        
        if ($replacementModel->rejectRequest($replacementId, $reason)) {
            $_SESSION['success'] = 'Replacement request rejected';
            redirect('view-requests.php');
        } else {
            $_SESSION['error'] = 'Failed to reject replacement request';
        }
    }
}

$pageTitle = 'Approve Replacement';
include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Approve Replacement Request</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Replacement</a> / 
                <span>Approve</span>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error']; 
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Replacement Request Details</h3>
            </div>
            <div class="card-body">
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Request ID:</label>
                        <span>#<?php echo $replacement['replacement_id']; ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <label>Requested By:</label>
                        <span><?php echo htmlspecialchars($replacement['original_faculty_name']); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <label>Requested At:</label>
                        <span><?php echo formatDateTime($replacement['requested_at']); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <label>Reason:</label>
                        <span><?php echo nl2br(htmlspecialchars($replacement['reason'])); ?></span>
                    </div>
                </div>

                <hr>

                <h4>Approve Request</h4>
                <form method="POST" action="" id="approveForm">
                    <input type="hidden" name="action" value="approve">
                    
                    <div class="form-group">
                        <label for="replacement_faculty_id">Select Replacement Faculty <span class="required">*</span></label>
                        <select name="replacement_faculty_id" id="replacement_faculty_id" class="form-control" required>
                            <option value="">-- Select Faculty --</option>
                            <?php foreach ($availableFaculty as $faculty): ?>
                                <option value="<?php echo $faculty['faculty_id']; ?>">
                                    <?php echo htmlspecialchars($faculty['name']); ?> 
                                    (<?php echo $faculty['department']; ?>) - 
                                    Total Duties: <?php echo $faculty['total_duties']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($availableFaculty)): ?>
                            <small class="text-danger">No available faculty found for this exam</small>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-success" <?php echo empty($availableFaculty) ? 'disabled' : ''; ?>>
                            <i class="fas fa-check"></i> Approve Request
                        </button>
                        <button type="button" class="btn btn-danger" onclick="showRejectForm()">
                            <i class="fas fa-times"></i> Reject Request
                        </button>
                        <a href="view-requests.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </form>

                <form method="POST" action="" id="rejectForm" style="display: none; margin-top: 20px;">
                    <input type="hidden" name="action" value="reject">
                    
                    <div class="form-group">
                        <label for="rejection_reason">Rejection Reason</label>
                        <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3" 
                                  placeholder="Optional: Provide reason for rejection"></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times"></i> Confirm Rejection
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="hideRejectForm()">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showRejectForm() {
    document.getElementById('approveForm').style.display = 'none';
    document.getElementById('rejectForm').style.display = 'block';
}

function hideRejectForm() {
    document.getElementById('approveForm').style.display = 'block';
    document.getElementById('rejectForm').style.display = 'none';
}
</script>

<?php include '../../includes/footer.php'; ?>
