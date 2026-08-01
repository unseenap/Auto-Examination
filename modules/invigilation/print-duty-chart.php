<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/InvigilationAllocator.php';

$examModel = new Exam();
$invigilationAllocator = new InvigilationAllocator();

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

// Get allocation
$allocations = $invigilationAllocator->getAllocation($examId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Duty Chart - <?php echo htmlspecialchars($exam['exam_name']); ?></title>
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
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        table th,
        table td {
            border: 1px solid #333;
            padding: 10px;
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
    <button onclick="window.print()" class="print-button no-print">Print Duty Chart</button>
    
    <div class="header">
        <h1><?php echo APP_NAME; ?></h1>
        <h2>Invigilation Duty Chart</h2>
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
    
    <h3 style="margin-bottom: 10px;">Room-wise Duty Allocation</h3>
    
    <?php if (!empty($allocations)): ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">S.No</th>
                    <th>Room No</th>
                    <th>Building</th>
                    <th>Faculty Name</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th style="width: 150px;">Signature</th>
                </tr>
            </thead>
            <tbody>
                <?php $sno = 1; ?>
                <?php foreach ($allocations as $allocation): ?>
                    <tr>
                        <td><?php echo $sno++; ?></td>
                        <td><?php echo htmlspecialchars($allocation['room_no']); ?></td>
                        <td><?php echo htmlspecialchars($allocation['building'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($allocation['faculty_name']); ?></td>
                        <td><?php echo htmlspecialchars($allocation['department']); ?></td>
                        <td><?php echo htmlspecialchars($allocation['designation']); ?></td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No allocations found</p>
    <?php endif; ?>
    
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
        <p>This is a computer-generated document from <?php echo APP_NAME; ?></p>
        <p>Generated on <?php echo date('d-m-Y H:i:s'); ?></p>
    </div>
</body>
</html>
