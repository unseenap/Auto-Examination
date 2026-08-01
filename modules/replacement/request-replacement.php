<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';
require_once '../../classes/Replacement.php';
require_once '../../classes/Faculty.php';
require_once '../../classes/Validator.php';
require_once '../../classes/Database.php';

// Check authentication
checkAuth();

// Only faculty can request replacement
if ($_SESSION['role'] !== ROLE_FACULTY) {
    redirect('../../index.php');
}

$replacementModel = new Replacement();
$facultyModel = new Faculty();
$validator = new Validator();

// Get faculty's upcoming duties
$facultyId = $_SESSION['user_id'];
$sql = "SELECT ia.duty_id, ia.exam_id, e.exam_name, e.date, e.session, r.room_no
        FROM invigilation_allocation ia
        JOIN exams e ON ia.exam_id = e.exam_id
        JOIN rooms r ON ia.room_id = r.room_id
        WHERE ia.faculty_id = ? AND e.date >= CURDATE()
        ORDER BY e.date ASC, e.session ASC";

$db = new Database();
$upcomingDuties = $db->fetchAll($sql, [$facultyId]);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dutyId = $validator->sanitize($_POST['duty_id']);
    $reason = $validator->sanitize($_POST['reason']);
    
    // Validate
    $errors = [];
    
    if (empty($dutyId)) {
        $errors[] = 'Please select a duty';
    }
    
    if (empty($reason)) {
        $errors[] = 'Please provide a reason for replacement';
    }
    
    if (empty($errors)) {
        $data = [
            'duty_id' => $dutyId,
            'original_faculty_id' => $facultyId,
            'reason' => $reason
        ];
        
        if ($replacementModel->createRequest($data)) {
            $_SESSION['success_message'] = 'Replacement request submitted successfully';
            redirect('index.php');
        } else {
            $_SESSION['error_message'] = 'Failed to submit replacement request';
        }
    } else {
        $_SESSION['error_message'] = implode('<br>', $errors);
    }
}

$pageTitle = 'Request Replacement';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Request Replacement</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Replacement</a> / 
                <span>Request</span>
            </div>
        </div>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php 
                echo $_SESSION['error_message']; 
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Submit Replacement Request</h3>
            </div>
            <div class="card-body">
                <?php if (empty($upcomingDuties)): ?>
                    <div class="alert alert-info">
                        You have no upcoming invigilation duties.
                    </div>
                    <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
                <?php else: ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="duty_id">Select Duty <span class="required">*</span></label>
                            <select name="duty_id" id="duty_id" class="form-control" required>
                                <option value="">-- Select Duty --</option>
                                <?php foreach ($upcomingDuties as $duty): ?>
                                    <option value="<?php echo $duty['duty_id']; ?>">
                                        <?php echo htmlspecialchars($duty['exam_name']); ?> - 
                                        <?php echo formatDate($duty['date']); ?> 
                                        (<?php echo $duty['session']; ?>) - 
                                        Room <?php echo $duty['room_no']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="reason">Reason for Replacement <span class="required">*</span></label>
                            <textarea name="reason" id="reason" class="form-control" rows="4" 
                                      placeholder="Please provide a detailed reason for requesting replacement" 
                                      required></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Request
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
