<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Replacement.php';

$replacementModel = new Replacement();

// Get all replacement requests
$requests = $replacementModel->getAll();

$pendingCount = count(array_filter($requests, function($r) {
    return $r['status'] === REPLACEMENT_PENDING;
}));

$page_title = 'Replacement Management';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Replacement Management</h1>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['success_message']); 
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php 
                echo htmlspecialchars($_SESSION['error_message']); 
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-cards">
            <div class="stat-card">
                <h3><?php echo $pendingCount; ?></h3>
                <p>Pending Requests</p>
            </div>
            <div class="stat-card">
                <h3><?php echo count($requests); ?></h3>
                <p>Total Requests</p>
            </div>
        </div>

        <!-- Requests Table -->
        <div class="table-container">
            <h2>Replacement Requests</h2>
            <?php if (!empty($requests)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Original Faculty</th>
                            <th>Exam</th>
                            <th>Date</th>
                            <th>Room</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><?php echo $request['replacement_id']; ?></td>
                                <td><?php echo htmlspecialchars($request['original_faculty_name']); ?></td>
                                <td><?php echo htmlspecialchars($request['exam_name']); ?></td>
                                <td><?php echo formatDate($request['date']); ?></td>
                                <td><?php echo htmlspecialchars($request['room_no']); ?></td>
                                <td><?php echo htmlspecialchars(substr($request['reason'], 0, 50)) . '...'; ?></td>
                                <td>
                                    <?php if ($request['status'] === REPLACEMENT_PENDING): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php elseif ($request['status'] === REPLACEMENT_APPROVED): ?>
                                        <span class="badge badge-success">Approved</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td class="table-actions">
                                    <a href="view-requests.php?id=<?php echo $request['replacement_id']; ?>" class="btn btn-sm btn-info">View</a>
                                    <?php if ($request['status'] === REPLACEMENT_PENDING): ?>
                                        <a href="approve-replacement.php?id=<?php echo $request['replacement_id']; ?>" class="btn btn-sm btn-success">Approve</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No replacement requests found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
