<?php
require_once '../../config/config.php';
require_once '../../utils/helpers.php';
require_once '../../includes/session.php';
require_once '../../classes/Exam.php';
require_once '../../classes/SeatingAllocator.php';
require_once '../../classes/SeatMapRenderer.php';
require_once '../../classes/Room.php';
require_once '../../classes/Database.php';

// Admin or Exam_Cell only
checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

$examModel        = new Exam();
$seatingAllocator = new SeatingAllocator();
$seatMapRenderer  = new SeatMapRenderer();
$roomModel        = new Room();
$db               = new Database();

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

// Handle regenerate form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'regenerate') {
    $studentFilters = [
        'branch'   => $exam['branch'],
        'semester' => $exam['semester'],
    ];
    $result = $seatingAllocator->allocateSeating($examId, $studentFilters);
    if ($result['success']) {
        $_SESSION['success'] = 'Seating allocation regenerated successfully';
        redirect('view-seating.php?exam_id=' . $examId);
    } else {
        $_SESSION['error'] = $result['message'];
    }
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

// Determine selected room
$selectedRoomId = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;
if (!$selectedRoomId && !empty($rooms)) {
    $selectedRoomId = (int) $rooms[0]['room_id'];
}

// Render seat map for selected room
$seatMapHtml  = '';
$selectedRoom = null;
if ($selectedRoomId) {
    foreach ($rooms as $r) {
        if ((int) $r['room_id'] === $selectedRoomId) {
            $selectedRoom = $r;
            break;
        }
    }
    if ($selectedRoom) {
        $seatMapHtml = $seatMapRenderer->renderRoomMap($selectedRoomId, $examId);
    }
}

// Fetch available (vacant) seats for the selected room
$availableSeats = [];
if ($selectedRoomId) {
    $availableSeats = $db->fetchAll(
        "SELECT sp.seat_position_id, sp.seat_identifier
         FROM seat_positions sp
         WHERE sp.room_id = ?
           AND sp.seat_position_id NOT IN (
               SELECT seat_position_id FROM seating_allocation
               WHERE exam_id = ? AND room_id = ? AND seat_position_id IS NOT NULL
           )
         ORDER BY sp.row_label ASC, sp.column_number ASC",
        [$selectedRoomId, $examId, $selectedRoomId]
    );
}

$pageTitle = 'Edit Seating Allocation';
$extra_css = '<link rel="stylesheet" href="' . BASE_URL . 'assets/css/seating.css">';
$extra_js  = '<script src="' . BASE_URL . 'assets/js/seating-allocation.js"></script>';
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="dashboard-layout">
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Edit Seating Allocation</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> /
                <a href="index.php">Seating</a> /
                <span>Edit</span>
            </div>
        </div>

        <!-- Flash messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success" id="flash-success">
                <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger" id="flash-error">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- AJAX result banner (hidden by default) -->
        <div id="ajax-message" style="display:none;" class="alert"></div>

        <!-- Exam header card -->
        <div class="card">
            <div class="card-header">
                <h3>Exam: <?php echo htmlspecialchars($exam['exam_name']); ?></h3>
                <div class="card-actions">
                    <form method="POST" action="" style="display:inline;"
                          onsubmit="return confirm('Regenerate the entire seating allocation? This will clear all current allocations.');">
                        <input type="hidden" name="action" value="regenerate">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-sync"></i> Regenerate All
                        </button>
                    </form>
                    <a href="view-seating.php?exam_id=<?php echo $examId; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to View
                    </a>
                </div>
            </div>
        </div>

        <?php if (empty($rooms)): ?>
            <div class="alert alert-warning">No seating allocation found for this exam.</div>
        <?php else: ?>

        <!-- Toolbar: room selector + swap mode toggle -->
        <div class="card">
            <div class="card-body" style="padding:12px 20px;">
                <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                    <?php if (count($rooms) > 1): ?>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <label for="room-selector" style="margin:0; font-weight:600;">Room:</label>
                        <select id="room-selector" class="form-control" style="width:auto;"
                                onchange="window.location.href='edit-seating.php?exam_id=<?php echo $examId; ?>&room_id='+this.value">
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

                    <button id="btn-swap-mode" class="btn btn-info" onclick="toggleSwapMode()">
                        <i class="fas fa-exchange-alt"></i> Swap Mode: OFF
                    </button>

                    <span id="swap-hint" style="display:none; color:#555; font-size:13px;">
                        Click two occupied seats to swap them.
                    </span>
                </div>
            </div>
        </div>

        <!-- Seat map -->
        <div class="card">
            <div class="card-header">
                <h3>Visual Seat Map</h3>
                <?php if ($selectedRoom): ?>
                <span style="font-size:14px; color:#666; margin-left:8px;">
                    Room <?php echo htmlspecialchars($selectedRoom['room_no']); ?>
                    — <?php echo htmlspecialchars($selectedRoom['building']); ?>
                    <span class="badge badge-info" style="margin-left:6px;">
                        Capacity: <?php echo (int) $selectedRoom['capacity']; ?>
                    </span>
                </span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div id="seat-map-container">
                    <?php echo $seatMapHtml; ?>
                </div>

                <!-- Legend -->
                <div style="display:flex; gap:20px; margin-top:16px; flex-wrap:wrap; align-items:center;">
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
                        <span>Selected for swap</span>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
</div>

<!-- ── Move Modal ──────────────────────────────────────────────────────────── -->
<div id="move-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:8px; padding:24px; width:380px; max-width:95vw; box-shadow:0 4px 20px rgba(0,0,0,.3);">
        <h4 style="margin:0 0 16px;">Move Student</h4>
        <p id="move-student-info" style="margin-bottom:12px; color:#555;"></p>

        <label style="font-weight:600;">Target Seat:</label>
        <select id="move-target-seat" class="form-control" style="margin-bottom:16px;">
            <?php foreach ($availableSeats as $seat): ?>
                <option value="<?php echo htmlspecialchars($seat['seat_identifier']); ?>">
                    <?php echo htmlspecialchars($seat['seat_identifier']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <?php if (count($rooms) > 1): ?>
        <label style="font-weight:600;">Target Room (optional):</label>
        <select id="move-target-room" class="form-control" style="margin-bottom:16px;">
            <option value="0">Same room</option>
            <?php foreach ($rooms as $room): ?>
                <option value="<?php echo $room['room_id']; ?>"
                    <?php echo ($room['room_id'] == $selectedRoomId) ? 'selected' : ''; ?>>
                    Room <?php echo htmlspecialchars($room['room_no']); ?>
                    (<?php echo htmlspecialchars($room['building']); ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php else: ?>
        <input type="hidden" id="move-target-room" value="0">
        <?php endif; ?>

        <div style="display:flex; gap:8px; justify-content:flex-end;">
            <button class="btn btn-secondary" onclick="closeMoveModal()">Cancel</button>
            <button class="btn btn-primary" onclick="confirmMove()">
                <i class="fas fa-arrow-right"></i> Move
            </button>
        </div>
    </div>
</div>

<!-- ── Swap Confirmation Modal ─────────────────────────────────────────────── -->
<div id="swap-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:8px; padding:24px; width:400px; max-width:95vw; box-shadow:0 4px 20px rgba(0,0,0,.3);">
        <h4 style="margin:0 0 16px;">Confirm Seat Swap</h4>
        <p id="swap-info" style="margin-bottom:20px; color:#555;"></p>
        <div style="display:flex; gap:8px; justify-content:flex-end;">
            <button class="btn btn-secondary" onclick="closeSwapModal()">Cancel</button>
            <button class="btn btn-warning" onclick="confirmSwap()">
                <i class="fas fa-exchange-alt"></i> Swap
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    var examId        = <?php echo $examId; ?>;
    var selectedRoomId = <?php echo $selectedRoomId ?: 0; ?>;
    var baseUrl       = '<?php echo BASE_URL; ?>';

    // ── State ─────────────────────────────────────────────────────────────────
    var swapMode      = false;
    var swapQueue     = [];   // [{allocationId, seatId, el}]
    var moveAllocId   = 0;

    // ── Swap mode toggle ──────────────────────────────────────────────────────
    window.toggleSwapMode = function () {
        swapMode = !swapMode;
        swapQueue = [];
        document.querySelectorAll('#seat-map-container .seat-block.selected')
            .forEach(function (el) { el.classList.remove('selected'); });

        var btn  = document.getElementById('btn-swap-mode');
        var hint = document.getElementById('swap-hint');
        if (swapMode) {
            btn.textContent = ' Swap Mode: ON';
            btn.innerHTML   = '<i class="fas fa-exchange-alt"></i> Swap Mode: ON';
            btn.className   = 'btn btn-warning';
            hint.style.display = '';
        } else {
            btn.innerHTML   = '<i class="fas fa-exchange-alt"></i> Swap Mode: OFF';
            btn.className   = 'btn btn-info';
            hint.style.display = 'none';
        }
    };

    // ── Seat click handler ────────────────────────────────────────────────────
    function onSeatClick(e) {
        var seat       = e.currentTarget;
        var isOccupied = seat.classList.contains('occupied');
        var allocId    = parseInt(seat.getAttribute('data-allocation-id') || '0', 10);
        var seatId     = seat.getAttribute('data-seat-id') || '';

        if (swapMode) {
            if (!isOccupied) return; // only occupied seats can be swapped
            handleSwapClick(seat, allocId, seatId);
        } else {
            if (!isOccupied) return;
            openMoveModal(seat, allocId, seatId);
        }
    }

    // ── Swap logic ────────────────────────────────────────────────────────────
    function handleSwapClick(seat, allocId, seatId) {
        // Already in queue? deselect
        var idx = swapQueue.findIndex(function (s) { return s.allocationId === allocId; });
        if (idx !== -1) {
            seat.classList.remove('selected');
            swapQueue.splice(idx, 1);
            return;
        }

        seat.classList.add('selected');
        swapQueue.push({ allocationId: allocId, seatId: seatId, el: seat });

        if (swapQueue.length === 2) {
            showSwapConfirmation();
        }
    }

    function showSwapConfirmation() {
        var s1 = swapQueue[0];
        var s2 = swapQueue[1];
        var info = document.getElementById('swap-info');
        info.innerHTML =
            'Swap <strong>' + escHtml(s1.seatId) + '</strong> with <strong>' + escHtml(s2.seatId) + '</strong>?<br>' +
            '<small style="color:#888;">Allocation IDs: ' + s1.allocationId + ' ↔ ' + s2.allocationId + '</small>';
        showModal('swap-modal');
    }

    window.confirmSwap = function () {
        if (swapQueue.length < 2) return;
        var s1 = swapQueue[0];
        var s2 = swapQueue[1];
        closeSwapModal();

        fetch(baseUrl + 'api/seating/swap-seats.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ allocation_id_1: s1.allocationId, allocation_id_2: s2.allocationId })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            showAjaxMessage(data.success, data.message);
            if (data.success) {
                setTimeout(function () { window.location.reload(); }, 1200);
            }
        })
        .catch(function () {
            showAjaxMessage(false, 'Network error. Please try again.');
        });
    };

    window.closeSwapModal = function () {
        closeModal('swap-modal');
        swapQueue.forEach(function (s) { s.el.classList.remove('selected'); });
        swapQueue = [];
    };

    // ── Move logic ────────────────────────────────────────────────────────────
    function openMoveModal(seat, allocId, seatId) {
        moveAllocId = allocId;
        var infoEl  = seat.querySelector('.seat-info');
        var infoTxt = infoEl ? infoEl.innerText.trim().replace(/\n/g, ' — ') : '';
        document.getElementById('move-student-info').textContent =
            'Moving: ' + seatId + ' — ' + infoTxt;
        showModal('move-modal');
    }

    window.confirmMove = function () {
        if (!moveAllocId) return;
        var targetSeat = document.getElementById('move-target-seat').value;
        var targetRoom = parseInt(document.getElementById('move-target-room').value || '0', 10);

        if (!targetSeat) {
            showAjaxMessage(false, 'Please select a target seat.');
            return;
        }

        if (!confirm('Move student to seat ' + targetSeat + '?')) return;

        closeMoveModal();

        fetch(baseUrl + 'api/seating/move-seat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                allocation_id:    moveAllocId,
                new_seat_position: targetSeat,
                new_room_id:      targetRoom
            })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                showAjaxMessage(data.success, data.message);
                setTimeout(function () { window.location.reload(); }, 1200);
            } else {
                showMoveSeatError(
                    data.message,
                    moveAllocId,
                    data.occupying_allocation_id || 0,
                    function (id1, id2) {
                        // "Swap instead" — pre-load swap queue and show confirmation
                        swapQueue = [];
                        document.querySelectorAll('#seat-map-container .seat-block.selected')
                            .forEach(function (el) { el.classList.remove('selected'); });

                        var seat1 = document.querySelector('[data-allocation-id="' + id1 + '"]');
                        var seat2 = document.querySelector('[data-allocation-id="' + id2 + '"]');
                        if (seat1 && seat2) {
                            seat1.classList.add('selected');
                            seat2.classList.add('selected');
                            swapQueue.push({ allocationId: id1, seatId: seat1.getAttribute('data-seat-id') || '', el: seat1 });
                            swapQueue.push({ allocationId: id2, seatId: seat2.getAttribute('data-seat-id') || '', el: seat2 });
                            showSwapConfirmation();
                        } else {
                            // Fallback: enable swap mode so user can pick seats manually
                            if (!swapMode) toggleSwapMode();
                            showAjaxMessage(false, 'Please select the two seats to swap using Swap Mode.');
                        }
                    },
                    showAjaxMessage
                );
            }
        })
        .catch(function () {
            showAjaxMessage(false, 'Network error. Please try again.');
        });
    };

    window.closeMoveModal = function () {
        closeModal('move-modal');
        moveAllocId = 0;
    };

    // ── Modal helpers ─────────────────────────────────────────────────────────
    function showModal(id) {
        var el = document.getElementById(id);
        el.style.display = 'flex';
    }

    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }

    // Close modals on backdrop click
    ['move-modal', 'swap-modal'].forEach(function (id) {
        document.getElementById(id).addEventListener('click', function (e) {
            if (e.target === this) {
                if (id === 'swap-modal') closeSwapModal();
                else closeMoveModal();
            }
        });
    });

    // ── AJAX message banner ───────────────────────────────────────────────────
    function showAjaxMessage(success, message) {
        var el = document.getElementById('ajax-message');
        el.className = 'alert ' + (success ? 'alert-success' : 'alert-danger');
        el.innerHTML = message;
        el.style.display = '';
        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        if (success) {
            setTimeout(function () { el.style.display = 'none'; }, 4000);
        }
    }

    // ── Bind seat events ──────────────────────────────────────────────────────
    function bindSeatEvents() {
        document.querySelectorAll('#seat-map-container .seat-block').forEach(function (seat) {
            seat.style.cursor = seat.classList.contains('occupied') ? 'pointer' : 'default';
            seat.addEventListener('click', onSeatClick);
        });

        // Add "Move" button overlay to each occupied seat
        document.querySelectorAll('#seat-map-container .seat-block.occupied').forEach(function (seat) {
            var btn = document.createElement('button');
            btn.className   = 'btn btn-xs btn-primary';
            btn.title       = 'Move this student';
            btn.style.cssText = 'font-size:10px; padding:2px 5px; margin-top:4px; display:block; width:100%;';
            btn.innerHTML   = '<i class="fas fa-arrows-alt"></i> Move';
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (swapMode) return; // ignore in swap mode
                var allocId = parseInt(seat.getAttribute('data-allocation-id') || '0', 10);
                var seatId  = seat.getAttribute('data-seat-id') || '';
                openMoveModal(seat, allocId, seatId);
            });
            seat.appendChild(btn);
        });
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
