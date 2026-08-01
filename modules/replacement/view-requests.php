<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';
require_once '../../classes/Replacement.php';

// Check authentication
checkAuth();

// Only admin and exam cell can view all requests
if (!in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    redirect('../../index.php');
}

$replacementModel = new Replacement();

// Get filter
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

// Get all replacement requests
$filters = [];
if ($statusFilter) {
    $filters['status'] = $statusFilter;
}

$replacements = $replacementModel->getAll($filters);

$pageTitle = 'View Replacement Requests';
include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Replacement Requests</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Replacement</a> / 
                <span>View Requests</span>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success']; 
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error']; 
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>All Replacement Requests</h3>
                <div class="card-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Filter -->
                <div class="filter-section">
                    <form method="GET" action="" class="filter-form">
                        <div class="form-group">
                            <label for="status">Filter by Status:</label>
                            <select name="status" id="status" class="form-control" onchange="this.form.submit()">
                                <option value="">All Statuses</option>
                                <option value="<?php echo REPLACEMENT_PENDING; ?>" <?php echo $statusFilter === REPLACEMENT_PENDING ? 'selected' : ''; ?>>
                                    Pending
                                </option>
                                <option value="<?php echo REPLACEMENT_APPROVED; ?>" <?php echo $statusFilter === REPLACEMENT_APPROVED ? 'selected' : ''; ?>>
                                    Approved
                                </option>
                                <option value="<?php echo REPLACEMENT_REJECTED; ?>" <?php echo $statusFilter === REPLACEMENT_REJECTED ? 'selected' : ''; ?>>
                                    Rejected
                                </option>
                            </select>
                        </div>
                    </form>
                </div>

                <?php if (empty($replacements)): ?>
                    <div class="alert alert-info">
                        No replacement requests found.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Original Faculty</th>
                                    <th>Exam Details</th>
                                    <th>Room</th>
                                    <th>Reason</th>
                                    <th>Replacement Faculty</th>
                                    <th>Status</th>
                                    <th>Requested At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($replacements as $replacement): ?>
                                    <tr>
                                        <td>#<?php echo $replacement['replacement_id']; ?></td>
                                        <td><?php echo htmlspecialchars($replacement['original_faculty_name']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($replacement['exam_name']); ?><br>
                                            <small><?php echo formatDate($replacement['date']); ?> (<?php echo $replacement['session']; ?>)</small>
                                        </td>
                                        <td><?php echo $replacement['room_no']; ?></td>
                                        <td><?php echo htmlspecialchars(substr($replacement['reason'], 0, 50)) . '...'; ?></td>
                                        <td>
                                            <?php 
                                            echo $replacement['replacement_faculty_name'] 
                                                ? htmlspecialchars($replacement['replacement_faculty_name']) 
                                                : '-'; 
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $replacement['status'] === REPLACEMENT_PENDING ? 'warning' : 
                                                    ($replacement['status'] === REPLACEMENT_APPROVED ? 'success' : 'danger'); 
                                            ?>">
                                                <?php echo $replacement['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDateTime($replacement['requested_at']); ?></td>
                                        <td>
                                            <?php if ($replacement['status'] === REPLACEMENT_PENDING): ?>
                                                <a href="approve-replacement.php?id=<?php echo $replacement['replacement_id']; ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-check"></i> Process
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Processed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
