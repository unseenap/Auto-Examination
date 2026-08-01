<?php
require_once '../config/config.php';
session_start();
require_once '../includes/session.php';
require_once '../utils/helpers.php';

checkRole([ROLE_ADMIN]);

require_once '../classes/User.php';

$userModel = new User();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $status = trim($_POST['status'] ?? 'active');
    
    $errors = [];
    
    // Validate inputs
    if (empty($username)) {
        $errors[] = 'Username is required';
    }
    
    if (empty($name)) {
        $errors[] = 'Name is required';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if (empty($role)) {
        $errors[] = 'Role is required';
    }
    
    // Check if username already exists
    if (!empty($username) && $userModel->getByUsername($username)) {
        $errors[] = 'Username already exists';
    }
    
    if (empty($errors)) {
        if ($userModel->create($username, $name, $email, $password, $role, $status)) {
            $_SESSION['success_message'] = 'User created successfully';
            redirect('manage-users.php');
        } else {
            $errors[] = 'Failed to create user';
        }
    }
}

$page_title = 'Add User';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Add New User</h1>
            <a href="manage-users.php" class="btn btn-secondary">Back</a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="" class="form">
                <div class="form-group">
                    <label for="username">Username <span class="required">*</span></label>
                    <input type="text" id="username" name="username" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="name">Full Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" 
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <input type="password" id="password" name="password" required>
                    <small>Minimum 6 characters</small>
                </div>

                <div class="form-group">
                    <label for="role">Role <span class="required">*</span></label>
                    <select id="role" name="role" required>
                        <option value="">Select Role</option>
                        <option value="<?php echo ROLE_ADMIN; ?>" 
                                <?php echo (($_POST['role'] ?? '') === ROLE_ADMIN) ? 'selected' : ''; ?>>
                            Admin
                        </option>
                        <option value="<?php echo ROLE_EXAM_CELL; ?>" 
                                <?php echo (($_POST['role'] ?? '') === ROLE_EXAM_CELL) ? 'selected' : ''; ?>>
                            Exam Cell
                        </option>
                        <option value="<?php echo ROLE_FACULTY; ?>" 
                                <?php echo (($_POST['role'] ?? '') === ROLE_FACULTY) ? 'selected' : ''; ?>>
                            Faculty
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Status <span class="required">*</span></label>
                    <select id="status" name="status" required>
                        <option value="active" <?php echo (($_POST['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>
                            Active
                        </option>
                        <option value="inactive" <?php echo (($_POST['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>
                            Inactive
                        </option>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create User</button>
                    <a href="manage-users.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
