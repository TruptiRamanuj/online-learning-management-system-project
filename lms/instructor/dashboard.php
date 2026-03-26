<?php
/**
 * Instructor Dashboard
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('instructor', '/lms/login.php');

$uid  = current_user_id();
$user = db_fetch_one($conn, "SELECT * FROM users WHERE id=?", "i", [$uid]);

// Stats
$my_courses = db_fetch_one($conn,
    "SELECT COUNT(*) AS n FROM courses WHERE instructor_id=?", "i", [$uid])['n'] ?? 0;
$total_students = db_fetch_one($conn,
    "SELECT COUNT(DISTINCT e.user_id) AS n FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE c.instructor_id=?",
    "i", [$uid])['n'] ?? 0;
$total_revenue = db_fetch_one($conn,
    "SELECT COALESCE(SUM(e.amount_paid),0) AS n FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE c.instructor_id=?",
    "i", [$uid])['n'] ?? 0;
$pending_courses = db_fetch_one($conn,
    "SELECT COUNT(*) AS n FROM courses WHERE instructor_id=? AND status='pending'", "i", [$uid])['n'] ?? 0;

// Recent courses
$courses = db_fetch_all($conn,
    "SELECT c.*, cat.name AS category_name,
            COUNT(DISTINCT e.id) AS enrollment_count,
            COALESCE(AVG(r.rating),0) AS avg_rating
     FROM courses c
     JOIN categories cat ON cat.id=c.category_id
     LEFT JOIN enrollments e ON e.course_id=c.id
     LEFT JOIN reviews r ON r.course_id=c.id
     WHERE c.instructor_id=?
     GROUP BY c.id ORDER BY c.created_at DESC LIMIT 6",
    "i", [$uid]
);

// Recent enrollments
$recent_enrollments = db_fetch_all($conn,
    "SELECT u.name AS student_name, c.title AS course_title, e.enrolled_at, e.amount_paid
     FROM enrollments e
     JOIN users u ON u.id=e.user_id
     JOIN courses c ON c.id=e.course_id
     WHERE c.instructor_id=?
     ORDER BY e.enrolled_at DESC LIMIT 8",
    "i", [$uid]
);

$page_title = 'Instructor Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid p-0">
  <div class="row g-0">
    <!-- Sidebar -->
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>LearnHub</div>
      <div class="sidebar-section">Instructor</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link active" href="/lms/instructor/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link" href="/lms/instructor/courses.php"><i class="bi bi-collection-play"></i>My Courses</a>
        <a class="nav-link" href="/lms/instructor/create-course.php"><i class="bi bi-plus-circle"></i>New Course</a>
        <a class="nav-link" href="/lms/instructor/students.php"><i class="bi bi-people"></i>Students</a>
        <a class="nav-link" href="/lms/instructor/earnings.php"><i class="bi bi-cash-stack"></i>Earnings</a>
        <a class="nav-link" href="/lms/profile.php"><i class="bi bi-person"></i>Profile</a>
      </nav>
      <div class="sidebar-section mt-4">Platform</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/courses.php"><i class="bi bi-compass"></i>Browse</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>

    <!-- Main -->
    <div class="col-lg-10 p-4">
      <!-- Mobile nav -->
      <div class="d-lg-none mb-3 d-flex gap-2 flex-wrap">
        <a href="/lms/instructor/courses.php" class="btn btn-sm btn-outline-secondary">My Courses</a>
        <a href="/lms/instructor/create-course.php" class="btn btn-sm btn-accent">+ New Course</a>
        <a href="/lms/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
      </div>

      <?php render_flash(); ?>

      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-1">Welcome, <?= e($user['name']) ?>! 👋</h4>
          <p class="text-muted mb-0">Manage your courses and track student progress</p>
        </div>
        <a href="/lms/instructor/create-course.php" class="btn btn-accent d-none d-md-inline-flex">
          <i class="bi bi-plus me-1"></i>Create Course
        </a>
      </div>

      <!-- Stats row -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
          <div class="dash-card">
            <div class="icon-box bg-accent bg-opacity-10 text-accent"><i class="bi bi-collection-play"></i></div>
            <div><div class="dash-num"><?= $my_courses ?></div><div class="dash-lbl">Total Courses</div></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="dash-card">
            <div class="icon-box" style="background:#e8f4fd;color:#2980b9"><i class="bi bi-people"></i></div>
            <div><div class="dash-num"><?= number_format($total_students) ?></div><div class="dash-lbl">Students</div></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="dash-card">
            <div class="icon-box" style="background:#e6f9f0;color:#27ae60"><i class="bi bi-currency-rupee"></i></div>
            <div><div class="dash-num">₹<?= number_format($total_revenue) ?></div><div class="dash-lbl">Total Earnings</div></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="dash-card">
            <div class="icon-box" style="background:#fff3e0;color:#e67e22"><i class="bi bi-hourglass-split"></i></div>
            <div><div class="dash-num"><?= $pending_courses ?></div><div class="dash-lbl">Pending Review</div></div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- My Courses -->
        <div class="col-lg-8">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">My Courses</h5>
            <a href="/lms/instructor/courses.php" class="text-accent small">View All →</a>
          </div>
          <?php if (empty($courses)): ?>
          <div class="text-center py-5 border rounded-lms">
            <i class="bi bi-camera-video fs-1 text-muted d-block mb-2"></i>
            <h6>No courses yet. Create your first!</h6>
            <a href="/lms/instructor/create-course.php" class="btn btn-accent mt-2">Create Course</a>
          </div>
          <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($courses as $c): ?>
            <div class="d-flex gap-3 align-items-center border rounded-lms p-3">
              <img src="<?= thumbnail_url($c['thumbnail']) ?>" style="width:80px;height:54px;object-fit:cover;border-radius:8px" alt="">
              <div class="flex-grow-1 min-width-0">
                <div class="fw-semibold small text-truncate"><?= e($c['title']) ?></div>
                <small class="text-muted"><?= e($c['category_name']) ?> • <?= $c['enrollment_count'] ?> students</small>
              </div>
              <div class="text-end flex-shrink-0">
                <span class="badge badge-<?= $c['status'] ?> d-block mb-1"><?= ucfirst($c['status']) ?></span>
                <?= star_rating((float)$c['avg_rating'], false) ?>
              </div>
              <div class="flex-shrink-0">
                <a href="/lms/instructor/edit-course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Recent Enrollments -->
        <div class="col-lg-4">
          <h5 class="fw-bold mb-3">Recent Enrollments</h5>
          <?php if (empty($recent_enrollments)): ?>
          <p class="text-muted small">No enrollments yet.</p>
          <?php else: ?>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($recent_enrollments as $en): ?>
            <div class="border rounded-lms p-2 d-flex gap-2 align-items-center">
              <div class="avatar-sm flex-shrink-0" style="width:32px;height:32px;font-size:.8rem">
                <?= strtoupper(substr($en['student_name'], 0, 1)) ?>
              </div>
              <div class="flex-grow-1 min-width-0">
                <div class="small fw-semibold text-truncate"><?= e($en['student_name']) ?></div>
                <small class="text-muted text-truncate d-block"><?= e(mb_strimwidth($en['course_title'], 0, 30, '…')) ?></small>
              </div>
              <small class="text-success fw-semibold flex-shrink-0">
                <?= $en['amount_paid'] > 0 ? '₹' . number_format($en['amount_paid']) : 'Free' ?>
              </small>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
