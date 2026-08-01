<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/InvigilationAllocator.php';

$examModel = new Exam();
$invigilationAllocator = new InvigilationAllocator();

// Get upcoming exams
$upcomingExamsResult = $examModel->getUpcoming(20);
$upcomingExams = [];
foreach ($upcomingExamsResult as $row) {
    $exam = $row;
    $exam['has_allocation'] = $invigilationAllocator->allocationExists($row['exam_id']);
    $upcomingExams[] = $exam;
}

$page_title = 'Invigilation Management';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Invigilation Management</h1>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['success_message']); 
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php 
                echo htmlspecialchars($_SESSION['error_message']); 
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="info-card">
            <h3>📋 Invigilation Workflow</h3>
            <ol>
                <li>Ensure faculty members are added to the system</li>
                <li>Allocate invigilators to exam rooms automatically</li>
                <li>Review and edit allocations if needed</li>
                <li>Print duty charts for distribution</li>
            </ol>
        </div>

        <!-- Upcoming Exams -->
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
                            <th>Allocation Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcomingExams as $exam): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($exam['exam_name']); ?></td>
                                <td><?php echo formatDate($exam['date']); ?></td>
                                <td><span class="badge badge-<?php echo strtolower($exam['session']); ?>"><?php echo htmlspecialchars($exam['session']); ?></span></td>
                                <td><?php echo htmlspecialchars($exam['branch'] ?? 'All'); ?></td>
                                <td><?php echo htmlspecialchars($exam['semester'] ?? 'All'); ?></td>
                                <td>
                                    <?php if ($exam['has_allocation']): ?>
                                        <span class="badge badge-success">✓ Allocated</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">⚠ Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="table-actions">
                                    <?php if (!$exam['has_allocation']): ?>
                                        <a href="allocate-invigilators.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-primary">Allocate</a>
                                    <?php else: ?>
                                        <a href="view-allocation.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-info">View</a>
                                        <a href="edit-allocation.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="print-duty-chart.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-secondary" target="_blank">Print</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No upcoming exams found</p>
                    <a href="../exams/add-exam.php" class="btn btn-primary">Create Exam</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
