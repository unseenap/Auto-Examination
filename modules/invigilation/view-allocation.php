<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/InvigilationAllocator.php';

$examModel = new Exam();
$invigilationAllocator = new InvigilationAllocator();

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

// Check if allocation exists
if (!$invigilationAllocator->allocationExists($examId)) {
    $_SESSION['error_message'] = 'No invigilation allocation found for this exam';
    redirect('allocate-invigilators.php?exam_id=' . $examId);
}

// Get allocation
$allocations = $invigilationAllocator->getAllocation($examId);

$page_title = 'View Invigilation Allocation';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Invigilation Allocation</h1>
            <div>
                <a href="edit-allocation.php?exam_id=<?php echo $examId; ?>" class="btn btn-warning">Edit</a>
                <a href="print-duty-chart.php?exam_id=<?php echo $examId; ?>" class="btn btn-secondary" target="_blank">Print</a>
                <a href="index.php" class="btn btn-secondary">Back</a>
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
                <div class="detail-item">
                    <label>Total Allocations:</label>
                    <span class="badge badge-info"><?php echo count($allocations); ?></span>
                </div>
            </div>
        </div>

        <!-- Allocation Table -->
        <div class="table-container">
            <h2>Room-wise Duty Allocation</h2>
            <?php if (!empty($allocations)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Room No</th>
                            <th>Building</th>
                            <th>Faculty Name</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Total Duties</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allocations as $allocation): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($allocation['room_no']); ?></td>
                                <td><?php echo htmlspecialchars($allocation['building'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($allocation['faculty_name']); ?></td>
                                <td><?php echo htmlspecialchars($allocation['department']); ?></td>
                                <td><?php echo htmlspecialchars($allocation['designation']); ?></td>
                                <td><span class="badge badge-info"><?php echo $allocation['total_duties'] ?? 0; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No allocations found</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <a href="print-duty-chart.php?exam_id=<?php echo $examId; ?>" class="btn btn-primary" target="_blank">Print Duty Chart</a>
            <a href="edit-allocation.php?exam_id=<?php echo $examId; ?>" class="btn btn-warning">Edit Allocation</a>
            <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
