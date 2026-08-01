<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/Attendance.php';
require_once '../../classes/SeatingAllocator.php';

$examModel = new Exam();
$attendanceModel = new Attendance();
$seatingAllocator = new SeatingAllocator();

// Get upcoming exams
$upcomingExamsData = $examModel->getUpcoming(20);
$upcomingExams = [];
foreach ($upcomingExamsData as $row) {
    $exam = $row;
    $exam['has_seating'] = $seatingAllocator->allocationExists($row['exam_id']);
    $exam['has_attendance'] = $attendanceModel->isMarked($row['exam_id']);
    
    if ($exam['has_attendance']) {
        $exam['attendance_summary'] = $attendanceModel->getSummary($row['exam_id']);
    }
    
    $upcomingExams[] = $exam;
}

$page_title = 'Attendance Management';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Attendance Management</h1>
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
            <h3>📋 Attendance Workflow</h3>
            <ol>
                <li>Ensure seating allocation is completed for the exam</li>
                <li>Generate attendance sheet for each room</li>
                <li>Mark attendance during the exam</li>
                <li>View and print attendance reports</li>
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
                            <th>Seating</th>
                            <th>Attendance Status</th>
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
                                    <?php if ($exam['has_seating']): ?>
                                        <span class="badge badge-success">✓ Done</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">⚠ Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($exam['has_attendance']): ?>
                                        <span class="badge badge-success">✓ Marked</span>
                                        <?php if (isset($exam['attendance_summary'])): ?>
                                            <br><small>
                                                P: <?php echo $exam['attendance_summary']['present']; ?> | 
                                                A: <?php echo $exam['attendance_summary']['absent']; ?>
                                            </small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge badge-warning">⚠ Not Marked</span>
                                    <?php endif; ?>
                                </td>
                                <td class="table-actions">
                                    <?php if ($exam['has_seating']): ?>
                                        <?php if (!$exam['has_attendance']): ?>
                                            <a href="mark-attendance.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-primary">Mark Attendance</a>
                                        <?php else: ?>
                                            <a href="view-attendance.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-info">View</a>
                                            <a href="print-attendance.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-secondary" target="_blank">Print</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Complete seating first</span>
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
