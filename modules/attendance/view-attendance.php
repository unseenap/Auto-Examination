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

// Check if seating allocation exists
if (!$seatingAllocator->allocationExists($examId)) {
    $_SESSION['error_message'] = 'Please complete seating allocation first';
    redirect('index.php');
}

// Get attendance summary
$summary = $attendanceModel->getSummary($examId);
$roomSummary = $attendanceModel->getAllRoomsSummary($examId);

// Get detailed attendance
$attendanceRecords = $attendanceModel->getAttendanceByExam($examId);

// Calculate not marked
$summary['not_marked'] = $summary['total_students'] - ($summary['present'] + $summary['absent']);

// Calculate attendance percentage
$attendancePercentage = 0;
if ($summary['total_students'] > 0) {
    $attendancePercentage = ($summary['present'] / $summary['total_students']) * 100;
}

$page_title = 'View Attendance';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>View Attendance</h1>
            <div>
                <a href="mark-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-warning">Edit Attendance</a>
                <a href="print-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-secondary" target="_blank">Print Report</a>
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
                    <label>Branch:</label>
                    <span><?php echo htmlspecialchars($exam['branch'] ?? 'All'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Semester:</label>
                    <span><?php echo htmlspecialchars($exam['semester'] ?? 'All'); ?></span>
                </div>
            </div>
        </div>

        <!-- Overall Summary -->
        <div class="summary-cards">
            <div class="summary-card card-blue">
                <h3><?php echo $summary['total_students']; ?></h3>
                <p>Total Students</p>
            </div>
            <div class="summary-card card-green">
                <h3><?php echo $summary['present']; ?></h3>
                <p>Present</p>
            </div>
            <div class="summary-card card-red">
                <h3><?php echo $summary['absent']; ?></h3>
                <p>Absent</p>
            </div>
            <div class="summary-card card-orange">
                <h3><?php echo $summary['not_marked']; ?></h3>
                <p>Not Marked</p>
            </div>
            <div class="summary-card card-purple">
                <h3><?php echo number_format($attendancePercentage, 1); ?>%</h3>
                <p>Attendance Rate</p>
            </div>
        </div>

        <!-- Room-wise Summary -->
        <div class="table-container">
            <h2>Room-wise Summary</h2>
            <table>
                <thead>
                    <tr>
                        <th>Room No</th>
                        <th>Building</th>
                        <th>Total Students</th>
                        <th>Present</th>
                        <th>Absent</th>
                        <th>Not Marked</th>
                        <th>Attendance %</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roomSummary as $room): ?>
                        <?php 
                        $roomAttendance = 0;
                        if ($room['total_students'] > 0) {
                            $roomAttendance = ($room['present'] / $room['total_students']) * 100;
                        }
                        $notMarked = $room['total_students'] - ($room['present'] + $room['absent']);
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($room['room_no']); ?></td>
                            <td><?php echo htmlspecialchars($room['building'] ?? '-'); ?></td>
                            <td><?php echo $room['total_students']; ?></td>
                            <td class="text-success"><?php echo $room['present']; ?></td>
                            <td class="text-danger"><?php echo $room['absent']; ?></td>
                            <td class="text-warning"><?php echo $notMarked; ?></td>
                            <td><?php echo number_format($roomAttendance, 1); ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Detailed Attendance -->
        <div class="table-container">
            <h2>Detailed Attendance</h2>
            <div class="table-filters">
                <input type="text" id="searchInput" placeholder="Search by roll no or name..." onkeyup="filterTable()">
            </div>
            <table id="attendanceTable">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Branch</th>
                        <th>Semester</th>
                        <th>Room No</th>
                        <th>Status</th>
                        <th>Marked At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendanceRecords as $record): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($record['roll_no']); ?></td>
                            <td><?php echo htmlspecialchars($record['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($record['branch']); ?></td>
                            <td><?php echo htmlspecialchars($record['semester']); ?></td>
                            <td><?php echo htmlspecialchars($record['room_no']); ?></td>
                            <td>
                                <?php if ($record['status'] === 'Present'): ?>
                                    <span class="badge badge-success">Present</span>
                                <?php elseif ($record['status'] === 'Absent'): ?>
                                    <span class="badge badge-danger">Absent</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Not Marked</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $record['marked_at'] ? formatDateTime($record['marked_at']) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="form-actions">
            <a href="print-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-primary" target="_blank">Print Report</a>
            <a href="mark-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-warning">Edit Attendance</a>
            <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</div>

<script>
function filterTable() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('attendanceTable');
    const tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) {
        const tdRoll = tr[i].getElementsByTagName('td')[0];
        const tdName = tr[i].getElementsByTagName('td')[1];
        
        if (tdRoll || tdName) {
            const rollText = tdRoll.textContent || tdRoll.innerText;
            const nameText = tdName.textContent || tdName.innerText;
            
            if (rollText.toUpperCase().indexOf(filter) > -1 || nameText.toUpperCase().indexOf(filter) > -1) {
                tr[i].style.display = '';
            } else {
                tr[i].style.display = 'none';
            }
        }
    }
}
</script>

<?php require_once '../../includes/footer.php'; ?>
