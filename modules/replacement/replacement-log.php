<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Replacement.php';

// Check authentication
checkAuth();

$replacementModel = new Replacement();

// Get all approved replacements (history)
$replacements = $replacementModel->getAll(['status' => REPLACEMENT_APPROVED]);

$pageTitle = 'Replacement History';
include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Replacement History</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Replacement</a> / 
                <span>History</span>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Approved Replacements Log</h3>
                <div class="card-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($replacements)): ?>
                    <div class="alert alert-info">
                        No replacement history found.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Exam Details</th>
                                    <th>Room</th>
                                    <th>Original Faculty</th>
                                    <th>Replacement Faculty</th>
                                    <th>Reason</th>
                                    <th>Requested At</th>
                                    <th>Approved At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($replacements as $replacement): ?>
                                    <tr>
                                        <td>#<?php echo $replacement['replacement_id']; ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($replacement['exam_name']); ?><br>
                                            <small><?php echo formatDate($replacement['date']); ?> (<?php echo $replacement['session']; ?>)</small>
                                        </td>
                                        <td><?php echo $replacement['room_no']; ?></td>
                                        <td><?php echo htmlspecialchars($replacement['original_faculty_name']); ?></td>
                                        <td><?php echo htmlspecialchars($replacement['replacement_faculty_name']); ?></td>
                                        <td><?php echo htmlspecialchars($replacement['reason']); ?></td>
                                        <td><?php echo formatDateTime($replacement['requested_at']); ?></td>
                                        <td><?php echo formatDateTime($replacement['approved_at']); ?></td>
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
