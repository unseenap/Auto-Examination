<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Report.php';
require_once '../../classes/Exam.php';

$reportModel = new Report();
$examModel = new Exam();

$examId = $_GET['exam_id'] ?? null;
$dutyChart = null;
$exam = null;

if ($examId) {
    $exam = $examModel->getById($examId);
    if ($exam) {
        $dutyChart = $reportModel->getDutyChart($examId);
    }
}

// Get all exams for selection
$exams = $examModel->getAll();

$page_title = 'Duty Chart Report';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Duty Chart Report</h1>
            <a href="index.php" class="btn btn-secondary">Back</a>
        </div>

        <!-- Exam Selection -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="exam_id">Select Exam:</label>
                    <select id="exam_id" name="exam_id" onchange="this.form.submit()">
                        <option value="">-- Select Exam --</option>
                        <?php foreach ($exams as $e): ?>
                            <option value="<?php echo $e['exam_id']; ?>" 
                                    <?php echo ($examId == $e['exam_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($e['exam_name']); ?> - 
                                <?php echo formatDate($e['date']); ?> (<?php echo $e['session']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>

        <?php if ($exam && $dutyChart): ?>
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

            <!-- Duty Chart -->
            <div class="table-container">
                <h2>Room-wise Duty Allocation</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Room No</th>
                            <th>Building</th>
                            <th>Capacity</th>
                            <th>Faculty Name</th>
                            <th>Department</th>
                            <th>Designation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dutyChart as $duty): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($duty['room_no']); ?></td>
                                <td><?php echo htmlspecialchars($duty['building'] ?? '-'); ?></td>
                                <td><?php echo $duty['capacity']; ?></td>
                                <td><?php echo htmlspecialchars($duty['faculty_name']); ?></td>
                                <td><?php echo htmlspecialchars($duty['department']); ?></td>
                                <td><?php echo htmlspecialchars($duty['designation']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-actions">
                <a href="../../modules/invigilation/print-duty-chart.php?exam_id=<?php echo $examId; ?>" 
                   class="btn btn-primary" target="_blank">Print Report</a>
                <button onclick="window.print()" class="btn btn-secondary">Print This Page</button>
            </div>
        <?php elseif ($examId): ?>
            <div class="alert alert-warning">
                <p>No duty chart found for the selected exam.</p>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <p>Please select an exam to view the duty chart.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
