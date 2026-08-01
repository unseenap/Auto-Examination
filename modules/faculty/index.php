<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Faculty.php';

$facultyModel = new Faculty();

// Handle filters
$filterDepartment = $_GET['department'] ?? null;
$filterAvailable = $_GET['available'] ?? null;

// Get faculty with filters
$facultyList = $facultyModel->getAll($filterDepartment, $filterAvailable);

// Get unique departments for filter
$allFaculty = $facultyModel->getAll();
$departments = [];
foreach ($allFaculty as $row) {
    if (!in_array($row['department'], $departments)) {
        $departments[] = $row['department'];
    }
}

$page_title = 'Faculty Management';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Faculty Management</h1>
            <div>
                <a href="upload-faculty.php" class="btn btn-success">Bulk Upload</a>
                <a href="add-faculty.php" class="btn btn-primary">Add New Faculty</a>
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
                    <label for="department">Department:</label>
                    <select id="department" name="department">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>" 
                                    <?php echo ($filterDepartment === $dept) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="available">Availability:</label>
                    <select id="available" name="available">
                        <option value="">All</option>
                        <option value="1" <?php echo ($filterAvailable === '1') ? 'selected' : ''; ?>>Available</option>
                        <option value="0" <?php echo ($filterAvailable === '0') ? 'selected' : ''; ?>>Unavailable</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="index.php" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <!-- Faculty Statistics -->
        <div class="stats-cards">
            <div class="stat-card">
                <h3><?php echo count($facultyList); ?></h3>
                <p>Total Faculty</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $facultyModel->getCount(1); ?></h3>
                <p>Available</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $facultyModel->getCount(0); ?></h3>
                <p>Unavailable</p>
            </div>
        </div>

        <!-- Faculty Table -->
        <div class="table-container">
            <?php if (!empty($facultyList)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Total Duties</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($facultyList as $faculty): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($faculty['name']); ?></td>
                                <td><?php echo htmlspecialchars($faculty['department']); ?></td>
                                <td><?php echo htmlspecialchars($faculty['designation']); ?></td>
                                <td><?php echo htmlspecialchars($faculty['email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($faculty['phone'] ?? '-'); ?></td>
                                <td><span class="badge badge-info"><?php echo $faculty['total_duties']; ?></span></td>
                                <td>
                                    <?php if ($faculty['available']): ?>
                                        <span class="badge badge-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">No</span>
                                    <?php endif; ?>
                                </td>
                                <td class="table-actions">
                                    <a href="view-faculty.php?id=<?php echo $faculty['faculty_id']; ?>" class="btn btn-sm btn-info">View</a>
                                    <a href="edit-faculty.php?id=<?php echo $faculty['faculty_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="delete-faculty.php?id=<?php echo $faculty['faculty_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this faculty member?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No faculty members found</p>
                    <a href="add-faculty.php" class="btn btn-primary">Add First Faculty</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
