<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../classes/Room.php';

// Check authentication
checkAuth();

// Only admin can delete rooms
if ($_SESSION['role'] !== ROLE_ADMIN) {
    redirect('../../index.php');
}

$roomModel = new Room();

// Get room ID
$roomId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$roomId) {
    $_SESSION['error'] = 'Invalid room ID';
    redirect('index.php');
}

// Check if room exists
$room = $roomModel->getById($roomId);

if (!$room) {
    $_SESSION['error'] = 'Room not found';
    redirect('index.php');
}

// Delete room
if ($roomModel->delete($roomId)) {
    $_SESSION['success'] = 'Room deleted successfully';
} else {
    $_SESSION['error'] = 'Failed to delete room. It may be in use.';
}

redirect('index.php');
?>
