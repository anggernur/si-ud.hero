<?php
require_once __DIR__ . '/../../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Minimal demo login: set session and redirect to dashboard
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
    redirect('dashboard.php');
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-4">
        <h2>Login (Demo)</h2>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control">
            </div>
            <button class="btn btn-primary" type="submit">Login</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
