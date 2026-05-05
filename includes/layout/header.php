<?php
require_once __DIR__ . '/../bootstrap.php';

// Auth check
if (!is_logged_in()) {
    header('Location: ' . APP_URL . '/auth/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Dashboard'; ?> - UD HERO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/style/css/style.css">
</head>
<body>
    <div id="sidebar">
        <?php require_once __DIR__ . '/../partials/sidebar.php'; ?>
    </div>

    <div id="content">
        <?php require_once __DIR__ . '/../partials/topbar.php'; ?>
        <div class="container-fluid">
            <?php show_flash_message(); ?>
