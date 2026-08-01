<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Student.php';
require_once '../../classes/Validator.php';

$studentModel = new Student();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $rollNo = $_POST['roll_no'] ?? '';
    $name = $_POST['name'] ?? '';
    $branch = $_POST['branch'] ?? '';
    $semester = $_POST['semester'] ?? '';
    $section = $_POST['section'] ?? '';

    // Validate inputs
    $validationRules = [
        'roll_no' => ['required' => true, 'min' => 3, 'max' => 50],
        'name' => ['required' => true, 'min' => 3, 'max' => 100],
        'branch' => ['required' => true],
        'semester' => ['required' => true, 'integer' => true, 'positive' => true]
    ];

    $errors = Validator::validateFields($_POST, $validationRules);

    // Check if roll number already exists
    if (empty($errors)) {
        $existing = $studentModel->getAll(['roll_no' => $rollNo]);
        if (!empty($existing)) {
            $errors['roll_no'][] = 'Roll number already exists';
        }
    }

    if (empty($errors)) {
        // Sanitize inputs
        $rollNo = Validator::sanitizeString($rollNo);
        $name = Validator::sanitizeString($name);
        $branch = Validator::sanitizeString($branch);
        $section = !empty($section) ? Validator::sanitizeString($section) : null;

        // Create student
        $data = [
            'roll_no' => $rollNo,
            'name' => $name,
            'branch' => $branch,
            'semester' => $semester,
            'section' => $section
        ];

        if ($studentModel->create($data)) {
            $_SESSION['success_message'] = 'Student added successfully';
            redirect('index.php');
        } else {
            $errors['database'][] = 'Failed to add student. Please try again.';
        }
    }
}

$page_title = 'Add Student';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Add New Student</h1>
            <a href="index.php" class="btn btn-secondary">Back to List</a>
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
                        <label for="roll_no">Roll Number: <span class="required">*</span></label>
                        <input type="text" id="roll_no" name="roll_no" 
                               value="<?php echo htmlspecialchars($_POST['roll_no'] ?? ''); ?>" 
                               required>
                        <small>Unique identifier for the student</small>
                    </div>

                    <div class="form-group">
                        <label for="name">Full Name: <span class="required">*</span></label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                               required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="branch">Branch: <span class="required">*</span></label>
                        <select id="branch" name="branch" required>
                            <option value="">Select Branch</option>
                            <?php foreach ($BRANCHES as $code => $branchName): ?>
                                <option value="<?php echo $code; ?>" 
                                        <?php echo (($_POST['branch'] ?? '') === $code) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($branchName); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="semester">Semester: <span class="required">*</span></label>
                        <select id="semester" name="semester" required>
                            <option value="">Select Semester</option>
                            <?php foreach ($SEMESTERS as $sem): ?>
                                <option value="<?php echo $sem; ?>" 
                                        <?php echo (($_POST['semester'] ?? '') == $sem) ? 'selected' : ''; ?>>
                                    Semester <?php echo $sem; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="section">Section:</label>
                    <input type="text" id="section" name="section" 
                           value="<?php echo htmlspecialchars($_POST['section'] ?? ''); ?>" 
                           maxlength="10">
                    <small>Optional (e.g., A, B, C)</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Add Student</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
