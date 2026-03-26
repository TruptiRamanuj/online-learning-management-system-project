<?php
/**
 * Admin Dashboard — Platform Statistics
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('admin', '/lms/admin/login.php');

// Platform stats
$stats = [
    'students'    => (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM users WHERE role='student'")['n'] ?? 0),
    'instructors' => (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM users WHERE role='instructor'")['n'] ?? 0),
    'courses'     => (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM courses WHERE status='approved'")['n'] ?? 0),
    'pending'     => (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM courses WHERE status='pending'")['n'] ?? 0),
    'enrollments' => (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM enrollments")['n'] ?? 0),
    'revenue'     => (float)(db_fetch_one($conn, "SELECT COALESCE(SUM(amount_paid),0) AS n FROM enrollments")['n'] ?? 0),
    'reviews'     => (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM reviews")['n'] ?? 0),
    'lessons'     => (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM lessons")['n'] ?? 0),
];

// Recent pending courses
$pending = db_fetch_all($conn,
    "SELECT c.*, u.name AS instructor_name, cat.name AS category_name
     FROM courses c JOIN users u ON u.id=c.instructor_id JOIN categories cat ON cat.id=c.category_id
     WHERE c.status='pending' ORDER BY c.created_at DESC LIMIT 5"
);

// Recent registrations
$new_users = db_fetch_all($conn,
    "SELECT * FROM users ORDER BY created_at DESC LIMIT 8"
);

$page_title = 'Admin Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid p-0">
  <div class="row g-0">
    <!-- Admin Sidebar -->
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-shield-lock-fill"></i></span>Admin</div>
      <div class="sidebar-section">Management</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link active" href="/lms/admin/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link" href="/lms/admin/courses.php"><i class="bi bi-collection-play"></i>Courses</a>
        <a class="nav-link" href="/lms/admin/users.php"><i class="bi bi-people"></i>Users</a>
        <a class="nav-link" href="/lms/admin/categories.php"><i class="bi bi-tags"></i>Categories</a>
        <a class="nav-link" href="/lms/admin/coupons.php"><i class="bi bi-ticket-perforated"></i>Coupons</a>
      </nav>
      <div class="sidebar-section mt-4">Account</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/index.php"><i class="bi bi-house"></i>View Site</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>

    <!-- Main -->
    <div class="col-lg-10 p-4">
      <!-- Mobile nav -->
      <div class="d-lg-none mb-3 d-flex gap-2 flex-wrap small">
        <a href="/lms/admin/courses.php" class="btn btn-sm btn-outline-secondary">Courses</a>
        <a href="/lms/admin/users.php" class="btn btn-sm btn-outline-secondary">Users</a>
        <a href="/lms/admin/categories.php" class="btn btn-sm btn-outline-secondary">Categories</a>
        <a href="/lms/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
      </div>

      <?php render_flash(); ?>

      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-1">Platform Dashboard</h4>
          <p class="text-muted mb-0">Overview of LearnHub activity</p>
        </div>
        <?php if ($stats['pending'] > 0): ?>
        <a href="/lms/admin/courses.php?status=pending" class="btn btn-warning">
          <i class="bi bi-hourglass-split me-1"></i><?= $stats['pending'] ?> Pending
        </a>
        <?php endif; ?>
      </div>

      <!-- Stats grid -->
      <div class="row g-3 mb-4">
        <?php $cards = [
          ['Students',    $stats['students'],    'bi-person-check','#e8f4fd','#2980b9'],
          ['Instructors', $stats['instructors'],  'bi-camera-video','#f0e6ff','#a435f0'],
          ['Courses',     $stats['courses'],      'bi-book',        '#e6f9f0','#27ae60'],
          ['Enrollments', $stats['enrollments'],  'bi-people',      '#fff3e0','#e67e22'],
          ['Revenue',     '₹'.number_format($stats['revenue']),'bi-currency-rupee','#fef9e7','#f1c40f'],
          ['Reviews',     $stats['reviews'],      'bi-star',        '#fde8e8','#e74c3c'],
          ['Lessons',     $stats['lessons'],      'bi-play-circle', '#e8f4fd','#3498db'],
          ['Pending',     $stats['pending'],      'bi-hourglass',   '#fff3e0','#e67e22'],
        ]; foreach ($cards as $card): ?>
        <div class="col-6 col-md-3">
          <div class="dash-card">
            <div class="icon-box" style="background:<?= $card[3] ?>;color:<?= $card[4] ?>">
              <i class="bi <?= $card[2] ?>"></i>
            </div>
            <div>
              <div class="dash-num"><?= $card[1] ?></div>
              <div class="dash-lbl"><?= $card[0] ?></div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="row g-4">
        <!-- Pending courses -->
        <div class="col-lg-7">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Courses Pending Review</h5>
            <a href="/lms/admin/courses.php" class="text-accent small">View All →</a>
          </div>
          <?php if (empty($pending)): ?>
          <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>No courses pending review. All caught up!</div>
          <?php else: ?>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($pending as $c): ?>
            <div class="d-flex align-items-center gap-3 border rounded-lms p-3">
              <img src="<?= thumbnail_url($c['thumbnail']) ?>" style="width:70px;height:48px;object-fit:cover;border-radius:8px" alt="">
              <div class="flex-grow-1 min-width-0">
                <div class="fw-semibold small text-truncate"><?= e($c['title']) ?></div>
                <small class="text-muted">by <?= e($c['instructor_name']) ?> • <?= e($c['category_name']) ?></small>
              </div>
              <div class="d-flex gap-1 flex-shrink-0">
                <a href="/lms/admin/courses.php?action=approve&id=<?= $c['id'] ?>&csrf=<?= csrf_token() ?>"
                   class="btn btn-sm btn-success" title="Approve">
                  <i class="bi bi-check2"></i>
                </a>
                <a href="/lms/admin/courses.php?action=reject&id=<?= $c['id'] ?>&csrf=<?= csrf_token() ?>"
                   class="btn btn-sm btn-danger" title="Reject">
                  <i class="bi bi-x"></i>
                </a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Recent users -->
        <div class="col-lg-5">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Recent Registrations</h5>
            <a href="/lms/admin/users.php" class="text-accent small">View All →</a>
          </div>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($new_users as $u): ?>
            <div class="d-flex align-items-center gap-2 border rounded-lms p-2">
              <div class="avatar-sm flex-shrink-0" style="width:32px;height:32px;font-size:.8rem">
                <?= strtoupper(substr($u['name'], 0, 1)) ?>
              </div>
              <div class="flex-grow-1 min-width-0">
                <div class="small fw-semibold text-truncate"><?= e($u['name']) ?></div>
                <small class="text-muted"><?= e($u['email']) ?></small>
              </div>
              <span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : ($u['role'] === 'instructor' ? 'bg-accent' : 'bg-secondary') ?> flex-shrink-0">
                <?= ucfirst($u['role']) ?>
              </span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
