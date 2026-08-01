<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Report.php';
require_once '../../classes/Exam.php';

// Check authentication
checkAuth();

// Only admin and exam cell can view reports
if (!in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    redirect('../../index.php');
}

$reportModel = new Report();
$examModel = new Exam();

// Get exam filter
$examId = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;

// Get all exams for filter
$exams = $examModel->getAll();

// Get room utilization
$roomUtilization = $reportModel->getRoomUtilization($examId);

$pageTitle = 'Room Utilization Report';
include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Room Utilization Report</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Reports</a> / 
                <span>Room Utilization</span>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Room-wise Utilization</h3>
                <div class="card-actions">
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                    <a href="export-report.php?type=room-utilization<?php echo $examId ? '&exam_id=' . $examId : ''; ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Filter -->
                <div class="filter-section">
                    <form method="GET" action="" class="filter-form">
                        <div class="form-group">
                            <label for="exam_id">Filter by Exam (Optional):</label>
                            <select name="exam_id" id="exam_id" class="form-control" onchange="this.form.submit()">
                                <option value="">All Exams</option>
                                <?php foreach ($exams as $exam): ?>
                                    <option value="<?php echo $exam['exam_id']; ?>" 
                                            <?php echo $examId == $exam['exam_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($exam['exam_name']); ?> - 
                                        <?php echo formatDate($exam['date']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>

                <?php if (empty($roomUtilization)): ?>
                    <div class="alert alert-info">
                        No room utilization data available.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Room No</th>
                                    <th>Building</th>
                                    <th>Capacity</th>
                                    <th>Allocated Seats</th>
                                    <th>Available Seats</th>
                                    <th>Utilization %</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $totalCapacity = 0;
                                $totalAllocated = 0;
                                foreach ($roomUtilization as $room): 
                                    $totalCapacity += $room['capacity'];
                                    $totalAllocated += $room['allocated_seats'];
                                    $availableSeats = $room['capacity'] - $room['allocated_seats'];
                                    $utilization = round($room['utilization_percent'], 2);
                                    
                                    // Determine status
                                    if ($utilization >= 90) {
                                        $statusClass = 'danger';
                                        $statusText = 'Full';
                                    } elseif ($utilization >= 70) {
                                        $statusClass = 'warning';
                                        $statusText = 'High';
                                    } elseif ($utilization >= 40) {
                                        $statusClass = 'success';
                                        $statusText = 'Optimal';
                                    } else {
                                        $statusClass = 'info';
                                        $statusText = 'Low';
                                    }
                                ?>
                                    <tr>
                                        <td><?php echo $room['room_no']; ?></td>
                                        <td><?php echo htmlspecialchars($room['building']); ?></td>
                                        <td><?php echo $room['capacity']; ?></td>
                                        <td><?php echo $room['allocated_seats']; ?></td>
                                        <td><?php echo $availableSeats; ?></td>
                                        <td>
                                            <div class="progress">
                                                <div class="progress-bar bg-<?php echo $statusClass; ?>" 
                                                     style="width: <?php echo $utilization; ?>%">
                                                    <?php echo $utilization; ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $statusClass; ?>">
                                                <?php echo $statusText; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold">
                                    <td colspan="2">Total</td>
                                    <td><?php echo $totalCapacity; ?></td>
                                    <td><?php echo $totalAllocated; ?></td>
                                    <td><?php echo $totalCapacity - $totalAllocated; ?></td>
                                    <td colspan="2">
                                        Overall: <?php echo $totalCapacity > 0 ? round(($totalAllocated / $totalCapacity) * 100, 2) : 0; ?>%
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="report-summary">
                        <h4>Summary</h4>
                        <ul>
                            <li>Total Rooms: <?php echo count($roomUtilization); ?></li>
                            <li>Total Capacity: <?php echo $totalCapacity; ?> seats</li>
                            <li>Total Allocated: <?php echo $totalAllocated; ?> seats</li>
                            <li>Total Available: <?php echo $totalCapacity - $totalAllocated; ?> seats</li>
                            <li>Overall Utilization: <?php echo $totalCapacity > 0 ? round(($totalAllocated / $totalCapacity) * 100, 2) : 0; ?>%</li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
