<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Room.php';

// Check authentication
checkAuth();

// Only admin and exam cell can view rooms
if (!in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    redirect('../../index.php');
}

$roomModel = new Room();

// Get room ID
$roomId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$roomId) {
    $_SESSION['error'] = 'Invalid room ID';
    redirect('index.php');
}

// Get room details
$room = $roomModel->getById($roomId);

if (!$room) {
    $_SESSION['error'] = 'Room not found';
    redirect('index.php');
}

$pageTitle = 'View Room Details';
include '../../includes/header.php';
include '../../includes/navbar.php';
include '../../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header">
            <h1>Room Details</h1>
            <div class="breadcrumb">
                <a href="../../admin/index.php">Dashboard</a> / 
                <a href="index.php">Rooms</a> / 
                <span>View Room</span>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Room Information</h3>
                <div class="card-actions">
                    <a href="edit-room.php?id=<?php echo $room['room_id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit Room
                    </a>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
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
                        <label>Created At:</label>
                        <span><?php echo formatDateTime($room['created_at']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
