<aside class="sidebar">
    <div class="sidebar-header">
        <h3>Menu</h3>
    </div>
    <ul class="sidebar-menu">
        <?php if ($_SESSION['role'] === ROLE_ADMIN): ?>
            <li><a href="<?php echo BASE_URL; ?>admin/index.php">Dashboard</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/manage-users.php">Manage Users</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/system-settings.php">System Settings</a></li>
        <?php endif; ?>
        
        <?php if ($_SESSION['role'] === ROLE_ADMIN || $_SESSION['role'] === ROLE_EXAM_CELL): ?>
            <li class="menu-section">Master Data</li>
            <li><a href="<?php echo BASE_URL; ?>modules/students/index.php">Students</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/faculty/index.php">Faculty</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/rooms/index.php">Rooms</a></li>
            
            <li class="menu-section">Examination</li>
            <li><a href="<?php echo BASE_URL; ?>modules/exams/index.php">Exams</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/seating/index.php">Seating Allocation</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/seating/bulk-configure-layouts.php">Bulk Configure Layouts</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/invigilation/index.php">Invigilation</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/attendance/index.php">Attendance</a></li>
            
            <li class="menu-section">Management</li>
            <li><a href="<?php echo BASE_URL; ?>modules/replacement/index.php">Replacements</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/reports/index.php">Reports</a></li>
        <?php endif; ?>
        
        <?php if ($_SESSION['role'] === ROLE_FACULTY): ?>
            <li><a href="<?php echo BASE_URL; ?>modules/faculty/my-duties.php">My Duties</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/replacement/request-replacement.php">Request Replacement</a></li>
            <li><a href="<?php echo BASE_URL; ?>modules/replacement/view-requests.php">My Requests</a></li>
        <?php endif; ?>
    </ul>
</aside>
