<?php
require_once __DIR__ . '/../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . APP_NAME : APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard.css?v=3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/forms.css?v=3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/tables.css?v=3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/responsive.css?v=3">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/advanced.css?v=3">
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>
<body>
