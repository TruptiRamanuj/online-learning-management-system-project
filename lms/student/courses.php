<?php
/**
 * Student — All Enrolled Courses
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('student', '/lms/login.php');

$uid  = current_user_id();
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 9;

$total_row = db_fetch_one($conn,
    "SELECT COUNT(*) AS n FROM enrollments WHERE user_id=?", "i", [$uid]);
$total = (int)($total_row['n'] ?? 0);
$pag   = paginate($total, $per, $page);

$courses = db_fetch_all($conn,
    "SELECT c.*, cat.name AS category_name, u.name AS instructor_name, e.enrolled_at,
            (SELECT COUNT(*) FROM lessons WHERE course_id=c.id) AS total_lessons,
            (SELECT COUNT(*) FROM lesson_progress WHERE user_id={$uid} AND course_id=c.id AND completed=1) AS done_lessons
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     JOIN categories cat ON cat.id = c.category_id
     JOIN users u ON u.id = c.instructor_id
     WHERE e.user_id = ?
     ORDER BY e.enrolled_at DESC
     LIMIT {$per} OFFSET {$pag['offset']}",
    "i", [$uid]
);

$page_title = 'My Courses';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid p-0">
  <div class="row g-0">
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>LearnHub</div>
      <div class="sidebar-section">Student</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/student/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link active" href="/lms/student/courses.php"><i class="bi bi-play-circle"></i>My Courses</a>
        <a class="nav-link" href="/lms/student/wishlist.php"><i class="bi bi-heart"></i>Wishlist</a>
        <a class="nav-link" href="/lms/profile.php"><i class="bi bi-person"></i>Profile</a>
      </nav>
      <div class="sidebar-section mt-4">Explore</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/courses.php"><i class="bi bi-compass"></i>Browse Courses</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>

    <div class="col-lg-10 p-4">
      <?php render_flash(); ?>
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-1">My Courses</h4>
          <p class="text-muted mb-0"><?= $total ?> enrolled course<?= $total !== 1 ? 's' : '' ?></p>
        </div>
        <a href="/lms/courses.php" class="btn btn-accent"><i class="bi bi-plus me-1"></i>Find More</a>
      </div>

      <?php if (empty($courses)): ?>
      <div class="text-center py-5 border rounded-lms">
        <i class="bi bi-journal-x fs-1 text-muted d-block mb-2"></i>
        <h6>You haven't enrolled in any course yet.</h6>
        <a href="/lms/courses.php" class="btn btn-accent mt-2">Explore Courses</a>
      </div>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($courses as $c):
          $progress = $c['total_lessons'] > 0 ? round($c['done_lessons'] / $c['total_lessons'] * 100) : 0;
        ?>
        <div class="col-md-6 col-xl-4">
          <div class="course-card">
            <div class="card-img-wrapper">
              <a href="/lms/student/learn.php?course=<?= $c['id'] ?>">
                <img src="<?= thumbnail_url($c['thumbnail']) ?>" alt="<?= e($c['title']) ?>" class="card-img-top" loading="lazy">
              </a>
              <?php if ($progress === 100): ?>
              <span class="badge bg-success position-absolute top-0 start-0 m-2"><i class="bi bi-check2-circle me-1"></i>Completed</span>
              <?php endif; ?>
            </div>
            <div class="card-body d-flex flex-column">
              <small class="text-accent fw-semibold"><?= e($c['category_name']) ?></small>
              <h6 class="card-title mt-1">
                <a href="/lms/student/learn.php?course=<?= $c['id'] ?>"><?= e($c['title']) ?></a>
              </h6>
              <small class="text-muted mb-2">by <?= e($c['instructor_name']) ?></small>
              <div class="mb-1 d-flex justify-content-between small">
                <span class="text-muted"><?= $c['done_lessons'] ?>/<?= $c['total_lessons'] ?> lessons</span>
                <span class="fw-semibold"><?= $progress ?>%</span>
              </div>
              <div class="progress mb-3" style="height:6px">
                <div class="progress-bar progress-bar-accent" style="width:<?= $progress ?>%"></div>
              </div>
              <div class="d-flex gap-2 mt-auto">
                <a href="/lms/student/learn.php?course=<?= $c['id'] ?>" class="btn btn-sm btn-accent flex-fill">
                  <?= $progress === 0 ? 'Start' : ($progress === 100 ? 'Review' : 'Continue') ?>
                </a>
                <a href="/lms/course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary">Details</a>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="mt-4">
        <?= pagination_links($pag['total_pages'], $pag['current_page'], '/lms/student/courses.php?') ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
