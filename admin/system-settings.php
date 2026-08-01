<?php
require_once '../config/config.php';
session_start();
require_once '../includes/session.php';

checkRole([ROLE_ADMIN]);

$page_title = 'System Settings';
require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1>System Settings</h1>
            <p>Configure system parameters</p>
        </div>
        
        <div class="form-card">
            <h2>General Settings</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="app_name">Application Name</label>
                        <input type="text" id="app_name" name="app_name" value="<?php echo APP_NAME; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="records_per_page">Records Per Page</label>
                        <input type="number" id="records_per_page" name="records_per_page" value="<?php echo RECORDS_PER_PAGE; ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="max_file_size">Max File Size (MB)</label>
                        <input type="number" id="max_file_size" name="max_file_size" value="<?php echo MAX_FILE_SIZE / 1048576; ?>" required>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-success">Save Settings</button>
                </div>
            </form>
        </div>
        
        <div class="form-card">
            <h2>Database Information</h2>
            <table>
                <tr>
                    <td><strong>Database Host:</strong></td>
                    <td><?php echo DB_HOST; ?></td>
                </tr>
                <tr>
                    <td><strong>Database Name:</strong></td>
                    <td><?php echo DB_NAME; ?></td>
                </tr>
                <tr>
                    <td><strong>PHP Version:</strong></td>
                    <td><?php echo phpversion(); ?></td>
                </tr>
                <tr>
                    <td><strong>Server Software:</strong></td>
                    <td><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
