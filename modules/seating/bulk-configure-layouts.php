<?php
/**
 * Bulk Layout Configuration
 *
 * Lists all rooms without configured layouts and allows an admin to set
 * rows/columns for each room in a single form submission.
 * Calls RoomLayoutManager::configureLayout() per room.
 * Does NOT touch seating_allocation — legacy data is preserved.
 *
 * Access: Admin / Exam_Cell only.
 * Requirements: 17.4, 17.5
 */

require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';
require_once '../../classes/RoomLayoutManager.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

$layoutManager = new RoomLayoutManager();
$db = new Database();

// ── Fetch unconfigured rooms ─────────────────────────────────────────────────
function getUnconfiguredRooms(Database $db): array
{
    return $db->fetchAll(
        "SELECT
             r.room_id,
             r.room_no,
             r.building,
             r.capacity,
             r.room_rows,
             r.room_columns,
             COUNT(sa.allocation_id) AS legacy_count
         FROM rooms r
         LEFT JOIN seating_allocation sa
             ON sa.room_id = r.room_id
             AND sa.seat_position_id IS NULL
         WHERE r.layout_configured = 0
            OR r.layout_configured IS NULL
         GROUP BY r.room_id, r.room_no, r.building, r.capacity, r.room_rows, r.room_columns
         ORDER BY r.room_no ASC"
    );
}

$results   = [];   // per-room outcome after form submission
$submitted = false;

// ── Handle POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = true;
    $roomIds = isset($_POST['room_ids']) && is_array($_POST['room_ids'])
        ? array_map('intval', $_POST['room_ids'])
        : [];

    foreach ($roomIds as $roomId) {
        if ($roomId <= 0) {
            continue;
        }

        $rows    = isset($_POST["rows_$roomId"])    ? intval($_POST["rows_$roomId"])    : 0;
        $columns = isset($_POST["columns_$roomId"]) ? intval($_POST["columns_$roomId"]) : 0;

        if ($rows <= 0 || $columns <= 0) {
            $results[$roomId] = [
                'success' => false,
                'message' => 'Rows and columns must be positive integers.',
            ];
            continue;
        }

        // configureLayout() validates dimensions vs capacity and generates seat positions.
        // It does NOT touch seating_allocation, so legacy data is preserved.
        $ok = $layoutManager->configureLayout($roomId, $rows, $columns);

        if ($ok) {
            $results[$roomId] = [
                'success' => true,
                'message' => "Layout configured: {$rows} rows × {$columns} columns.",
            ];
        } else {
            // Fetch capacity to give a helpful error
            $room = $db->fetchOne("SELECT capacity FROM rooms WHERE room_id = ?", [$roomId]);
            $cap  = $room ? (int)$room['capacity'] : '?';
            $results[$roomId] = [
                'success' => false,
                'message' => "Failed. Ensure rows × columns = capacity ({$cap}), and rows/columns are 1–50.",
            ];
        }
    }
}

// Reload unconfigured rooms (after processing some may now be configured)
$unconfiguredRooms = getUnconfiguredRooms($db);

$page_title = 'Bulk Configure Room Layouts';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <h1>Bulk Configure Room Layouts</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> /
                <a href="index.php">Seating</a> /
                <span>Bulk Configure Layouts</span>
            </div>
        </div>

        <!-- Post-submission results -->
        <?php if ($submitted && !empty($results)): ?>
            <div class="card" style="margin-bottom:1.5rem;">
                <div class="card-header"><h3>Configuration Results</h3></div>
                <div class="card-body">
                    <?php foreach ($results as $roomId => $res): ?>
                        <div class="alert <?php echo $res['success'] ? 'alert-success' : 'alert-error'; ?>"
                             style="margin-bottom:.5rem;">
                            <strong>Room ID <?php echo (int)$roomId; ?>:</strong>
                            <?php echo htmlspecialchars($res['message']); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($unconfiguredRooms)): ?>
            <!-- All rooms configured -->
            <div class="card">
                <div class="card-body">
                    <div class="alert alert-success">
                        All rooms have configured layouts. No action required.
                    </div>
                    <a href="index.php" class="btn btn-primary">Back to Seating</a>
                </div>
            </div>
        <?php else: ?>
            <!-- Info banner -->
            <div class="alert alert-warning" style="margin-bottom:1.5rem;">
                <strong>Note:</strong>
                <?php echo count($unconfiguredRooms); ?> room(s) still need layout configuration.
                Existing allocation data is <strong>never deleted</strong> by this operation.
                Rows &times; Columns must equal each room's capacity.
            </div>

            <!-- Bulk form -->
            <form method="POST" action="" id="bulk-form">
                <?php foreach ($unconfiguredRooms as $room): ?>
                    <?php
                    $rid      = (int)$room['room_id'];
                    $cap      = (int)$room['capacity'];
                    $prevRows = !empty($room['room_rows'])    ? (int)$room['room_rows']    : '';
                    $prevCols = !empty($room['room_columns']) ? (int)$room['room_columns'] : '';
                    $legacy   = (int)$room['legacy_count'];
                    ?>
                    <input type="hidden" name="room_ids[]" value="<?php echo $rid; ?>">

                    <div class="card" style="margin-bottom:1rem;" id="room-card-<?php echo $rid; ?>">
                        <div class="card-header">
                            <h3>
                                Room <?php echo htmlspecialchars($room['room_no']); ?>
                                <?php if ($room['building']): ?>
                                    &mdash; <?php echo htmlspecialchars($room['building']); ?>
                                <?php endif; ?>
                            </h3>
                            <span style="font-size:.875rem; color:#6b7280;">
                                Capacity: <strong><?php echo $cap; ?></strong>
                                <?php if ($legacy > 0): ?>
                                    &nbsp;|&nbsp;
                                    <span style="color:#d97706;">
                                        <?php echo $legacy; ?> legacy allocation(s) — will be preserved
                                    </span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <div style="display:flex; gap:1.5rem; flex-wrap:wrap; align-items:flex-end;">
                                <div class="form-group" style="margin:0;">
                                    <label for="rows_<?php echo $rid; ?>">Rows (1–50)</label>
                                    <input type="number"
                                           id="rows_<?php echo $rid; ?>"
                                           name="rows_<?php echo $rid; ?>"
                                           class="form-control dim-input"
                                           data-room="<?php echo $rid; ?>"
                                           data-capacity="<?php echo $cap; ?>"
                                           min="1" max="50"
                                           value="<?php echo $prevRows; ?>"
                                           placeholder="Rows"
                                           style="width:100px;">
                                </div>
                                <div class="form-group" style="margin:0;">
                                    <label for="columns_<?php echo $rid; ?>">Columns (1–50)</label>
                                    <input type="number"
                                           id="columns_<?php echo $rid; ?>"
                                           name="columns_<?php echo $rid; ?>"
                                           class="form-control dim-input"
                                           data-room="<?php echo $rid; ?>"
                                           data-capacity="<?php echo $cap; ?>"
                                           min="1" max="50"
                                           value="<?php echo $prevCols; ?>"
                                           placeholder="Columns"
                                           style="width:100px;">
                                </div>
                                <div style="padding-bottom:.25rem;">
                                    <span id="calc-<?php echo $rid; ?>" style="font-size:.875rem; color:#6b7280;">
                                        &mdash;
                                    </span>
                                </div>
                            </div>

                            <!-- Capacity suggestions -->
                            <div id="suggestions-<?php echo $rid; ?>"
                                 style="display:none; margin-top:.5rem; font-size:.8rem; color:#4f46e5;">
                                <strong>Valid combinations for <?php echo $cap; ?>:</strong>
                                <span id="suggestions-list-<?php echo $rid; ?>"></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div style="margin-top:1.5rem; display:flex; gap:1rem;">
                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        Configure All Listed Rooms
                    </button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    // Build suggestions for a given capacity
    function getSuggestions(cap) {
        var combos = [];
        for (var r = 1; r <= 50; r++) {
            if (cap % r === 0) {
                var c = cap / r;
                if (c >= 1 && c <= 50) combos.push(r + '\u00d7' + c);
            }
        }
        return combos.slice(0, 8).join(', ');
    }

    function updateCalc(roomId, capacity) {
        var rows = parseInt(document.getElementById('rows_' + roomId).value) || 0;
        var cols = parseInt(document.getElementById('columns_' + roomId).value) || 0;
        var product = rows * cols;
        var calcEl  = document.getElementById('calc-' + roomId);
        var sugEl   = document.getElementById('suggestions-' + roomId);
        var sugList = document.getElementById('suggestions-list-' + roomId);

        if (rows > 0 && cols > 0) {
            if (product === capacity) {
                calcEl.style.color = '#059669';
                calcEl.textContent = rows + ' \u00d7 ' + cols + ' = ' + product + ' \u2713';
                sugEl.style.display = 'none';
            } else {
                calcEl.style.color = '#dc2626';
                calcEl.textContent = rows + ' \u00d7 ' + cols + ' = ' + product + ' (need ' + capacity + ')';
                sugList.textContent = getSuggestions(capacity);
                sugEl.style.display = 'block';
            }
        } else {
            calcEl.style.color = '#6b7280';
            calcEl.textContent = '\u2014';
            sugEl.style.display = 'none';
        }
    }

    // Attach listeners to all dimension inputs
    var inputs = document.querySelectorAll('.dim-input');
    inputs.forEach(function (input) {
        var roomId   = input.dataset.room;
        var capacity = parseInt(input.dataset.capacity);
        input.addEventListener('input', function () { updateCalc(roomId, capacity); });
        // Trigger on load for pre-filled values
        updateCalc(roomId, capacity);
    });

    // Client-side validation before submit
    document.getElementById('bulk-form') && document.getElementById('bulk-form').addEventListener('submit', function (e) {
        var invalid = [];
        inputs.forEach(function (input) {
            var roomId   = input.dataset.room;
            var capacity = parseInt(input.dataset.capacity);
            var rows = parseInt(document.getElementById('rows_' + roomId).value) || 0;
            var cols = parseInt(document.getElementById('columns_' + roomId).value) || 0;
            if (rows > 0 && cols > 0 && rows * cols !== capacity) {
                invalid.push('Room ' + roomId);
            }
        });
        // Deduplicate
        invalid = invalid.filter(function (v, i, a) { return a.indexOf(v) === i; });
        if (invalid.length > 0) {
            e.preventDefault();
            alert('Dimension mismatch for: ' + invalid.join(', ') + '.\nRows \u00d7 Columns must equal room capacity.');
        }
    });
})();
</script>

<?php require_once '../../includes/footer.php'; ?>
