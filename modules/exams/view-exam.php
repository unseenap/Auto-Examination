<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/SeatingAllocator.php';
require_once '../../classes/InvigilationAllocator.php';
require_once '../../classes/Attendance.php';

$examModel = new Exam();
$seatingAllocator = new SeatingAllocator();
$invigilationAllocator = new InvigilationAllocator();
$attendanceModel = new Attendance();

// Get exam ID
$examId = $_GET['id'] ?? null;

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

// Check allocation status
$hasSeatingAllocation = $seatingAllocator->allocationExists($examId);
$hasInvigilationAllocation = $invigilationAllocator->allocationExists($examId);
$hasAttendance = $attendanceModel->isMarked($examId);

// Get statistics if allocations exist
$seatingStats = null;
$attendanceSummary = null;

if ($hasSeatingAllocation) {
    // Use getRoomWiseAllocation to build per-room stats
    $roomWise = $seatingAllocator->getRoomWiseAllocation($examId);
    $seatingStats = [];
    foreach ($roomWise as $roomNo => $data) {
        $allocated = count($data['students']);
        $capacity  = (int)($data['capacity'] ?? 0);
        $seatingStats[] = [
            'room_no'   => $roomNo,
            'capacity'  => $capacity,
            'allocated' => $allocated,
            'remaining' => $capacity - $allocated,
        ];
    }
}

if ($hasAttendance) {
    $attendanceSummary = $attendanceModel->getSummary($examId);
}

$page_title = 'View Exam';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Exam Details</h1>
            <div>
                <a href="edit-exam.php?id=<?php echo $examId; ?>" class="btn btn-warning">Edit</a>
                <a href="index.php" class="btn btn-secondary">Back to List</a>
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

        <!-- Exam Information -->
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
                    <span class="badge badge-<?php echo strtolower($exam['session']); ?>">
                        <?php echo htmlspecialchars($exam['session']); ?>
                    </span>
                </div>
                <div class="detail-item">
                    <label>Branch:</label>
                    <span><?php echo htmlspecialchars($exam['branch'] ?? 'All Branches'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Semester:</label>
                    <span><?php echo htmlspecialchars($exam['semester'] ?? 'All Semesters'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Created:</label>
                    <span><?php echo formatDateTime($exam['created_at']); ?></span>
                </div>
            </div>
        </div>

        <!-- Allocation Status -->
        <div class="status-cards">
            <div class="status-card <?php echo $hasSeatingAllocation ? 'status-success' : 'status-pending'; ?>">
                <h3>Seating Allocation</h3>
                <p class="status-text">
                    <?php echo $hasSeatingAllocation ? '✓ Completed' : '⚠ Not Generated'; ?>
                </p>
                <?php if ($hasSeatingAllocation): ?>
                    <a href="../seating/view-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-primary">View Seating</a>
                    <a href="../seating/edit-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-warning">Edit</a>
                <?php else: ?>
                    <a href="../seating/generate-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-primary">Generate Seating</a>
                <?php endif; ?>
            </div>

            <div class="status-card <?php echo $hasInvigilationAllocation ? 'status-success' : 'status-pending'; ?>">
                <h3>Invigilation Allocation</h3>
                <p class="status-text">
                    <?php echo $hasInvigilationAllocation ? '✓ Completed' : '⚠ Not Generated'; ?>
                </p>
                <?php if ($hasInvigilationAllocation): ?>
                    <a href="../invigilation/view-allocation.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-primary">View Allocation</a>
                    <a href="../invigilation/edit-allocation.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-warning">Edit</a>
                <?php else: ?>
                    <a href="../invigilation/allocate-invigilators.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-primary">Allocate Invigilators</a>
                <?php endif; ?>
            </div>

            <div class="status-card <?php echo $hasAttendance ? 'status-success' : 'status-pending'; ?>">
                <h3>Attendance</h3>
                <p class="status-text">
                    <?php echo $hasAttendance ? '✓ Marked' : '⚠ Not Marked'; ?>
                </p>
                <?php if ($hasAttendance): ?>
                    <a href="../attendance/view-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-primary">View Attendance</a>
                <?php else: ?>
                    <a href="../attendance/mark-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-sm btn-primary">Mark Attendance</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Seating Statistics -->
        <?php if ($hasSeatingAllocation && !empty($seatingStats)): ?>
            <div class="table-container">
                <h2>Seating Statistics</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Room No</th>
                            <th>Capacity</th>
                            <th>Allocated</th>
                            <th>Remaining</th>
                            <th>Utilization</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($seatingStats as $stat): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($stat['room_no']); ?></td>
                                <td><?php echo $stat['capacity']; ?></td>
                                <td><?php echo $stat['allocated']; ?></td>
                                <td><?php echo $stat['remaining']; ?></td>
                                <td>
                                    <?php 
                                    $utilization = ($stat['allocated'] / $stat['capacity']) * 100;
                                    echo number_format($utilization, 1) . '%';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Attendance Summary -->
        <?php if ($hasAttendance && $attendanceSummary): ?>
            <div class="details-card">
                <h2>Attendance Summary</h2>
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Total Students:</label>
                        <span><?php echo $attendanceSummary['total_students']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Present:</label>
                        <span class="text-success"><?php echo $attendanceSummary['present']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Absent:</label>
                        <span class="text-danger"><?php echo $attendanceSummary['absent']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Not Marked:</label>
                        <span class="text-warning"><?php echo $attendanceSummary['not_marked']; ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Attendance Rate:</label>
                        <span>
                            <?php 
                            if ($attendanceSummary['total_students'] > 0) {
                                $rate = ($attendanceSummary['present'] / $attendanceSummary['total_students']) * 100;
                                echo number_format($rate, 1) . '%';
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <a href="../seating/generate-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-primary">Seat Allocation</a>
            <a href="../seating/edit-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-info">View Seat Map</a>
            <a href="../reports/duty-chart.php?exam_id=<?php echo $examId; ?>" class="btn btn-info">Generate Duty Chart</a>
            <a href="../attendance/generate-sheet.php?exam_id=<?php echo $examId; ?>" class="btn btn-info">Generate Attendance Sheet</a>
            <a href="delete-exam.php?id=<?php echo $examId; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this exam? This will also delete all related allocations and attendance records.');">Delete Exam</a>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
