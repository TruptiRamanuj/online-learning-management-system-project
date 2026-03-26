<?php
/**
 * Student Dashboard
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('student', '/lms/login.php');

$uid = current_user_id();
$user = db_fetch_one($conn, "SELECT * FROM users WHERE id=?", "i", [$uid]);

// Enrolled courses with progress
$enrolled = db_fetch_all($conn,
    "SELECT c.*, cat.name AS category_name, u.name AS instructor_name, e.enrolled_at,
            (SELECT COUNT(*) FROM lessons WHERE course_id=c.id) AS total_lessons,
            (SELECT COUNT(*) FROM lesson_progress WHERE user_id=? AND course_id=c.id AND completed=1) AS done_lessons
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     JOIN categories cat ON cat.id = c.category_id
     JOIN users u ON u.id = c.instructor_id
     WHERE e.user_id = ?
     ORDER BY e.enrolled_at DESC",
    "ii", [$uid, $uid]
);

$stats = [
    'enrolled'  => count($enrolled),
    'completed' => count(array_filter($enrolled, fn($c) => $c['total_lessons'] > 0 && $c['done_lessons'] >= $c['total_lessons'])),
    'in_progress' => count(array_filter($enrolled, fn($c) => $c['done_lessons'] > 0 && $c['done_lessons'] < $c['total_lessons'])),
];

$page_title = 'My Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid p-0">
  <div class="row g-0">
    <!-- Sidebar -->
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo">
        <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
        LearnHub
      </div>
      <div class="sidebar-section">Student</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link active" href="/lms/student/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link" href="/lms/student/courses.php"><i class="bi bi-play-circle"></i>My Courses</a>
        <a class="nav-link" href="/lms/student/wishlist.php"><i class="bi bi-heart"></i>Wishlist</a>
        <a class="nav-link" href="/lms/profile.php"><i class="bi bi-person"></i>Profile</a>
      </nav>
      <div class="sidebar-section mt-4">Explore</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/courses.php"><i class="bi bi-compass"></i>Browse Courses</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>

    <!-- Main -->
    <div class="col-lg-10 p-4">
      <!-- Mobile nav -->
      <div class="d-lg-none mb-3 d-flex gap-2 flex-wrap">
        <a href="/lms/student/courses.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-play-circle me-1"></i>My Courses</a>
        <a href="/lms/student/wishlist.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-heart me-1"></i>Wishlist</a>
        <a href="/lms/logout.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
      </div>

      <?php render_flash(); ?>

      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-1">Welcome back, <?= e($user['name']) ?>! 👋</h4>
          <p class="text-muted mb-0">Continue your learning journey</p>
        </div>
        <a href="/lms/courses.php" class="btn btn-accent d-none d-md-inline-flex"><i class="bi bi-plus me-1"></i>Find Courses</a>
      </div>

      <!-- Stats -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
          <div class="dash-card">
            <div class="icon-box bg-accent bg-opacity-10 text-accent"><i class="bi bi-book"></i></div>
            <div><div class="dash-num"><?= $stats['enrolled'] ?></div><div class="dash-lbl">Enrolled Courses</div></div>
          </div>
        </div>
        <div class="col-6 col-md-4">
          <div class="dash-card">
            <div class="icon-box" style="background:#e6f9f0;color:#27ae60"><i class="bi bi-check-circle"></i></div>
            <div><div class="dash-num"><?= $stats['completed'] ?></div><div class="dash-lbl">Completed</div></div>
          </div>
        </div>
        <div class="col-6 col-md-4">
          <div class="dash-card">
            <div class="icon-box" style="background:#fff3e0;color:#e67e22"><i class="bi bi-play-circle"></i></div>
            <div><div class="dash-num"><?= $stats['in_progress'] ?></div><div class="dash-lbl">In Progress</div></div>
          </div>
        </div>
      </div>

      <!-- Enrolled courses -->
      <h5 class="fw-bold mb-3">My Courses</h5>
      <?php if (empty($enrolled)): ?>
      <div class="text-center py-5 border rounded-lms">
        <i class="bi bi-journal-x fs-1 text-muted d-block mb-2"></i>
        <h6>You haven't enrolled in any course yet.</h6>
        <a href="/lms/courses.php" class="btn btn-accent mt-2">Explore Courses</a>
      </div>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($enrolled as $c):
          $progress = $c['total_lessons'] > 0 ? round($c['done_lessons'] / $c['total_lessons'] * 100) : 0;
        ?>
        <div class="col-md-6 col-xl-4">
          <div class="course-card">
            <div class="card-img-wrapper">
              <a href="/lms/student/learn.php?course=<?= $c['id'] ?>">
                <img src="<?= thumbnail_url($c['thumbnail']) ?>" alt="<?= e($c['title']) ?>" class="card-img-top">
              </a>
            </div>
            <div class="card-body d-flex flex-column">
              <small class="text-accent fw-semibold"><?= e($c['category_name']) ?></small>
              <h6 class="card-title mt-1"><a href="/lms/student/learn.php?course=<?= $c['id'] ?>"><?= e($c['title']) ?></a></h6>
              <small class="text-muted mb-2">by <?= e($c['instructor_name']) ?></small>
              <!-- Progress -->
              <div class="mb-1 d-flex justify-content-between small">
                <span class="text-muted"><?= $c['done_lessons'] ?>/<?= $c['total_lessons'] ?> lessons</span>
                <span class="fw-semibold"><?= $progress ?>%</span>
              </div>
              <div class="progress" style="height:6px">
                <div class="progress-bar progress-bar-accent" style="width:<?= $progress ?>%" role="progressbar"></div>
              </div>
              <div class="mt-auto pt-3">
                <a href="/lms/student/learn.php?course=<?= $c['id'] ?>" class="btn btn-sm btn-accent w-100">
                  <?= $progress === 0 ? 'Start Learning' : ($progress === 100 ? 'Review Course' : 'Continue') ?>
                </a>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
