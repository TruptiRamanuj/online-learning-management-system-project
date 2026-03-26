<?php
/**
 * Admin Login
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (is_logged_in() && is_admin()) {
    header('Location: /lms/admin/dashboard.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $user = db_fetch_one($conn, "SELECT * FROM users WHERE email=? AND role='admin'", "s", [$email]);
    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'Invalid admin credentials.';
    } elseif (!$user['is_active']) {
        $error = 'Account disabled.';
    } else {
        auth_login($user);
        header('Location: /lms/admin/dashboard.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — LearnHub</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="/lms/assets/css/main.css">
<style>
body { background: #1c1d1f; }
.admin-login-card { background: #fff; border-radius: 14px; padding: 2.5rem; max-width: 400px; margin: auto; }
</style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">
<div class="admin-login-card shadow-lg">
  <div class="text-center mb-4">
    <div style="width:56px;height:56px;background:var(--accent);border-radius:14px;display:grid;place-items:center;margin:auto;color:#fff;font-size:1.6rem"><i class="bi bi-shield-lock"></i></div>
    <h4 class="mt-3 mb-1 fw-bold">Admin Panel</h4>
    <p class="text-muted small">LearnHub Administration</p>
  </div>
  <?php if ($error): ?>
  <div class="alert alert-danger py-2"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="POST">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label">Admin Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
    </div>
    <div class="mb-4">
      <label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-accent w-100 fw-semibold py-2">Sign In as Admin</button>
  </form>
  <div class="text-center mt-3">
    <small class="text-muted">Demo: <code>admin@lms.com</code> / <code>password</code></small>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
