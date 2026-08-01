<?php
require_once '../config/config.php';
session_start();
require_once '../includes/session.php';
require_once '../utils/helpers.php';

checkRole([ROLE_ADMIN]);

require_once '../classes/User.php';

$userModel = new User();
$users = $userModel->getAll();

$page_title = 'Manage Users';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>Manage Users</h1>
            <p>View and manage system users</p>
        </div>
        
        <div class="table-container">
            <div class="table-header">
                <h2>All Users</h2>
                <a href="add-user.php" class="btn btn-primary">Add New User</a>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo htmlspecialchars($user['status']); ?></td>
                            <td><?php echo formatDateTime($user['created_at']); ?></td>
                            <td class="table-actions">
                                <a href="edit-user.php?id=<?php echo $user['id']; ?>" class="btn btn-warning">Edit</a>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="delete-user.php?id=<?php echo $user['id']; ?>" 
                                       class="btn btn-danger" 
                                       data-confirm="Are you sure you want to delete this user?">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
