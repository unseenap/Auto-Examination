<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Room.php';
require_once '../../classes/Validator.php';

$roomModel = new Room();
$errors = [];

$roomId = $_GET['id'] ?? null;

if (!$roomId || !is_numeric($roomId)) {
    $_SESSION['error_message'] = 'Invalid room ID';
    redirect('index.php');
}

$room = $roomModel->getById($roomId);

if (!$room) {
    $_SESSION['error_message'] = 'Room not found';
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomNo = $_POST['room_no'] ?? '';
    $building = $_POST['building'] ?? '';
    $capacity = $_POST['capacity'] ?? '';

    $validationRules = [
        'room_no' => ['required' => true, 'min' => 1, 'max' => 50],
        'capacity' => ['required' => true, 'integer' => true, 'positive' => true]
    ];

    $errors = Validator::validateFields($_POST, $validationRules);

    if (empty($errors)) {
        $data = [
            'room_no' => Validator::sanitizeString($roomNo),
            'building' => !empty($building) ? Validator::sanitizeString($building) : null,
            'capacity' => $capacity
        ];

        if ($roomModel->update($roomId, $data)) {
            $_SESSION['success_message'] = 'Room updated successfully';
            redirect('view-room.php?id=' . $roomId);
        } else {
            $errors['database'][] = 'Failed to update room';
        }
    }
} else {
    $_POST['room_no'] = $room['room_no'];
    $_POST['building'] = $room['building'];
    $_POST['capacity'] = $room['capacity'];
}

$page_title = 'Edit Room';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Edit Room</h1>
            <a href="view-room.php?id=<?php echo $roomId; ?>" class="btn btn-secondary">Back</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $field => $fieldErrors): ?>
                        <?php foreach ($fieldErrors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="" class="form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="room_no">Room Number: <span class="required">*</span></label>
                        <input type="text" id="room_no" name="room_no" 
                               value="<?php echo htmlspecialchars($_POST['room_no'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="building">Building:</label>
                        <input type="text" id="building" name="building" 
                               value="<?php echo htmlspecialchars($_POST['building'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="capacity">Capacity: <span class="required">*</span></label>
                    <input type="number" id="capacity" name="capacity" 
                           value="<?php echo htmlspecialchars($_POST['capacity'] ?? ''); ?>" 
                           min="1" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Room</button>
                    <a href="view-room.php?id=<?php echo $roomId; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
