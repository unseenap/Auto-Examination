<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/InvigilationAllocator.php';
require_once '../../classes/Faculty.php';
require_once '../../classes/Room.php';

$examModel = new Exam();
$invigilationAllocator = new InvigilationAllocator();
$facultyModel = new Faculty();
$roomModel = new Room();

// Get exam ID
$examId = $_GET['exam_id'] ?? null;

if (!$examId || !is_numeric($examId)) {
    $_SESSION['error_message'] = 'Invalid exam ID';
    redirect('index.php');
}

// Get exam details
$exam = $examModel->getById($examId);

if (!$exam) {
    $_SESSION['error_message'] = 'Exam not found';
    redirect('index.php');
}

// Check if allocation already exists
if ($invigilationAllocator->allocationExists($examId)) {
    $_SESSION['error_message'] = 'Invigilation allocation already exists for this exam';
    redirect('view-allocation.php?exam_id=' . $examId);
}

// Handle allocation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $invigilationAllocator->allocateInvigilators($examId);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
        redirect('view-allocation.php?exam_id=' . $examId);
    } else {
        $_SESSION['error_message'] = $result['message'];
    }
}

// Get statistics
$availableFacultyCount = $facultyModel->getCount(1);
$totalRooms = $roomModel->getCount();

$page_title = 'Allocate Invigilators';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Allocate Invigilators</h1>
            <a href="index.php" class="btn btn-secondary">Back</a>
        </div>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php 
                echo htmlspecialchars($_SESSION['error_message']); 
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Exam Details -->
        <div class="details-card">
            <h2>Exam Information</h2>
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
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-cards">
            <div class="stat-card">
                <h3><?php echo $availableFacultyCount; ?></h3>
                <p>Available Faculty</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $totalRooms; ?></h3>
                <p>Total Rooms</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $availableFacultyCount >= $totalRooms ? '✓' : '✗'; ?></h3>
                <p>Sufficient Faculty</p>
            </div>
        </div>

        <?php if ($availableFacultyCount < $totalRooms): ?>
            <div class="alert alert-warning">
                <h3>⚠ Insufficient Faculty</h3>
                <p>You have <?php echo $totalRooms; ?> rooms but only <?php echo $availableFacultyCount; ?> available faculty members.</p>
                <p>Please add more faculty or mark existing faculty as available before allocating.</p>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <h3>📋 Allocation Process</h3>
                <p>The system will automatically allocate invigilators to rooms based on:</p>
                <ul>
                    <li>Fair distribution - Faculty with fewer duties get priority</li>
                    <li>Availability - Only available faculty will be assigned</li>
                    <li>No conflicts - Faculty won't be assigned to overlapping exams</li>
                </ul>
            </div>

            <form method="POST" action="" class="form-container">
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Generate Allocation</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
