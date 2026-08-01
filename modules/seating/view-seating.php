<?php
require_once '../../config/config.php';
require_once '../../utils/helpers.php';
require_once '../../includes/session.php';
require_once '../../classes/Exam.php';
require_once '../../classes/SeatingAllocator.php';
require_once '../../classes/SeatMapRenderer.php';
require_once '../../classes/Database.php';

// Admin, Exam_Cell, and Faculty can view seating (Faculty gets read-only)
checkRole([ROLE_ADMIN, ROLE_EXAM_CELL, ROLE_FACULTY]);

$isReadOnly = ($_SESSION['role'] === ROLE_FACULTY);

$examModel = new Exam();
$seatingAllocator = new SeatingAllocator();
$seatMapRenderer = new SeatMapRenderer();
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

// Get rooms that have allocations for this exam
$rooms = $db->fetchAll(
    "SELECT DISTINCT r.room_id, r.room_no, r.building, r.capacity, r.layout_configured
     FROM rooms r
     JOIN seating_allocation sa ON r.room_id = sa.room_id
     WHERE sa.exam_id = ?
     ORDER BY r.room_no ASC",
    [$examId]
);

// Determine selected room (default to first room)
$selectedRoomId = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;
if (!$selectedRoomId && !empty($rooms)) {
    $selectedRoomId = (int) $rooms[0]['room_id'];
}

// Get room-wise allocation for the table view fallback
$roomWiseAllocation = $seatingAllocator->getRoomWiseAllocation($examId);

// Render the visual seat map for the selected room
$seatMapHtml = '';
$selectedRoom = null;
if ($selectedRoomId) {
    foreach ($rooms as $r) {
        if ((int)$r['room_id'] === $selectedRoomId) {
            $selectedRoom = $r;
            break;
        }
    }
    if ($selectedRoom) {
        $seatMapHtml = $seatMapRenderer->renderRoomMap($selectedRoomId, $examId);
    }
}

$pageTitle = 'View Seating Allocation';
$extra_css = '<link rel="stylesheet" href="' . BASE_URL . 'assets/css/seating.css">';
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="dashboard-layout">
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Seating Allocation</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Seating</a> / 
                <span>View Allocation</span>
            </div>
        </div>

        <!-- Exam Details Card -->
        <div class="card">
            <div class="card-header">
                <h3>Exam Details</h3>
                <div class="card-actions">
                    <a href="print-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-primary" target="_blank">
                        <i class="fas fa-print"></i> Print Seating Plan
                    </a>
                    <?php if (!$isReadOnly): ?>
                    <a href="edit-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-warning">
                        <i class="fas fa-edit"></i> Edit Allocation
                    </a>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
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

        <?php if (empty($roomWiseAllocation)): ?>
            <div class="alert alert-warning">
                No seating allocation found for this exam.
            </div>
        <?php else: ?>

        <!-- View Toggle -->
        <div class="card">
            <div class="card-body" style="padding: 12px 20px;">
                <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                    <strong>View:</strong>
                    <button class="btn btn-sm btn-primary" id="btn-visual" onclick="switchView('visual')">
                        <i class="fas fa-th"></i> Visual Seat Map
                    </button>
                    <button class="btn btn-sm btn-secondary" id="btn-table" onclick="switchView('table')">
                        <i class="fas fa-table"></i> Table View
                    </button>
                </div>
            </div>
        </div>

        <!-- Visual Seat Map View -->
        <div id="view-visual">
            <div class="card">
                <div class="card-header">
                    <h3>Visual Seat Map</h3>
                    <?php if (count($rooms) > 1): ?>
                    <div class="card-actions">
                        <select id="room-selector" class="form-control" style="width:auto;" onchange="loadRoomMap(this.value)">
                            <option value="">-- Select Room --</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo $room['room_id']; ?>"
                                    <?php echo ($room['room_id'] == $selectedRoomId) ? 'selected' : ''; ?>>
                                    Room <?php echo htmlspecialchars($room['room_no']); ?>
                                    (<?php echo htmlspecialchars($room['building']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($selectedRoom): ?>
                        <div style="margin-bottom:12px;">
                            <strong>Room <?php echo htmlspecialchars($selectedRoom['room_no']); ?></strong>
                            — <?php echo htmlspecialchars($selectedRoom['building']); ?>
                            <span class="badge badge-info" style="margin-left:8px;">
                                Capacity: <?php echo (int)$selectedRoom['capacity']; ?>
                            </span>
                            <?php if (!$selectedRoom['layout_configured']): ?>
                                <span class="badge badge-warning" style="margin-left:4px;">Layout not configured</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Seat map rendered server-side -->
                    <div id="seat-map-container">
                        <?php echo $seatMapHtml; ?>
                    </div>

                    <!-- Legend -->
                    <div class="seat-legend" style="display:flex; gap:20px; margin-top:16px; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:6px;">
                            <div class="seat-block occupied" style="width:40px;height:30px;min-height:0;pointer-events:none;"></div>
                            <span>Occupied</span>
                        </div>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <div class="seat-block vacant" style="width:40px;height:30px;min-height:0;pointer-events:none;"></div>
                            <span>Vacant</span>
                        </div>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <div class="seat-block selected" style="width:40px;height:30px;min-height:0;pointer-events:none;"></div>
                            <span>Selected</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Info Panel (shown on seat click) -->
            <div id="seat-info-panel" class="card" style="display:none;">
                <div class="card-header">
                    <h3>Seat Details</h3>
                    <div class="card-actions">
                        <button class="btn btn-sm btn-secondary" onclick="closeSeatPanel()">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                </div>
                <div class="card-body" id="seat-info-content"></div>
            </div>
        </div>

        <!-- Table View (fallback) -->
        <div id="view-table" style="display:none;">
            <?php foreach ($roomWiseAllocation as $roomNo => $roomData): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            Room <?php echo htmlspecialchars($roomNo); ?> - <?php echo htmlspecialchars($roomData['building']); ?>
                            <span class="badge badge-info">
                                <?php echo count($roomData['students']); ?> / <?php echo $roomData['capacity']; ?> students
                            </span>
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>S.No</th>
                                        <th>Seat</th>
                                        <th>Roll No</th>
                                        <th>Student Name</th>
                                        <th>Branch</th>
                                        <th>Semester</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $sno = 1;
                                    foreach ($roomData['students'] as $student): 
                                    ?>
                                        <tr>
                                            <td><?php echo $sno++; ?></td>
                                            <td><?php echo htmlspecialchars($student['seat_identifier'] ?? '—'); ?></td>
                                            <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                            <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                            <td><?php echo htmlspecialchars($student['branch']); ?></td>
                                            <td><?php echo htmlspecialchars($student['semester']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php endif; ?>
    </div>
</div>

<!-- Tooltip element -->
<div id="seat-tooltip" style="
    display:none;
    position:fixed;
    background:#333;
    color:#fff;
    padding:6px 10px;
    border-radius:4px;
    font-size:12px;
    pointer-events:none;
    z-index:9999;
    max-width:200px;
    line-height:1.4;
"></div>

<script>
(function () {
    var examId = <?php echo $examId; ?>;
    var currentView = 'visual';
    var selectedSeat = null;
    var tooltip = document.getElementById('seat-tooltip');

    // ── View toggle ──────────────────────────────────────────────────────────
    window.switchView = function (view) {
        currentView = view;
        document.getElementById('view-visual').style.display = (view === 'visual') ? '' : 'none';
        document.getElementById('view-table').style.display  = (view === 'table')  ? '' : 'none';
        document.getElementById('btn-visual').className = 'btn btn-sm ' + (view === 'visual' ? 'btn-primary' : 'btn-secondary');
        document.getElementById('btn-table').className  = 'btn btn-sm ' + (view === 'table'  ? 'btn-primary' : 'btn-secondary');
    };

    // ── Room selector ─────────────────────────────────────────────────────────
    window.loadRoomMap = function (roomId) {
        if (!roomId) return;
        var url = 'view-seating.php?exam_id=' + examId + '&room_id=' + roomId;
        window.location.href = url;
    };

    // ── Seat interaction ──────────────────────────────────────────────────────
    function bindSeatEvents() {
        var seats = document.querySelectorAll('#seat-map-container .seat-block');
        seats.forEach(function (seat) {
            seat.addEventListener('click', onSeatClick);
            seat.addEventListener('mouseenter', onSeatHover);
            seat.addEventListener('mouseleave', onSeatLeave);
            seat.addEventListener('mousemove', onSeatMove);
        });
    }

    function onSeatClick(e) {
        var seat = e.currentTarget;
        var seatId = seat.getAttribute('data-seat-id');
        var isOccupied = seat.classList.contains('occupied');

        // Deselect previous
        if (selectedSeat && selectedSeat !== seat) {
            selectedSeat.classList.remove('selected');
        }

        // Toggle selection
        if (selectedSeat === seat) {
            seat.classList.remove('selected');
            selectedSeat = null;
            closeSeatPanel();
            return;
        }

        seat.classList.add('selected');
        selectedSeat = seat;

        if (isOccupied) {
            showStudentInfo(seat, seatId);
        } else {
            showVacantInfo(seat, seatId);
        }
    }

    function showStudentInfo(seat, seatId) {
        var allocationId = seat.getAttribute('data-allocation-id') || '';
        var studentId    = seat.getAttribute('data-student-id') || '';
        var infoEl       = seat.querySelector('.seat-info');
        var infoText     = infoEl ? infoEl.innerText.trim() : '';

        var html = '<table class="table table-sm" style="margin:0;">'
            + '<tr><th>Seat</th><td>' + escHtml(seatId) + '</td></tr>'
            + '<tr><th>Student</th><td>' + escHtml(infoText.replace('\n', ' — ')) + '</td></tr>';
        if (allocationId) {
            html += '<tr><th>Allocation ID</th><td>' + escHtml(allocationId) + '</td></tr>';
        }
        html += '</table>';

        document.getElementById('seat-info-content').innerHTML = html;
        document.getElementById('seat-info-panel').style.display = '';
    }

    function showVacantInfo(seat, seatId) {
        var html = '<table class="table table-sm" style="margin:0;">'
            + '<tr><th>Seat</th><td>' + escHtml(seatId) + '</td></tr>'
            + '<tr><th>Status</th><td><span class="badge badge-secondary">Vacant</span></td></tr>'
            + '</table>';

        document.getElementById('seat-info-content').innerHTML = html;
        document.getElementById('seat-info-panel').style.display = '';
    }

    window.closeSeatPanel = function () {
        document.getElementById('seat-info-panel').style.display = 'none';
        if (selectedSeat) {
            selectedSeat.classList.remove('selected');
            selectedSeat = null;
        }
    };

    // ── Tooltip ───────────────────────────────────────────────────────────────
    function onSeatHover(e) {
        var seat = e.currentTarget;
        var seatId = seat.getAttribute('data-seat-id') || '';
        var allocationId = seat.getAttribute('data-allocation-id');

        var content = '<strong>' + escHtml(seatId) + '</strong><br>';

        if (allocationId) {
            // Occupied seat: parse roll_no and name from the .seat-info element
            var infoEl = seat.querySelector('.seat-info');
            if (infoEl) {
                // seat-info HTML is "{rollNo}<br>{studentName}" — split on <br>
                var parts = infoEl.innerHTML.split(/<br\s*\/?>/i);
                var rollNo = parts[0] ? parts[0].trim() : '';
                var name   = parts[1] ? parts[1].trim() : '';
                if (rollNo) content += escHtml(rollNo);
                if (name)   content += '<br>' + escHtml(name);
            }
        } else {
            content += 'Vacant';
        }

        tooltip.innerHTML = content;
        tooltip.style.display = 'block';
        positionTooltip(e);
    }

    function onSeatMove(e) {
        positionTooltip(e);
    }

    function onSeatLeave() {
        tooltip.style.display = 'none';
    }

    function positionTooltip(e) {
        var x = e.clientX + 12;
        var y = e.clientY + 12;
        // Keep within viewport
        if (x + 210 > window.innerWidth)  x = e.clientX - 220;
        if (y + 60  > window.innerHeight) y = e.clientY - 70;
        tooltip.style.left = x + 'px';
        tooltip.style.top  = y + 'px';
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ── Init ──────────────────────────────────────────────────────────────────
    bindSeatEvents();
}());
</script>

</div><!-- /.main-content -->
</div><!-- /.dashboard-layout -->

<?php include '../../includes/footer.php'; ?>
