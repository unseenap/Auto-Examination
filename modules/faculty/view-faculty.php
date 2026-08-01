<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkRole([ROLE_ADMIN, ROLE_EXAM_CELL]);

require_once '../../classes/Faculty.php';
require_once '../../classes/InvigilationAllocator.php';

$facultyModel = new Faculty();
$invigilationAllocator = new InvigilationAllocator();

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

// Get duty history
$dutiesResult = $invigilationAllocator->getFacultyDuties($facultyId);
$duties = [];
while ($row = $dutiesResult->fetch_assoc()) {
    $duties[] = $row;
}

$page_title = 'View Faculty';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Faculty Details</h1>
            <div>
                <a href="edit-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-warning">Edit</a>
                <a href="index.php" class="btn btn-secondary">Back to List</a>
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

        <!-- Faculty Information -->
        <div class="details-card">
            <h2>Personal Information</h2>
            <div class="details-grid">
                <div class="detail-item">
                    <label>Name:</label>
                    <span><?php echo htmlspecialchars($faculty['name']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Department:</label>
                    <span><?php echo htmlspecialchars($faculty['department']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Designation:</label>
                    <span><?php echo htmlspecialchars($faculty['designation']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Email:</label>
                    <span><?php echo htmlspecialchars($faculty['email'] ?? 'Not provided'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Phone:</label>
                    <span><?php echo htmlspecialchars($faculty['phone'] ?? 'Not provided'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Availability:</label>
                    <span>
                        <?php if ($faculty['available']): ?>
                            <span class="badge badge-success">Available</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Unavailable</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="detail-item">
                    <label>Total Duties:</label>
                    <span class="badge badge-info"><?php echo $faculty['total_duties']; ?></span>
                </div>
                <div class="detail-item">
                    <label>Joined:</label>
                    <span><?php echo formatDateTime($faculty['created_at']); ?></span>
                </div>
            </div>
        </div>

        <!-- Duty Statistics -->
        <div class="stats-cards">
            <div class="stat-card">
                <h3><?php echo $faculty['total_duties']; ?></h3>
                <p>Total Duties Assigned</p>
            </div>
            <div class="stat-card">
                <h3><?php echo count($duties); ?></h3>
                <p>Duty Records</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $faculty['available'] ? 'Yes' : 'No'; ?></h3>
                <p>Currently Available</p>
            </div>
        </div>

        <!-- Duty History -->
        <div class="table-container">
            <h2>Invigilation Duty History</h2>
            <?php if (!empty($duties)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th>Date</th>
                            <th>Session</th>
                            <th>Room No</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($duties as $duty): ?>
                            <?php 
                            $examDate = strtotime($duty['date']);
                            $today = strtotime(date('Y-m-d'));
                            $status = '';
                            
                            if ($examDate > $today) {
                                $status = '<span class="badge badge-info">Upcoming</span>';
                            } elseif ($examDate == $today) {
                                $status = '<span class="badge badge-warning">Today</span>';
                            } else {
                                $status = '<span class="badge badge-success">Completed</span>';
                            }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($duty['exam_name']); ?></td>
                                <td><?php echo formatDate($duty['date']); ?></td>
                                <td><?php echo htmlspecialchars($duty['session']); ?></td>
                                <td><?php echo htmlspecialchars($duty['room_no']); ?></td>
                                <td><?php echo $status; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>No duty assignments yet</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <a href="edit-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-warning">Edit Details</a>
            <?php if ($faculty['available']): ?>
                <a href="edit-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-secondary">Mark Unavailable</a>
            <?php else: ?>
                <a href="edit-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-success">Mark Available</a>
            <?php endif; ?>
            <a href="delete-faculty.php?id=<?php echo $facultyId; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this faculty member?');">Delete Faculty</a>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
