<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Exam.php';

$examModel = new Exam();

// Handle filters
$filterDate = $_GET['date'] ?? null;
$filterBranch = $_GET['branch'] ?? null;
$filterSemester = $_GET['semester'] ?? null;

// Get exams with filters
$exams = $examModel->getAll($filterDate, $filterBranch, $filterSemester);

$page_title = 'Exam Management';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Exam Management</h1>
            <a href="add-exam.php" class="btn btn-primary">Add New Exam</a>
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
                    <label for="date">Date:</label>
                    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($filterDate ?? ''); ?>">
                </div>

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

                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <!-- Exams Table -->
        <div class="table-container">
            <?php if (!empty($exams)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th>Date</th>
                            <th>Session</th>
                            <th>Branch</th>
                            <th>Semester</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exams as $exam): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($exam['exam_name']); ?></td>
                                <td><?php echo formatDate($exam['date']); ?></td>
                                <td><span class="badge badge-<?php echo strtolower($exam['session']); ?>"><?php echo htmlspecialchars($exam['session']); ?></span></td>
                                <td><?php echo htmlspecialchars($exam['branch'] ?? 'All'); ?></td>
                                <td><?php echo htmlspecialchars($exam['semester'] ?? 'All'); ?></td>
                                <td class="table-actions">
                                    <a href="view-exam.php?id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-info">View</a>
                                    <a href="edit-exam.php?id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="delete-exam.php?id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this exam? This will also delete all related allocations and attendance records.');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No exams found</p>
                    <a href="add-exam.php" class="btn btn-primary">Add First Exam</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
