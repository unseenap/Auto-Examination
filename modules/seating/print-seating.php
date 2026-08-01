<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';

// Require admin or exam cell role
checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/SeatMapRenderer.php';

$examModel = new Exam();

// Validate exam_id: must be a positive integer
$examId = isset($_GET['exam_id']) ? (int) $_GET['exam_id'] : 0;

if ($examId <= 0) {
    die('Invalid exam ID');
}

// Verify exam exists
$exam = $examModel->getById($examId);

if (!$exam) {
    die('Exam not found');
}

// Generate printable seat map HTML
$renderer = new SeatMapRenderer();
$seatMapHtml = $renderer->renderPrintableMap($examId);

$examName = htmlspecialchars($exam['exam_name']);
$safeExamId = (int) $examId;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seat Layout - <?php echo $examName; ?></title>
    <link rel="stylesheet" href="../../assets/css/seating.css">
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 10px;
        }

        .no-print {
            display: block;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 12px 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .no-print button {
            padding: 8px 18px;
            background: #4f46e5;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
        }

        .no-print button:hover {
            background: #3730a3;
        }

        .no-print a {
            padding: 8px 18px;
            background: #6c757d;
            color: #fff;
            border-radius: 4px;
            font-size: 14px;
            text-decoration: none;
        }

        .no-print a:hover {
            background: #545b62;
        }

        .print-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #333;
        }

        .print-header h1 {
            font-size: 20px;
            margin: 0 0 4px;
        }

        .print-header p {
            margin: 2px 0;
            color: #555;
            font-size: 13px;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()">Print Seat Layout</button>
        <a href="view-seating.php?exam_id=<?php echo $safeExamId; ?>">Back to Seat Map</a>
    </div>

    <div class="print-header">
        <h1>Seat Layout</h1>
        <p><strong>Exam:</strong> <?php echo $examName; ?></p>
        <?php if (!empty($exam['date'])): ?>
            <p><strong>Date:</strong> <?php echo htmlspecialchars($exam['date']); ?></p>
        <?php endif; ?>
        <p>Generated on <?php echo date('d-m-Y H:i:s'); ?></p>
    </div>

    <?php echo $seatMapHtml; ?>

    <script>
        // Auto-trigger print dialog on page load
        window.addEventListener('load', function () {
            // Small delay to ensure styles are applied before printing
            setTimeout(function () {
                window.print();
            }, 500);
        });
    </script>

</body>
</html>
