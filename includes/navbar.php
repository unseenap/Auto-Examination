<nav class="navbar">
    <div class="navbar-inner">
        <!-- Left: sidebar toggle + brand -->
        <div class="navbar-left">
            <button id="sidebar-toggle" class="sidebar-toggle-btn" title="Toggle sidebar" aria-label="Toggle sidebar">
                <span></span><span></span><span></span>
            </button>
            <a href="<?php echo BASE_URL; ?>" class="navbar-brand-link"><?php echo APP_NAME; ?></a>
        </div>

        <!-- Right: nav links + mobile hamburger -->
        <div class="navbar-right">
            <ul class="navbar-menu" id="navbar-menu">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['role'] === ROLE_ADMIN): ?>
                        <li><a href="<?php echo BASE_URL; ?>admin/index.php">Dashboard</a></li>
                        <li><a href="<?php echo BASE_URL; ?>admin/manage-users.php">Users</a></li>
                    <?php endif; ?>

                    <?php if ($_SESSION['role'] === ROLE_ADMIN || $_SESSION['role'] === ROLE_EXAM_CELL): ?>
                        <li><a href="<?php echo BASE_URL; ?>modules/students/index.php">Students</a></li>
                        <li><a href="<?php echo BASE_URL; ?>modules/faculty/index.php">Faculty</a></li>
                        <li><a href="<?php echo BASE_URL; ?>modules/rooms/index.php">Rooms</a></li>
                        <li><a href="<?php echo BASE_URL; ?>modules/exams/index.php">Exams</a></li>
                        <li><a href="<?php echo BASE_URL; ?>modules/reports/index.php">Reports</a></li>
                    <?php endif; ?>

                    <?php if ($_SESSION['role'] === ROLE_FACULTY): ?>
                        <li><a href="<?php echo BASE_URL; ?>modules/faculty/my-duties.php">My Duties</a></li>
                        <li><a href="<?php echo BASE_URL; ?>modules/replacement/request-replacement.php">Request Replacement</a></li>
                    <?php endif; ?>

                    <li class="navbar-user">
                        <span class="welcome-text">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <a href="<?php echo BASE_URL; ?>auth/logout.php" class="btn-logout">Logout</a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Mobile hamburger -->
            <button class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Open menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- Mobile dropdown menu -->
    <div class="mobile-menu" id="mobile-menu" aria-hidden="true">
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($_SESSION['role'] === ROLE_ADMIN): ?>
                <a href="<?php echo BASE_URL; ?>admin/index.php">Dashboard</a>
                <a href="<?php echo BASE_URL; ?>admin/manage-users.php">Users</a>
            <?php endif; ?>

            <?php if ($_SESSION['role'] === ROLE_ADMIN || $_SESSION['role'] === ROLE_EXAM_CELL): ?>
                <a href="<?php echo BASE_URL; ?>modules/students/index.php">Students</a>
                <a href="<?php echo BASE_URL; ?>modules/faculty/index.php">Faculty</a>
                <a href="<?php echo BASE_URL; ?>modules/rooms/index.php">Rooms</a>
                <a href="<?php echo BASE_URL; ?>modules/exams/index.php">Exams</a>
                <a href="<?php echo BASE_URL; ?>modules/reports/index.php">Reports</a>
            <?php endif; ?>

            <?php if ($_SESSION['role'] === ROLE_FACULTY): ?>
                <a href="<?php echo BASE_URL; ?>modules/faculty/my-duties.php">My Duties</a>
                <a href="<?php echo BASE_URL; ?>modules/replacement/request-replacement.php">Request Replacement</a>
            <?php endif; ?>

            <div class="mobile-menu-footer">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="<?php echo BASE_URL; ?>auth/logout.php" class="btn-logout">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</nav>

<script>
(function () {
    var btn  = document.getElementById('mobile-menu-btn');
    var menu = document.getElementById('mobile-menu');
    if (!btn || !menu) return;

    btn.addEventListener('click', function () {
        var open = menu.classList.toggle('open');
        btn.classList.toggle('open', open);
        btn.setAttribute('aria-expanded', open);
        menu.setAttribute('aria-hidden', !open);
    });

    // Close on outside click
    document.addEventListener('click', function (e) {
        if (!btn.contains(e.target) && !menu.contains(e.target)) {
            menu.classList.remove('open');
            btn.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
            menu.setAttribute('aria-hidden', 'true');
        }
    });
})();
</script>
