<?php
require_once '../../config/config.php';
require_once '../../utils/helpers.php';
require_once '../../includes/session.php';
require_once '../../classes/Exam.php';
require_once '../../classes/SeatAllocationEngine.php';
require_once '../../classes/Student.php';
require_once '../../classes/Room.php';
require_once '../../classes/Validator.php';

// Admin or Exam_Cell only
checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

$examModel = new Exam();
$studentModel = new Student();
$roomModel = new Room();
$db = new Database();

// Get exam ID
$examId = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;

if (!$examId) {
    $_SESSION['error'] = 'Invalid exam ID';
    redirect('index.php');
}

// Get exam details
$exam = $examModel->getById($examId);

if (!$exam) {
    $_SESSION['error'] = 'Exam not found';
    redirect('index.php');
}

// Get filter values from GET params (or default to exam's branch/semester)
$filterBranch   = isset($_GET['branch'])   ? trim($_GET['branch'])   : $exam['branch'];
$filterSemester = isset($_GET['semester']) ? trim($_GET['semester']) : $exam['semester'];

// Build student filters
$studentFilters = [];
if (!empty($filterBranch)) {
    $studentFilters['branch'] = $filterBranch;
}
if (!empty($filterSemester)) {
    $studentFilters['semester'] = $filterSemester;
}

// Get filtered students and room data
$students      = $studentModel->getAll($studentFilters);
$totalStudents = count($students);

// Get all rooms and capacity info
$allRooms      = $roomModel->getAll();
$totalCapacity = 0;
$configuredRooms = 0;
$unconfiguredRooms = [];
foreach ($allRooms as $room) {
    $totalCapacity += (int)$room['capacity'];
    if (!empty($room['layout_configured'])) {
        $configuredRooms++;
    } else {
        $unconfiguredRooms[] = $room['room_no'];
    }
}

// Capacity utilization percentage
$utilizationPct = ($totalCapacity > 0)
    ? round(($totalStudents / $totalCapacity) * 100, 1)
    : 0;

// Get distinct branches and semesters for filter dropdowns
$branches  = $db->fetchAll("SELECT DISTINCT branch FROM students ORDER BY branch ASC");
$semesters = $db->fetchAll("SELECT DISTINCT semester FROM students ORDER BY semester ASC");

$pageTitle = 'Generate Seating Allocation';
$extra_js  = '<script src="' . BASE_URL . 'assets/js/seating-allocation.js"></script>';
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="dashboard-layout">
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Generate Seating Allocation</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> /
                <a href="index.php">Seating</a> /
                <span>Generate</span>
            </div>
        </div>

        <!-- Allocation result messages (populated by AJAX) -->
        <div id="allocation-result"></div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Exam Details -->
        <div class="card">
            <div class="card-header">
                <h3>Exam Details</h3>
            </div>
            <div class="card-body">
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
                        <span><?php echo htmlspecialchars($exam['branch']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Semester:</label>
                        <span><?php echo htmlspecialchars($exam['semester']); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Filters -->
        <div class="card">
            <div class="card-header">
                <h3>Student Filters</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="" id="filter-form">
                    <input type="hidden" name="exam_id" value="<?php echo $examId; ?>">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="branch">Branch</label>
                            <select name="branch" id="branch" class="form-control">
                                <option value="">-- All Branches --</option>
                                <?php foreach ($branches as $b): ?>
                                    <option value="<?php echo htmlspecialchars($b['branch']); ?>"
                                        <?php echo ($filterBranch === $b['branch']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($b['branch']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="semester">Semester</label>
                            <select name="semester" id="semester" class="form-control">
                                <option value="">-- All Semesters --</option>
                                <?php foreach ($semesters as $s): ?>
                                    <option value="<?php echo htmlspecialchars($s['semester']); ?>"
                                        <?php echo ($filterSemester == $s['semester']) ? 'selected' : ''; ?>>
                                        Semester <?php echo htmlspecialchars($s['semester']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Capacity Summary -->
        <div class="card">
            <div class="card-header">
                <h3>Capacity Summary</h3>
            </div>
            <div class="card-body">
                <div class="stats-grid">
                    <div class="stat-card">
                        <h4>Total Students</h4>
                        <p class="stat-value"><?php echo $totalStudents; ?></p>
                        <?php if (!empty($filterBranch) || !empty($filterSemester)): ?>
                            <small class="text-muted">
                                <?php
                                $parts = [];
                                if (!empty($filterBranch))   $parts[] = htmlspecialchars($filterBranch);
                                if (!empty($filterSemester)) $parts[] = 'Sem ' . htmlspecialchars($filterSemester);
                                echo implode(', ', $parts);
                                ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="stat-card">
                        <h4>Total Seat Capacity</h4>
                        <p class="stat-value"><?php echo $totalCapacity; ?></p>
                        <small class="text-muted"><?php echo count($allRooms); ?> room(s)</small>
                    </div>

                    <div class="stat-card <?php echo $utilizationPct <= 100 ? 'success' : 'danger'; ?>">
                        <h4>Capacity Utilization</h4>
                        <p class="stat-value"><?php echo $utilizationPct; ?>%</p>
                        <div class="progress" style="height:8px;margin-top:4px;">
                            <div class="progress-bar <?php echo $utilizationPct <= 100 ? 'bg-success' : 'bg-danger'; ?>"
                                 role="progressbar"
                                 style="width:<?php echo min($utilizationPct, 100); ?>%"
                                 aria-valuenow="<?php echo $utilizationPct; ?>"
                                 aria-valuemin="0" aria-valuemax="100">
                            </div>
                        </div>
                    </div>

                    <div class="stat-card <?php echo $totalStudents <= $totalCapacity ? 'success' : 'danger'; ?>">
                        <h4>Status</h4>
                        <p class="stat-value">
                            <?php echo $totalStudents <= $totalCapacity ? 'Sufficient' : 'Insufficient'; ?>
                        </p>
                    </div>
                </div>

                <?php if (!empty($unconfiguredRooms)): ?>
                    <div class="alert alert-warning">
                        <strong>Warning:</strong> The following rooms do not have configured layouts and cannot be used for seat allocation:
                        <strong><?php echo htmlspecialchars(implode(', ', $unconfiguredRooms)); ?></strong>.
                        <a href="configure-layout.php">Configure room layouts</a> before allocating seats.
                    </div>
                <?php endif; ?>

                <?php if ($totalStudents > $totalCapacity): ?>
                    <div class="alert alert-danger">
                        <strong>Insufficient Capacity:</strong>
                        <?php $shortage = $totalStudents - $totalCapacity; ?>
                        Need <?php echo $shortage; ?> more seat(s).
                        Students: <?php echo $totalStudents; ?>, Total capacity: <?php echo $totalCapacity; ?>.
                        Please <a href="../rooms/add-room.php">add more rooms</a> or adjust the student filters.
                    </div>
                <?php elseif ($totalStudents === 0): ?>
                    <div class="alert alert-warning">
                        No students found for the selected filters. Please adjust the filters or
                        <a href="../students/add-student.php">add students</a> first.
                    </div>
                <?php elseif (count($allRooms) === 0): ?>
                    <div class="alert alert-warning">
                        No rooms available. Please <a href="../rooms/add-room.php">add rooms</a> first.
                    </div>
                <?php else: ?>
                    <?php if (empty($unconfiguredRooms)): ?>
                    <div class="alert alert-info">
                        <strong>Allocation Algorithm:</strong> Students will be assigned to seats in ascending roll number order,
                        filling rooms sequentially by room number.
                    </div>
                    <?php endif; ?>

                    <form id="allocate-form">
                        <input type="hidden" name="exam_id"  value="<?php echo $examId; ?>">
                        <input type="hidden" name="branch"   value="<?php echo htmlspecialchars($filterBranch); ?>">
                        <input type="hidden" name="semester" value="<?php echo htmlspecialchars($filterSemester); ?>">
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success" id="allocate-btn">
                                <i class="fas fa-cogs"></i> Generate Seating Allocation
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('allocate-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (!confirm('Are you sure you want to generate seating allocation? This will clear any existing allocation for this exam.')) {
            return;
        }

        var btn = document.getElementById('allocate-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Allocating...';

        var resultDiv = document.getElementById('allocation-result');
        resultDiv.innerHTML = '';

        var data = {
            exam_id:  parseInt(form.querySelector('[name="exam_id"]').value, 10),
            branch:   form.querySelector('[name="branch"]').value,
            semester: form.querySelector('[name="semester"]').value
        };

        fetch('<?php echo BASE_URL; ?>api/seating/allocate.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            if (json.success) {
                resultDiv.innerHTML =
                    '<div class="alert alert-success">' +
                    '<strong>Success!</strong> ' + escapeHtml(json.message) +
                    ' <a href="view-seating.php?exam_id=' + encodeURIComponent(data.exam_id) + '">View Seating</a>' +
                    '</div>';
            } else {
                showAllocationError(json.message, parseInt(data.exam_id, 10));
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-cogs"></i> Generate Seating Allocation';
            }
        })
        .catch(function (err) {
            resultDiv.innerHTML =
                '<div class="alert alert-danger">' +
                '<strong>Error:</strong> An unexpected error occurred. Please try again.' +
                '</div>';
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-cogs"></i> Generate Seating Allocation';
        });
    });

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }
})();
</script>

</div><!-- /.main-content -->
</div><!-- /.dashboard-layout -->

<?php include '../../includes/footer.php'; ?>
