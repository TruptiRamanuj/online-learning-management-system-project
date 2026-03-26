<?php
/**
 * Login Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Already logged in?
if (is_logged_in()) {
    $role = current_role();
    header('Location: /lms/' . ($role === 'admin' ? 'admin' : ($role === 'instructor' ? 'instructor' : 'student')) . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $user = db_fetch_one($conn, "SELECT * FROM users WHERE email = ?", "s", [$email]);
        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } elseif (!$user['is_active']) {
            $error = 'Your account has been suspended. Contact support.';
        } else {
            auth_login($user);
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            $dest = match($user['role']) {
                'admin'      => '/lms/admin/dashboard.php',
                'instructor' => '/lms/instructor/dashboard.php',
                default      => '/lms/student/dashboard.php',
            };
            header("Location: $dest");
            exit;
        }
    }
}

$page_title = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?> — LearnHub</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Sora:wght@400;600;700&display=swap">
<link rel="stylesheet" href="/lms/assets/css/main.css">
</head>
<body class="auth-page">
<div class="container">
  <div class="auth-card mx-auto">
    <div class="text-center mb-4">
      <a href="/lms/index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none">
        <span class="brand-icon" style="width:42px;height:42px;background:var(--accent);border-radius:10px;display:grid;place-items:center;color:#fff;font-size:1.3rem"><i class="bi bi-mortarboard-fill"></i></span>
        <span style="font-family:'Sora',sans-serif;font-size:1.4rem;font-weight:700;color:#1c1d1f">Learn<span style="color:var(--accent)">Hub</span></span>
      </a>
      <h4 class="mt-3 mb-1">Welcome back!</h4>
      <p class="text-muted small">Sign in to continue learning</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2">
      <i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php render_flash(); ?>

    <form method="POST" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="email" class="form-label">Email address</label>
        <input type="email" name="email" id="email" class="form-control" placeholder="you@example.com"
               value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label d-flex justify-content-between">
          Password <a href="#" class="text-accent small">Forgot password?</a>
        </label>
        <div class="input-group">
          <input type="password" name="password" id="password" class="form-control" placeholder="Your password" required>
          <button type="button" class="btn btn-outline-secondary" onclick="togglePwd()"><i class="bi bi-eye" id="eye-icon"></i></button>
        </div>
      </div>
      <div class="mb-4 form-check">
        <input class="form-check-input" type="checkbox" id="remember">
        <label class="form-check-label text-muted small" for="remember">Keep me logged in</label>
      </div>
      <button type="submit" class="btn btn-accent w-100 py-2 fw-semibold">Sign In</button>
    </form>

    <div class="auth-divider">or</div>

    <div class="text-center">
      <p class="text-muted small">Don't have an account?
        <a href="/lms/register.php" class="text-accent fw-semibold">Sign up free</a>
      </p>
      <p class="text-muted small mt-2">
        <small>Demo: <code>student@lms.com</code> / <code>Pass@1234</code></small>
      </p>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
  const p = document.getElementById('password');
  const i = document.getElementById('eye-icon');
  if (p.type === 'password') { p.type = 'text'; i.className = 'bi bi-eye-slash'; }
  else { p.type = 'password'; i.className = 'bi bi-eye'; }
}
</script>
</body>
</html>
