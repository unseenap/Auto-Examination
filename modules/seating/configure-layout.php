<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Room.php';
require_once '../../classes/RoomLayoutManager.php';

// Auth check: Admin or Exam_Cell only
checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

$roomModel = new Room();
$layoutManager = new RoomLayoutManager();

// Get and validate room_id from GET
$roomId = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;

if (!$roomId) {
    $_SESSION['error'] = 'Invalid room ID';
    redirect('index.php');
}

$room = $roomModel->getById($roomId);

if (!$room) {
    $_SESSION['error'] = 'Room not found';
    redirect('index.php');
}

$pageTitle = 'Configure Room Layout';
include '../../includes/header.php';
include '../../includes/navbar.php';
?>

<div class="dashboard-layout">
<?php include '../../includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Configure Room Layout</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> /
                <a href="index.php">Seating</a> /
                <span>Configure Layout</span>
            </div>
        </div>

        <div id="message-container"></div>

        <!-- Current Layout Info -->
        <div class="card">
            <div class="card-header">
                <h3>Room Information</h3>
                <div class="card-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Seating
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Room Number:</label>
                        <span><?php echo htmlspecialchars($room['room_no']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Building:</label>
                        <span><?php echo htmlspecialchars($room['building']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Capacity:</label>
                        <span><?php echo htmlspecialchars($room['capacity']); ?> students</span>
                    </div>
                    <div class="detail-item">
                        <label>Layout Status:</label>
                        <span>
                            <?php if (!empty($room['layout_configured']) && $room['layout_configured']): ?>
                                <span class="badge badge-success">Configured</span>
                                (<?php echo htmlspecialchars($room['room_rows']); ?> rows &times;
                                 <?php echo htmlspecialchars($room['room_columns']); ?> columns)
                            <?php else: ?>
                                <span class="badge badge-warning">Not Configured</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Configure Layout Form -->
        <div class="card">
            <div class="card-header">
                <h3><?php echo (!empty($room['layout_configured']) && $room['layout_configured']) ? 'Reconfigure Layout' : 'Configure Layout'; ?></h3>
            </div>
            <div class="card-body">
                <?php if (!empty($room['layout_configured']) && $room['layout_configured']): ?>
                    <div class="alert alert-warning">
                        <strong>Warning:</strong> Reconfiguring the layout will clear all existing seat positions for this room.
                    </div>
                <?php endif; ?>

                <form id="layout-form">
                    <input type="hidden" name="room_id" value="<?php echo intval($room['room_id']); ?>">

                    <div class="form-group">
                        <label for="rows">Rows (1-50)</label>
                        <input type="number" id="rows" name="rows" class="form-control"
                               min="1" max="50" required
                               value="<?php echo (!empty($room['room_rows'])) ? intval($room['room_rows']) : ''; ?>"
                               placeholder="Enter number of rows">
                    </div>

                    <div class="form-group">
                        <label for="columns">Columns (1-50)</label>
                        <input type="number" id="columns" name="columns" class="form-control"
                               min="1" max="50" required
                               value="<?php echo (!empty($room['room_columns'])) ? intval($room['room_columns']) : ''; ?>"
                               placeholder="Enter number of columns">
                    </div>

                    <div id="capacity-helper" class="form-text text-muted">
                        Rows &times; Columns = <span id="calc-result">0</span>
                        (Room capacity: <?php echo intval($room['capacity']); ?>)
                    </div>

                    <div id="capacity-warning" style="display:none; color:red;" class="form-text">
                        Dimensions must equal room capacity (<?php echo intval($room['capacity']); ?>)
                    </div>

                    <div id="capacity-suggestions" style="display:none;" class="form-text text-info">
                        <strong>Valid combinations for capacity <?php echo intval($room['capacity']); ?>:</strong>
                        <span id="suggestions-list"></span>
                    </div>

                    <div class="form-group" style="margin-top: 1rem;">
                        <button type="submit" id="submit-btn" class="btn btn-primary">
                            <i class="fas fa-save"></i> Configure Layout
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var roomCapacity = <?php echo intval($room['capacity']); ?>;

    function calcDimensions() {
        var rows = parseInt(document.getElementById('rows').value) || 0;
        var cols = parseInt(document.getElementById('columns').value) || 0;
        var product = rows * cols;

        document.getElementById('calc-result').textContent = product;

        var warning = document.getElementById('capacity-warning');
        var suggestions = document.getElementById('capacity-suggestions');

        if (rows > 0 && cols > 0) {
            if (product !== roomCapacity) {
                warning.style.display = 'block';
                showSuggestions(suggestions);
            } else {
                warning.style.display = 'none';
                suggestions.style.display = 'none';
            }
        } else {
            warning.style.display = 'none';
            suggestions.style.display = 'none';
        }
    }

    function showSuggestions(container) {
        var combos = [];
        for (var r = 1; r <= 50; r++) {
            if (roomCapacity % r === 0) {
                var c = roomCapacity / r;
                if (c >= 1 && c <= 50) {
                    combos.push(r + '&times;' + c);
                }
            }
        }
        if (combos.length > 0) {
            document.getElementById('suggestions-list').innerHTML = ' ' + combos.slice(0, 8).join(', ');
            container.style.display = 'block';
        }
    }

    document.getElementById('rows').addEventListener('input', calcDimensions);
    document.getElementById('columns').addEventListener('input', calcDimensions);

    // Trigger on load if values are pre-filled
    calcDimensions();

    document.getElementById('layout-form').addEventListener('submit', function (e) {
        e.preventDefault();

        var rows = parseInt(document.getElementById('rows').value) || 0;
        var cols = parseInt(document.getElementById('columns').value) || 0;

        if (rows * cols !== roomCapacity) {
            showMessage('error', 'Rows &times; Columns must equal room capacity (' + roomCapacity + ').');
            return;
        }

        var submitBtn = document.getElementById('submit-btn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Configuring...';

        var formData = new FormData(document.getElementById('layout-form'));
        var data = {};
        formData.forEach(function (value, key) { data[key] = value; });

        fetch('../../api/rooms/configure-layout.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (result.success) {
                showMessage('success', result.message || 'Layout configured successfully.');
            } else {
                showMessage('error', result.message || 'Failed to configure layout.');
            }
        })
        .catch(function () {
            showMessage('error', 'An unexpected error occurred. Please try again.');
        })
        .finally(function () {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Configure Layout';
        });
    });

    function showMessage(type, text) {
        var container = document.getElementById('message-container');
        var cls = type === 'success' ? 'alert-success' : 'alert-danger';
        container.innerHTML = '<div class="alert ' + cls + '">' + text + '</div>';
        container.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
})();
</script>

</div><!-- /.main-content -->
</div><!-- /.dashboard-layout -->

<?php include '../../includes/footer.php'; ?>
