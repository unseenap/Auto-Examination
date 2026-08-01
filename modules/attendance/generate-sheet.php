<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/SeatingAllocator.php';
require_once '../../classes/Room.php';

$examModel = new Exam();
$seatingAllocator = new SeatingAllocator();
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

// Check if seating allocation exists
if (!$seatingAllocator->allocationExists($examId)) {
    $_SESSION['error_message'] = 'Please complete seating allocation first';
    redirect('index.php');
}

// Get all rooms with allocations
$allocationResult = $seatingAllocator->getAllocation($examId);
$roomAllocations = [];

foreach ($allocationResult as $row) {
    $roomNo = $row['room_no'];
    if (!isset($roomAllocations[$roomNo])) {
        $roomAllocations[$roomNo] = [
            'room_no' => $row['room_no'],
            'building' => $row['building'],
            'students' => []
        ];
    }
    $roomAllocations[$roomNo]['students'][] = $row;
}

$page_title = 'Generate Attendance Sheet';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Generate Attendance Sheet</h1>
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

        <div class="alert alert-info">
            <strong>Note:</strong> You can print attendance sheets for each room individually or mark attendance online.
        </div>

        <!-- Room-wise Attendance Sheets -->
        <?php foreach ($roomAllocations as $roomNo => $allocation): ?>
            <div class="attendance-sheet">
                <div class="sheet-header">
                    <h3>Room: <?php echo htmlspecialchars($allocation['room_no']); ?> 
                        <?php if ($allocation['building']): ?>
                            (<?php echo htmlspecialchars($allocation['building']); ?>)
                        <?php endif; ?>
                    </h3>
                    <div>
                        <button onclick="printRoom('<?php echo $roomNo; ?>')" class="btn btn-sm btn-secondary">Print Sheet</button>
                        <a href="mark-attendance.php?exam_id=<?php echo $examId; ?>&room_no=<?php echo urlencode($roomNo); ?>" class="btn btn-sm btn-primary">Mark Online</a>
                    </div>
                </div>

                <div id="room-<?php echo htmlspecialchars($roomNo); ?>" class="printable-sheet">
                    <div class="print-header">
                        <h2><?php echo APP_NAME; ?></h2>
                        <h3>Attendance Sheet</h3>
                        <p><strong>Exam:</strong> <?php echo htmlspecialchars($exam['exam_name']); ?></p>
                        <p><strong>Date:</strong> <?php echo formatDate($exam['date']); ?> | 
                           <strong>Session:</strong> <?php echo htmlspecialchars($exam['session']); ?></p>
                        <p><strong>Room:</strong> <?php echo htmlspecialchars($allocation['room_no']); ?>
                           <?php if ($allocation['building']): ?>
                               (<?php echo htmlspecialchars($allocation['building']); ?>)
                           <?php endif; ?>
                        </p>
                    </div>

                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th style="width: 150px;">Roll No</th>
                                <th>Student Name</th>
                                <th style="width: 100px;">Branch</th>
                                <th style="width: 80px;">Semester</th>
                                <th style="width: 80px;">Seat No</th>
                                <th style="width: 100px;">Signature</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $sno = 1; ?>
                            <?php foreach ($allocation['students'] as $student): ?>
                                <tr>
                                    <td><?php echo $sno++; ?></td>
                                    <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                    <td><?php echo htmlspecialchars($student['student_name'] ?? $student['name'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($student['branch']); ?></td>
                                    <td><?php echo htmlspecialchars($student['semester']); ?></td>
                                    <td><?php echo htmlspecialchars($student['seat_identifier'] ?? 'N/A'); ?></td>
                                    <td></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="print-footer">
                        <div class="signature-section">
                            <p>Invigilator Signature: _____________________</p>
                            <p>Date: _____________________</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="form-actions">
            <button onclick="printAllSheets()" class="btn btn-primary">Print All Sheets</button>
            <a href="mark-attendance.php?exam_id=<?php echo $examId; ?>" class="btn btn-success">Mark Attendance Online</a>
            <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</div>

<script>
function printRoom(roomNo) {
    const printContent = document.getElementById('room-' + roomNo).innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}

function printAllSheets() {
    window.print();
}
</script>

<style>
@media print {
    .dashboard-layout, .navbar, .sidebar, .page-header, .btn, .alert, .sheet-header {
        display: none !important;
    }
    
    .printable-sheet {
        page-break-after: always;
    }
    
    .print-header {
        text-align: center;
        margin-bottom: 20px;
    }
    
    .attendance-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .attendance-table th,
    .attendance-table td {
        border: 1px solid #000;
        padding: 8px;
        text-align: left;
    }
    
    .print-footer {
        margin-top: 30px;
    }
}
</style>
<!-- fs -->
<?php require_once '../../includes/footer.php'; ?>
