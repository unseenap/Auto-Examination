<?php
// Application configuration
define('APP_NAME', 'Exam Management System');
define('APP_VERSION', '1.0.0');
// Auto-detect base URL for both local and live environments
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = ($host === 'localhost') ? '/Auto-Examination/' : '/';
define('BASE_URL', $protocol . '://' . $host . $basePath);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session configuration (must be set BEFORE session_start())
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 1 : 0);
}

// File upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['csv', 'xlsx', 'xls']);

// Pagination
define('RECORDS_PER_PAGE', 20);

// Include database configuration
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/constants.php';
?>
