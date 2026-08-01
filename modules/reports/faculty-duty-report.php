<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Report.php';

// Check authentication
checkAuth();

// Only admin and exam cell can view reports
if (!in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    redirect('../../index.php');
}

$reportModel = new Report();

// Get faculty duty report
$facultyReport = $reportModel->getFacultyDutyReport();

$pageTitle = 'Faculty Duty Report';
include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Faculty Duty Report</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Reports</a> / 
                <span>Faculty Duty Report</span>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Faculty-wise Duty Distribution</h3>
                <div class="card-actions">
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                    <a href="export-report.php?type=faculty-duty" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($facultyReport)): ?>
                    <div class="alert alert-info">
                        No faculty data available.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Faculty ID</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Designation</th>
                                    <th>Total Duties (All Time)</th>
                                    <th>Current Duties</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $totalDuties = 0;
                                $totalCurrent = 0;
                                foreach ($facultyReport as $faculty): 
                                    $totalDuties += $faculty['total_duties'];
                                    $totalCurrent += $faculty['current_duties'];
                                ?>
                                    <tr>
                                        <td><?php echo $faculty['faculty_id']; ?></td>
                                        <td><?php echo htmlspecialchars($faculty['name']); ?></td>
                                        <td><?php echo htmlspecialchars($faculty['department']); ?></td>
                                        <td><?php echo htmlspecialchars($faculty['designation']); ?></td>
                                        <td><?php echo $faculty['total_duties']; ?></td>
                                        <td><?php echo $faculty['current_duties']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold">
                                    <td colspan="4">Total</td>
                                    <td><?php echo $totalDuties; ?></td>
                                    <td><?php echo $totalCurrent; ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="report-summary">
                        <h4>Summary</h4>
                        <ul>
                            <li>Total Faculty: <?php echo count($facultyReport); ?></li>
                            <li>Total Duties Assigned (All Time): <?php echo $totalDuties; ?></li>
                            <li>Average Duties per Faculty: <?php echo count($facultyReport) > 0 ? round($totalDuties / count($facultyReport), 2) : 0; ?></li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
