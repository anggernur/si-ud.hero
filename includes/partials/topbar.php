<nav class="navbar navbar-expand-lg navbar-light bg-white rounded mb-4">
    <div class="container-fluid">
        <span class="navbar-text">
            Selamat datang, <strong><?php echo $_SESSION['username']; ?></strong>
            <span class="badge bg-secondary ms-2 text-uppercase"><?php echo $_SESSION['role']; ?></span>
        </span>
        <div class="ms-auto">
            <a href="<?php echo APP_URL; ?>/auth/logout.php" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>
