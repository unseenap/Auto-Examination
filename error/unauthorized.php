<?php
require_once '../config/config.php';
require_once '../includes/session.php';

// Ensure user is logged in (just not authorized)
checkLogin();

$pageTitle = 'Access Denied';
include '../includes/header.php';
include '../includes/navbar.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div style="text-align:center; padding:60px 20px;">
            <div style="font-size:72px; color:#dc3545; margin-bottom:16px;">
                <i class="fas fa-lock"></i>
            </div>
            <h1 style="font-size:36px; color:#dc3545; margin-bottom:8px;">403 — Access Denied</h1>
            <p style="font-size:16px; color:#555; margin-bottom:24px;">
                You do not have permission to access this page.
            </p>
            <a href="<?php echo BASE_URL; ?>admin/index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Return to Dashboard
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
