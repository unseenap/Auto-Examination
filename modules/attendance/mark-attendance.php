<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/SeatingAllocator.php';
require_once '../../classes/Attendance.php';
require_once '../../classes/Room.php';

$examModel = new Exam();
$seatingAllocator = new SeatingAllocator();
$attendanceModel = new Attendance();
$roomModel = new Room();

// Get exam ID
$examId = $_GET['exam_id'] ?? null;
$selectedRoomNo = $_GET['room_no'] ?? null;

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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendanceData = $_POST['attendance'] ?? [];
    
    if (!empty($attendanceData)) {
        $success = 0;
        $failed = 0;
        
        foreach ($attendanceData as $allocationId => $status) {
            if ($attendanceModel->markAttendance($allocationId, $status)) {
                $success++;
            } else {
                $failed++;
            }
        }
        
        if ($failed === 0) {
            $_SESSION['success_message'] = "Attendance marked successfully for $success students";
        } else {
            $_SESSION['error_message'] = "Attendance marked for $success students, $failed failed";
        }
        
        redirect('view-attendance.php?exam_id=' . $examId);
    } else {
        $_SESSION['error_message'] = 'No attendance data submitted';
    }
}

// Get all rooms with allocations
$allocationData = $seatingAllocator->getAllocation($examId);
$rooms = [];
$roomAllocations = [];

foreach ($allocationData as $row) {
    $roomNo = $row['room_no'];
    if (!isset($rooms[$roomNo])) {
        $rooms[$roomNo] = $row['room_no'];
    }
    if (!isset($roomAllocations[$roomNo])) {
        $roomAllocations[$roomNo] = [];
    }
    $roomAllocations[$roomNo][] = $row;
}

// If no room selected, select first room
if (!$selectedRoomNo && !empty($rooms)) {
    $selectedRoomNo = reset($rooms);
}

// Get existing attendance for selected room
$existingAttendance = [];
if ($selectedRoomNo) {
    $attendanceData = $attendanceModel->getAttendanceByRoom($examId, $selectedRoomNo);
    foreach ($attendanceData as $row) {
        $existingAttendance[$row['allocation_id']] = $row['status'] ?? null;
    }
}

$page_title = 'Mark Attendance';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Mark Attendance</h1>
            <a href="index.php" class="btn btn-secondary">Back</a>
        </div>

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

        <!-- Room Selection -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <input type="hidden" name="exam_id" value="<?php echo $examId; ?>">
                <div class="form-group">
                    <label for="room_no">Select Room:</label>
                    <select id="room_no" name="room_no" onchange="this.form.submit()">
                        <?php foreach ($rooms as $roomNo): ?>
                            <option value="<?php echo htmlspecialchars($roomNo); ?>" 
                                    <?php echo ($selectedRoomNo === $roomNo) ? 'selected' : ''; ?>>
                                Room <?php echo htmlspecialchars($roomNo); ?> 
                                (<?php echo count($roomAllocations[$roomNo]); ?> students)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>

        <!-- Attendance Form -->
        <?php if ($selectedRoomNo && isset($roomAllocations[$selectedRoomNo])): ?>
            <form method="POST" action="" class="attendance-form">
                <div class="table-container">
                    <div class="table-header">
                        <h3>Room: <?php echo htmlspecialchars($selectedRoomNo); ?></h3>
                        <div>
                            <button type="button" onclick="markAllPresent()" class="btn btn-sm btn-success">Mark All Present</button>
                            <button type="button" onclick="markAllAbsent()" class="btn btn-sm btn-danger">Mark All Absent</button>
                        </div>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Roll No</th>
                                <th>Student Name</th>
                                <th>Seat</th>
                                <th>Branch</th>
                                <th>Semester</th>
                                <th>Attendance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $sno = 1; ?>
                            <?php foreach ($roomAllocations[$selectedRoomNo] as $student): ?>
                                <?php 
                                $allocationId = $student['allocation_id'];
                                $currentStatus = $existingAttendance[$allocationId] ?? 'Present';
                                $seatIdentifier = !empty($student['seat_identifier']) ? $student['seat_identifier'] : null;
                                ?>
                                <tr>
                                    <td><?php echo $sno++; ?></td>
                                    <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                    <td><?php echo htmlspecialchars($student['student_name'] ?? $student['name']); ?></td>
                                    <td>
                                        <?php if ($seatIdentifier): ?>
                                            <span class="seat-badge"><?php echo htmlspecialchars($seatIdentifier); ?></span>
                                        <?php else: ?>
                                            <span class="seat-badge seat-legacy" title="Legacy allocation without specific seat">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['branch']); ?></td>
                                    <td><?php echo htmlspecialchars($student['semester']); ?></td>
                                    <td>
                                        <label class="radio-inline">
                                            <input type="radio" 
                                                   name="attendance[<?php echo $allocationId; ?>]" 
                                                   value="Present" 
                                                   <?php echo ($currentStatus === 'Present') ? 'checked' : ''; ?>>
                                            Present
                                        </label>
                                        <label class="radio-inline">
                                            <input type="radio" 
                                                   name="attendance[<?php echo $allocationId; ?>]" 
                                                   value="Absent" 
                                                   <?php echo ($currentStatus === 'Absent') ? 'checked' : ''; ?>>
                                            Absent
                                        </label>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Attendance</button>
                    <a href="view-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-info">View Summary</a>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<style>
.seat-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 0.85em;
    font-weight: 600;
    background-color: #dbeafe;
    color: #1d4ed8;
    border: 1px solid #93c5fd;
}
.seat-badge.seat-legacy {
    background-color: #f3f4f6;
    color: #6b7280;
    border-color: #d1d5db;
    font-weight: normal;
}
</style>

<script>
function markAllPresent() {
    const radios = document.querySelectorAll('input[type="radio"][value="Present"]');
    radios.forEach(radio => radio.checked = true);
}

function markAllAbsent() {
    const radios = document.querySelectorAll('input[type="radio"][value="Absent"]');
    radios.forEach(radio => radio.checked = true);
}
</script>

<?php require_once '../../includes/footer.php'; ?>
