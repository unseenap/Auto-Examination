<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/InvigilationAllocator.php';
require_once '../../classes/Faculty.php';

$examModel = new Exam();
$invigilationAllocator = new InvigilationAllocator();
$facultyModel = new Faculty();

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

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dutyId = $_POST['duty_id'] ?? null;
    $newFacultyId = $_POST['faculty_id'] ?? null;
    
    if ($dutyId && $newFacultyId) {
        if ($invigilationAllocator->updateAllocation($dutyId, $newFacultyId)) {
            $_SESSION['success_message'] = 'Allocation updated successfully';
            redirect('view-allocation.php?exam_id=' . $examId);
        } else {
            $_SESSION['error_message'] = 'Failed to update allocation';
        }
    }
}

// Get allocation
$allocations = $invigilationAllocator->getAllocation($examId);

// Get all available faculty
$facultyList = $facultyModel->getAll(null, 1);

$page_title = 'Edit Invigilation Allocation';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Edit Invigilation Allocation</h1>
            <div>
                <a href="view-allocation.php?exam_id=<?php echo $examId; ?>" class="btn btn-secondary">Back to View</a>
                <a href="index.php" class="btn btn-secondary">Back to List</a>
            </div>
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

        <div class="alert alert-info">
            <strong>Note:</strong> Select a different faculty member from the dropdown to reassign duties.
        </div>

        <!-- Allocation Table -->
        <div class="table-container">
            <h2>Edit Room-wise Duty Allocation</h2>
            <?php if (!empty($allocations)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Room No</th>
                            <th>Building</th>
                            <th>Current Faculty</th>
                            <th>Department</th>
                            <th>Change Faculty</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allocations as $allocation): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($allocation['room_no']); ?></td>
                                <td><?php echo htmlspecialchars($allocation['building'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($allocation['faculty_name']); ?></td>
                                <td><?php echo htmlspecialchars($allocation['department']); ?></td>
                                <td>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="duty_id" value="<?php echo $allocation['duty_id']; ?>">
                                        <select name="faculty_id" class="form-control-sm">
                                            <?php foreach ($facultyList as $faculty): ?>
                                                <option value="<?php echo $faculty['faculty_id']; ?>"
                                                        <?php echo ($faculty['faculty_id'] == $allocation['faculty_id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($faculty['name']); ?> 
                                                    (<?php echo $faculty['total_duties']; ?> duties)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                </td>
                                <td>
                                        <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                    </form>
                                </td>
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
            <a href="view-allocation.php?exam_id=<?php echo $examId; ?>" class="btn btn-primary">Done Editing</a>
            <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
