<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Room.php';

$roomModel = new Room();

// Get all rooms
$roomsArray = $roomModel->getAll();
$totalCapacity = $roomModel->getTotalCapacity();

$page_title = 'Room Management';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Room Management</h1>
            <a href="add-room.php" class="btn btn-primary">Add New Room</a>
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

        <!-- Room Statistics -->
        <div class="stats-cards">
            <div class="stat-card">
                <h3><?php echo count($roomsArray); ?></h3>
                <p>Total Rooms</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $totalCapacity; ?></h3>
                <p>Total Capacity</p>
            </div>
            <div class="stat-card">
                <h3><?php echo count($roomsArray) > 0 ? round($totalCapacity / count($roomsArray)) : 0; ?></h3>
                <p>Average Capacity</p>
            </div>
        </div>

        <!-- Rooms Table -->
        <div class="table-container">
            <?php if (!empty($roomsArray)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Room No</th>
                            <th>Building</th>
                            <th>Capacity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roomsArray as $room): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($room['room_no']); ?></td>
                                <td><?php echo htmlspecialchars($room['building'] ?? '-'); ?></td>
                                <td><span class="badge badge-info"><?php echo $room['capacity']; ?></span></td>
                                <td class="table-actions">
                                    <a href="view-room.php?id=<?php echo $room['room_id']; ?>" class="btn btn-sm btn-info">View</a>
                                    <a href="edit-room.php?id=<?php echo $room['room_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="delete-room.php?id=<?php echo $room['room_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this room?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No rooms found</p>
                    <a href="add-room.php" class="btn btn-primary">Add First Room</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
