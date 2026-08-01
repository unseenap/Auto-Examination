<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Faculty.php';
require_once '../../classes/Validator.php';

$facultyModel = new Faculty();
$errors = [];

// Get faculty ID
$facultyId = $_GET['id'] ?? null;

if (!$facultyId || !is_numeric($facultyId)) {
    $_SESSION['error_message'] = 'Invalid faculty ID';
    redirect('index.php');
}

// Get faculty details
$faculty = $facultyModel->getById($facultyId);

if (!$faculty) {
    $_SESSION['error_message'] = 'Faculty member not found';
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = $_POST['name'] ?? '';
    $department = $_POST['department'] ?? '';
    $designation = $_POST['designation'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $available = isset($_POST['available']) ? 1 : 0;

    // Validate inputs
    $validationRules = [
        'name' => ['required' => true, 'min' => 3, 'max' => 100],
        'department' => ['required' => true, 'min' => 2, 'max' => 100],
        'designation' => ['required' => true, 'in' => $DESIGNATIONS]
    ];

    $errors = Validator::validateFields($_POST, $validationRules);

    // Validate email if provided
    if (!empty($email) && !Validator::validateEmail($email)) {
        $errors['email'][] = 'Invalid email format';
    }

    // Validate phone if provided
    if (!empty($phone) && !Validator::isValidPhone($phone)) {
        $errors['phone'][] = 'Phone number must be 10 digits';
    }

    if (empty($errors)) {
        // Sanitize inputs
        $name = Validator::sanitizeString($name);
        $department = Validator::sanitizeString($department);
        $designation = Validator::sanitizeString($designation);
        $email = !empty($email) ? Validator::sanitizeEmail($email) : null;
        $phone = !empty($phone) ? Validator::sanitizeString($phone) : null;

        // Update faculty
        if ($facultyModel->update($facultyId, $name, $department, $designation, $email, $phone, $available)) {
            $_SESSION['success_message'] = 'Faculty member updated successfully';
            redirect('view-faculty.php?id=' . $facultyId);
        } else {
            $errors['database'][] = 'Failed to update faculty member. Please try again.';
        }
    }
} else {
    // Pre-fill form with existing data
    $_POST['name'] = $faculty['name'];
    $_POST['department'] = $faculty['department'];
    $_POST['designation'] = $faculty['designation'];
    $_POST['email'] = $faculty['email'];
    $_POST['phone'] = $faculty['phone'];
    $_POST['available'] = $faculty['available'];
}

$page_title = 'Edit Faculty';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Edit Faculty</h1>
            <div>
                <a href="view-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-secondary">Back to Details</a>
                <a href="index.php" class="btn btn-secondary">Back to List</a>
            </div>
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
                <div class="form-group">
                    <label for="name">Full Name: <span class="required">*</span></label>
                    <input type="text" id="name" name="name" 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                           required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="department">Department: <span class="required">*</span></label>
                        <input type="text" id="department" name="department" 
                               value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="designation">Designation: <span class="required">*</span></label>
                        <select id="designation" name="designation" required>
                            <option value="">Select Designation</option>
                            <?php foreach ($DESIGNATIONS as $desig): ?>
                                <option value="<?php echo htmlspecialchars($desig); ?>" 
                                        <?php echo (($_POST['designation'] ?? '') === $desig) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($desig); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number:</label>
                        <input type="text" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                               maxlength="10" pattern="[0-9]{10}">
                        <small>10 digits</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="available" value="1" 
                               <?php echo ($_POST['available'] ?? 0) ? 'checked' : ''; ?>>
                        Available for invigilation duties
                    </label>
                    <small>Uncheck if faculty is on leave or unavailable</small>
                </div>

                <div class="alert alert-info">
                    <strong>Note:</strong> Total duties count: <?php echo $faculty['total_duties']; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Faculty</button>
                    <a href="view-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
