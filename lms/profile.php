<?php
/**
 * User Profile — editable for all roles
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_login('/lms/login.php');

$uid  = current_user_id();
$user = db_fetch_one($conn, "SELECT * FROM users WHERE id=?", "i", [$uid]);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name    = trim($_POST['name']    ?? '');
    $bio     = trim($_POST['bio']     ?? '');
    $new_pw  = trim($_POST['new_password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if (!$name) $errors[] = 'Name is required.';

    if ($new_pw) {
        if (strlen($new_pw) < 6) $errors[] = 'New password must be at least 6 characters.';
        elseif ($new_pw !== $confirm) $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        if ($new_pw) {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT);
            db_query($conn, "UPDATE users SET name=?, bio=?, password=? WHERE id=?", "sssi", [$name, $bio, $hash, $uid]);
        } else {
            db_query($conn, "UPDATE users SET name=?, bio=? WHERE id=?", "ssi", [$name, $bio, $uid]);
        }
        $_SESSION['user_name'] = $name;
        set_flash('success', 'Profile updated successfully!');
        header('Location: /lms/profile.php'); exit;
    }
    $user = array_merge($user, ['name' => $name, 'bio' => $bio]);
}

$page_title = 'My Profile';
include __DIR__ . '/includes/header.php';
?>
<div class="container py-5" style="max-width:680px">
  <?php render_flash(); ?>
  <div class="card border-0 shadow-sm rounded-lms">
    <div class="card-body p-4 p-md-5">
      <div class="d-flex align-items-center gap-3 mb-4">
        <div class="avatar-sm" style="width:64px;height:64px;font-size:1.6rem;flex-shrink:0">
          <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>
        <div>
          <h4 class="fw-bold mb-0"><?= e($user['name']) ?></h4>
          <span class="badge <?= $user['role']==='admin' ? 'bg-danger' : ($user['role']==='instructor' ? 'bg-accent' : 'bg-secondary') ?>">
            <?= ucfirst($user['role']) ?>
          </span>
        </div>
      </div>

      <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
          <small class="text-muted">Email cannot be changed.</small>
        </div>
        <div class="mb-3">
          <label class="form-label">Bio / About Me</label>
          <textarea name="bio" class="form-control" rows="3" placeholder="Tell students about yourself…"><?= e($user['bio'] ?? '') ?></textarea>
        </div>
        <hr class="my-4">
        <h6 class="fw-bold mb-3">Change Password <span class="text-muted fw-normal small">(leave blank to keep current)</span></h6>
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" minlength="6">
        </div>
        <div class="mb-4">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control">
        </div>
        <div class="d-flex gap-3">
          <button type="submit" class="btn btn-accent px-4 fw-semibold">Save Changes</button>
          <a href="javascript:history.back()" class="btn btn-outline-secondary px-4">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
