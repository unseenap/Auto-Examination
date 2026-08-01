<?php
require_once '../../config/config.php';
require_once '../../includes/session.php';
require_once '../../utils/helpers.php';

checkLogin();

require_once '../../classes/User.php';
require_once '../../classes/Faculty.php';
require_once '../../classes/InvigilationAllocator.php';

$userModel = new User();
$facultyModel = new Faculty();
$invigilationAllocator = new InvigilationAllocator();

// Get current user
$userId = getCurrentUserId();
$user = $userModel->getById($userId);

// For faculty role, find their faculty record by email or name
$facultyId = null;
$faculty = null;

if ($user['role'] === ROLE_FACULTY) {
    // Try to find faculty by email
    if (!empty($user['email'])) {
        $facultyList = $facultyModel->getAll();
        foreach ($facultyList as $row) {
            if (strtolower($row['email']) === strtolower($user['email'])) {
                $facultyId = $row['faculty_id'];
                $faculty = $row;
                break;
            }
        }
    }
    
    // If not found by email, try by name
    if (!$facultyId) {
        $facultyList = $facultyModel->getAll();
        foreach ($facultyList as $row) {
            if (strtolower($row['name']) === strtolower($user['name'])) {
                $facultyId = $row['faculty_id'];
                $faculty = $row;
                break;
            }
        }
    }
}

// For admin/exam_cell, allow viewing any faculty's duties
if (in_array($user['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])) {
    $selectedFacultyId = $_GET['faculty_id'] ?? null;
    if ($selectedFacultyId) {
        $facultyId = $selectedFacultyId;
        $faculty = $facultyModel->getById($facultyId);
    }
}

// Get duty history
$duties = [];
$upcomingDuties = [];
$pastDuties = [];

if ($facultyId) {
    $dutiesResult = $invigilationAllocator->getFacultyDuties($facultyId);
    $today = date('Y-m-d');
    
    foreach ($dutiesResult as $row) {
        $duties[] = $row;
        
        if ($row['date'] >= $today) {
            $upcomingDuties[] = $row;
        } else {
            $pastDuties[] = $row;
        }
    }
}

$page_title = 'My Duties';
require_once '../../includes/header.php';
require_once '../../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>My Invigilation Duties</h1>
            <?php if (in_array($user['role'], [ROLE_ADMIN, ROLE_EXAM_CELL])): ?>
                <a href="../faculty/index.php" class="btn btn-secondary">Back to Faculty List</a>
            <?php endif; ?>
        </div>

        <?php if (!$facultyId): ?>
            <div class="alert alert-warning">
                <h3>Faculty Profile Not Found</h3>
                <p>Your user account is not linked to a faculty profile. Please contact the administrator to link your account.</p>
            </div>
        <?php else: ?>
            <!-- Faculty Information -->
            <div class="details-card">
                <h2>Faculty Information</h2>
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
                        <label>Total Duties:</label>
                        <span class="badge badge-info"><?php echo $faculty['total_duties']; ?></span>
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
                </div>
            </div>

            <!-- Duty Statistics -->
            <div class="stats-cards">
                <div class="stat-card">
                    <h3><?php echo count($upcomingDuties); ?></h3>
                    <p>Upcoming Duties</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo count($pastDuties); ?></h3>
                    <p>Completed Duties</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $faculty['total_duties']; ?></h3>
                    <p>Total Duties</p>
                </div>
            </div>

            <!-- Upcoming Duties -->
            <div class="table-container">
                <h2>Upcoming Duties</h2>
                <?php if (!empty($upcomingDuties)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Exam Name</th>
                                <th>Date</th>
                                <th>Session</th>
                                <th>Room No</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingDuties as $duty): ?>
                                <?php 
                                $examDate = strtotime($duty['date']);
                                $today = strtotime(date('Y-m-d'));
                                $status = '';
                                
                                if ($examDate == $today) {
                                    $status = '<span class="badge badge-warning">Today</span>';
                                } else {
                                    $daysLeft = ceil(($examDate - $today) / (60 * 60 * 24));
                                    $status = '<span class="badge badge-info">In ' . $daysLeft . ' days</span>';
                                }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($duty['exam_name']); ?></td>
                                    <td><?php echo formatDate($duty['date']); ?></td>
                                    <td><?php echo htmlspecialchars($duty['session']); ?></td>
                                    <td><?php echo htmlspecialchars($duty['room_no']); ?></td>
                                    <td><?php echo $status; ?></td>
                                    <td class="table-actions">
                                        <?php if ($user['role'] === ROLE_FACULTY): ?>
                                            <a href="../replacement/request-replacement.php?duty_id=<?php echo $duty['duty_id']; ?>" class="btn btn-sm btn-warning">Request Replacement</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No upcoming duties assigned</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Past Duties -->
            <div class="table-container">
                <h2>Past Duties</h2>
                <?php if (!empty($pastDuties)): ?>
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
                            <?php foreach ($pastDuties as $duty): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($duty['exam_name']); ?></td>
                                    <td><?php echo formatDate($duty['date']); ?></td>
                                    <td><?php echo htmlspecialchars($duty['session']); ?></td>
                                    <td><?php echo htmlspecialchars($duty['room_no']); ?></td>
                                    <td><span class="badge badge-success">Completed</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No past duties found</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <?php if ($user['role'] === ROLE_FACULTY): ?>
                <div class="quick-actions">
                    <h2>Quick Actions</h2>
                    <a href="../replacement/request-replacement.php" class="btn btn-warning">Request Replacement</a>
                    <a href="../replacement/view-requests.php" class="btn btn-info">View My Requests</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
