<?php
/**
 * Registration Page — Student or Instructor
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) { header('Location: /lms/index.php'); exit; }

$error   = '';
$success = '';
$role    = in_array($_GET['role'] ?? '', ['student','instructor']) ? $_GET['role'] : 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');
    $role     = in_array($_POST['role'] ?? '', ['student','instructor']) ? $_POST['role'] : 'student';

    // Validation
    if (!$name || !$email || !$password || !$confirm) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (db_fetch_one($conn, "SELECT id FROM users WHERE email=?", "s", [$email])) {
        $error = 'An account with this email already exists.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $uid  = db_insert($conn,
            "INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)",
            "ssss", [$name, $email, $hash, $role]);
        $user = db_fetch_one($conn, "SELECT * FROM users WHERE id=?", "i", [$uid]);
        auth_login($user);
        set_flash('success', "Welcome to LearnHub, $name! 🎉");
        header('Location: /lms/' . ($role === 'instructor' ? 'instructor' : 'student') . '/dashboard.php');
        exit;
    }
}

$page_title = 'Create Account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?> — LearnHub</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@400;600;700&display=swap">
<link rel="stylesheet" href="/lms/assets/css/main.css">
</head>
<body class="auth-page">
<div class="container">
  <div class="auth-card mx-auto" style="max-width:480px">
    <div class="text-center mb-4">
      <a href="/lms/index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none">
        <span class="brand-icon" style="width:42px;height:42px;background:var(--accent);border-radius:10px;display:grid;place-items:center;color:#fff;font-size:1.3rem"><i class="bi bi-mortarboard-fill"></i></span>
        <span style="font-family:'Sora',sans-serif;font-size:1.4rem;font-weight:700;color:#1c1d1f">Learn<span style="color:var(--accent)">Hub</span></span>
      </a>
      <h4 class="mt-3 mb-1">Create your account</h4>
      <p class="text-muted small">Join thousands of learners today — free!</p>
    </div>

    <!-- Role toggle -->
    <div class="d-flex rounded-pill border overflow-hidden mb-4">
      <button type="button" class="btn flex-fill py-2 <?= $role === 'student' ? 'btn-accent' : 'btn-light' ?>"
              onclick="setRole('student')">
        <i class="bi bi-person-check me-1"></i>I want to learn
      </button>
      <button type="button" class="btn flex-fill py-2 <?= $role === 'instructor' ? 'btn-accent' : 'btn-light' ?>"
              onclick="setRole('instructor')">
        <i class="bi bi-camera-video me-1"></i>I want to teach
      </button>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show py-2">
      <i class="bi bi-exclamation-circle me-2"></i><?= e($error) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="role" id="role-field" value="<?= e($role) ?>">
      <div class="mb-3">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" class="form-control" placeholder="John Doe"
               value="<?= e($_POST['name'] ?? '') ?>" required autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com"
               value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="At least 6 characters" required>
      </div>
      <div class="mb-4">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="confirm" class="form-control" placeholder="Repeat password" required>
      </div>
      <p class="text-muted small mb-3">By signing up, you agree to our <a href="#" class="text-accent">Terms</a> and <a href="#" class="text-accent">Privacy Policy</a>.</p>
      <button type="submit" class="btn btn-accent w-100 py-2 fw-semibold">Create Account</button>
    </form>
    <div class="text-center mt-3">
      <p class="text-muted small">Already have an account? <a href="/lms/login.php" class="text-accent fw-semibold">Sign in</a></p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setRole(role) {
  document.getElementById('role-field').value = role;
  document.querySelectorAll('.d-flex.rounded-pill button').forEach((btn, i) => {
    const isStudent = role === 'student';
    btn.className = 'btn flex-fill py-2 ' + ((i === 0) === isStudent ? 'btn-accent' : 'btn-light');
  });
}
</script>
</body>
</html>
