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
    die('Invalid exam ID');
}

// Get exam details
$exam = $examModel->getById($examId);

if (!$exam) {
    die('Exam not found');
}

// Get attendance summary
$summary = $attendanceModel->getSummary($examId);
$roomSummaryResult = $attendanceModel->getSummaryByRoom($examId);
$roomSummary = [];
while ($row = $roomSummaryResult->fetch_assoc()) {
    $roomSummary[] = $row;
}

// Get detailed attendance
$attendanceResult = $attendanceModel->getAttendanceByExam($examId);
$attendanceRecords = [];
while ($row = $attendanceResult->fetch_assoc()) {
    $attendanceRecords[] = $row;
}

// Calculate attendance percentage
$attendancePercentage = 0;
if ($summary['total_students'] > 0) {
    $attendancePercentage = ($summary['present'] / $summary['total_students']) * 100;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report - <?php echo htmlspecialchars($exam['exam_name']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            font-size: 12px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        
        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .header h2 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #555;
        }
        
        .exam-details {
            margin-bottom: 20px;
            background: #f5f5f5;
            padding: 15px;
            border-radius: 5px;
        }
        
        .exam-details table {
            width: 100%;
        }
        
        .exam-details td {
            padding: 5px;
        }
        
        .exam-details td:first-child {
            font-weight: bold;
            width: 150px;
        }
        
        .summary-section {
            margin-bottom: 30px;
        }
        
        .summary-section h3 {
            margin-bottom: 10px;
            color: #333;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .summary-box {
            background: #f9f9f9;
            padding: 15px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .summary-box h4 {
            font-size: 24px;
            margin-bottom: 5px;
            color: #333;
        }
        
        .summary-box p {
            font-size: 11px;
            color: #666;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        table th,
        table td {
            border: 1px solid #333;
            padding: 8px;
            text-align: left;
        }
        
        table th {
            background: #333;
            color: white;
            font-weight: bold;
        }
        
        table tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .status-present {
            color: green;
            font-weight: bold;
        }
        
        .status-absent {
            color: red;
            font-weight: bold;
        }
        
        .status-not-marked {
            color: orange;
            font-weight: bold;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        
        .signature-section {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            text-align: center;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin-top: 50px;
        }
        
        @media print {
            body {
                padding: 10px;
            }
            
            .no-print {
                display: none;
            }
            
            .page-break {
                page-break-after: always;
            }
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .print-button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <button onclick="window.print()" class="print-button no-print">Print Report</button>
    
    <div class="header">
        <h1><?php echo APP_NAME; ?></h1>
        <h2>Attendance Report</h2>
    </div>
    
    <div class="exam-details">
        <table>
            <tr>
                <td>Exam Name:</td>
                <td><?php echo htmlspecialchars($exam['exam_name']); ?></td>
                <td>Date:</td>
                <td><?php echo formatDate($exam['date']); ?></td>
            </tr>
            <tr>
                <td>Session:</td>
                <td><?php echo htmlspecialchars($exam['session']); ?></td>
                <td>Branch:</td>
                <td><?php echo htmlspecialchars($exam['branch'] ?? 'All Branches'); ?></td>
            </tr>
            <tr>
                <td>Semester:</td>
                <td><?php echo htmlspecialchars($exam['semester'] ?? 'All Semesters'); ?></td>
                <td>Report Generated:</td>
                <td><?php echo date('d-m-Y H:i:s'); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="summary-section">
        <h3>Overall Summary</h3>
        <div class="summary-grid">
            <div class="summary-box">
                <h4><?php echo $summary['total_students']; ?></h4>
                <p>Total Students</p>
            </div>
            <div class="summary-box">
                <h4><?php echo $summary['present']; ?></h4>
                <p>Present</p>
            </div>
            <div class="summary-box">
                <h4><?php echo $summary['absent']; ?></h4>
                <p>Absent</p>
            </div>
            <div class="summary-box">
                <h4><?php echo $summary['not_marked']; ?></h4>
                <p>Not Marked</p>
            </div>
            <div class="summary-box">
                <h4><?php echo number_format($attendancePercentage, 1); ?>%</h4>
                <p>Attendance Rate</p>
            </div>
        </div>
    </div>
    
    <div class="summary-section">
        <h3>Room-wise Summary</h3>
        <table>
            <thead>
                <tr>
                    <th>Room No</th>
                    <th>Building</th>
                    <th>Total</th>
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
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($room['room_no']); ?></td>
                        <td><?php echo htmlspecialchars($room['building'] ?? '-'); ?></td>
                        <td><?php echo $room['total_students']; ?></td>
                        <td><?php echo $room['present']; ?></td>
                        <td><?php echo $room['absent']; ?></td>
                        <td><?php echo $room['not_marked']; ?></td>
                        <td><?php echo number_format($roomAttendance, 1); ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="page-break"></div>
    
    <div class="summary-section">
        <h3>Detailed Attendance Records</h3>
        <table>
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Branch</th>
                    <th>Sem</th>
                    <th>Room</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php $sno = 1; ?>
                <?php foreach ($attendanceRecords as $record): ?>
                    <tr>
                        <td><?php echo $sno++; ?></td>
                        <td><?php echo htmlspecialchars($record['roll_no']); ?></td>
                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                        <td><?php echo htmlspecialchars($record['branch']); ?></td>
                        <td><?php echo htmlspecialchars($record['semester']); ?></td>
                        <td><?php echo htmlspecialchars($record['room_no']); ?></td>
                        <td>
                            <?php if ($record['status'] === 'Present'): ?>
                                <span class="status-present">Present</span>
                            <?php elseif ($record['status'] === 'Absent'): ?>
                                <span class="status-absent">Absent</span>
                            <?php else: ?>
                                <span class="status-not-marked">Not Marked</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line"></div>
            <p>Prepared By</p>
        </div>
        <div class="signature-box">
            <div class="signature-line"></div>
            <p>Verified By</p>
        </div>
        <div class="signature-box">
            <div class="signature-line"></div>
            <p>Approved By</p>
        </div>
    </div>
    
    <div class="footer">
        <p>This is a computer-generated report from <?php echo APP_NAME; ?></p>
        <p>Generated on <?php echo date('d-m-Y H:i:s'); ?></p>
    </div>
</body>
</html>
