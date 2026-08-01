<?php
require_once 'config/config.php';
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

// Redirect based on user role
switch ($_SESSION['role']) {
    case 'admin':
        header('Location: admin/index.php');
        break;
    case 'exam_cell':
        header('Location: modules/exams/index.php');
        break;
    case 'faculty':
        header('Location: modules/faculty/my-duties.php');
        break;
    default:
        header('Location: auth/login.php');
        break;
}
exit();
?>
