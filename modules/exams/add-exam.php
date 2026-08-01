<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';
require_once '../../classes/Validator.php';

$examModel = new Exam();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $examName = $_POST['exam_name'] ?? '';
    $date = $_POST['date'] ?? '';
    $session = $_POST['session'] ?? '';
    $branch = $_POST['branch'] ?? null;
    $semester = $_POST['semester'] ?? null;

    // Validate inputs
    $validationRules = [
        'exam_name' => ['required' => true, 'min' => 3, 'max' => 200],
        'date' => ['required' => true, 'date' => true],
        'session' => ['required' => true, 'in' => [SESSION_MORNING, SESSION_AFTERNOON, SESSION_EVENING]]
    ];

    $errors = Validator::validateFields($_POST, $validationRules);

    // Additional validation: check for conflicts if branch and semester are specified
    if (empty($errors) && $branch && $semester) {
        if ($examModel->hasConflict($date, $session, $branch, $semester)) {
            $errors['conflict'][] = 'An exam already exists for this date, session, branch, and semester combination';
        }
    }

    if (empty($errors)) {
        // Sanitize inputs
        $examName = Validator::sanitizeString($examName);
        $branch = $branch ? Validator::sanitizeString($branch) : null;

        // Create exam
        if ($examModel->create($examName, $date, $session, $branch, $semester)) {
            $_SESSION['success_message'] = 'Exam created successfully';
            redirect('index.php');
        } else {
            $errors['database'][] = 'Failed to create exam. Please try again.';
        }
    }
}

$page_title = 'Add Exam';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Add New Exam</h1>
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
                <div class="form-group">
                    <label for="exam_name">Exam Name: <span class="required">*</span></label>
                    <input type="text" id="exam_name" name="exam_name" 
                           value="<?php echo htmlspecialchars($_POST['exam_name'] ?? ''); ?>" 
                           required>
                    <small>e.g., "Mid-Term Examination - Computer Science"</small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="date">Exam Date: <span class="required">*</span></label>
                        <input type="date" id="date" name="date" 
                               value="<?php echo htmlspecialchars($_POST['date'] ?? ''); ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="session">Session: <span class="required">*</span></label>
                        <select id="session" name="session" required>
                            <option value="">Select Session</option>
                            <option value="<?php echo SESSION_MORNING; ?>" <?php echo (($_POST['session'] ?? '') === SESSION_MORNING) ? 'selected' : ''; ?>>Morning</option>
                            <option value="<?php echo SESSION_AFTERNOON; ?>" <?php echo (($_POST['session'] ?? '') === SESSION_AFTERNOON) ? 'selected' : ''; ?>>Afternoon</option>
                            <option value="<?php echo SESSION_EVENING; ?>" <?php echo (($_POST['session'] ?? '') === SESSION_EVENING) ? 'selected' : ''; ?>>Evening</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="branch">Branch:</label>
                        <select id="branch" name="branch">
                            <option value="">All Branches</option>
                            <?php foreach ($BRANCHES as $code => $name): ?>
                                <option value="<?php echo $code; ?>" <?php echo (($_POST['branch'] ?? '') === $code) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Leave empty for all branches</small>
                    </div>

                    <div class="form-group">
                        <label for="semester">Semester:</label>
                        <select id="semester" name="semester">
                            <option value="">All Semesters</option>
                            <?php foreach ($SEMESTERS as $sem): ?>
                                <option value="<?php echo $sem; ?>" <?php echo (($_POST['semester'] ?? '') == $sem) ? 'selected' : ''; ?>>
                                    Semester <?php echo $sem; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Leave empty for all semesters</small>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create Exam</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
