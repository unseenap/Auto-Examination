<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Student.php';

$studentModel = new Student();

// Handle filters
$filterBranch = $_GET['branch'] ?? null;
$filterSemester = $_GET['semester'] ?? null;
$filterSection = $_GET['section'] ?? null;

// Get students with filters
$filters = [];
if ($filterBranch) $filters['branch'] = $filterBranch;
if ($filterSemester) $filters['semester'] = $filterSemester;
if ($filterSection) $filters['section'] = $filterSection;

$studentsArray = $studentModel->getAll($filters);

$page_title = 'Student Management';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Student Management</h1>
            <div>
                <a href="upload-students.php" class="btn btn-success">Bulk Upload</a>
                <a href="add-student.php" class="btn btn-primary">Add New Student</a>
            </div>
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

        <!-- Filters -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="branch">Branch:</label>
                    <select id="branch" name="branch">
                        <option value="">All Branches</option>
                        <?php foreach ($BRANCHES as $code => $name): ?>
                            <option value="<?php echo $code; ?>" <?php echo ($filterBranch === $code) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="semester">Semester:</label>
                    <select id="semester" name="semester">
                        <option value="">All Semesters</option>
                        <?php foreach ($SEMESTERS as $sem): ?>
                            <option value="<?php echo $sem; ?>" <?php echo ($filterSemester == $sem) ? 'selected' : ''; ?>>
                                Semester <?php echo $sem; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="section">Section:</label>
                    <input type="text" id="section" name="section" value="<?php echo htmlspecialchars($filterSection ?? ''); ?>" placeholder="e.g., A, B, C">
                </div>

                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <!-- Student Statistics -->
        <div class="stats-cards">
            <div class="stat-card">
                <h3><?php echo count($studentsArray); ?></h3>
                <p>Total Students</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $studentModel->getCount(); ?></h3>
                <p>All Students</p>
            </div>
        </div>

        <!-- Students Table -->
        <div class="table-container">
            <?php if (!empty($studentsArray)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Branch</th>
                            <th>Semester</th>
                            <th>Section</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentsArray as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['branch']); ?></td>
                                <td><?php echo htmlspecialchars($student['semester']); ?></td>
                                <td><?php echo htmlspecialchars($student['section'] ?? '-'); ?></td>
                                <td class="table-actions">
                                    <a href="view-student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-info">View</a>
                                    <a href="edit-student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="delete-student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this student?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No students found</p>
                    <a href="add-student.php" class="btn btn-primary">Add First Student</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
