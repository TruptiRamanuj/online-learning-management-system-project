<?php
/**
 * Instructor — View Students
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('instructor', '/lms/login.php');

$uid  = current_user_id();
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 15;

$total = (int)(db_fetch_one($conn,
    "SELECT COUNT(DISTINCT e.user_id) AS n FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE c.instructor_id=?",
    "i", [$uid])['n'] ?? 0);
$pag = paginate($total, $per, $page);

$students = db_fetch_all($conn,
    "SELECT u.id, u.name, u.email, u.created_at,
            COUNT(DISTINCT e.course_id) AS courses_enrolled,
            MIN(e.enrolled_at) AS first_enrolled,
            GROUP_CONCAT(DISTINCT c.title ORDER BY c.title SEPARATOR ', ') AS course_names
     FROM enrollments e
     JOIN courses c ON c.id=e.course_id
     JOIN users u ON u.id=e.user_id
     WHERE c.instructor_id=?
     GROUP BY u.id
     ORDER BY first_enrolled DESC
     LIMIT {$per} OFFSET {$pag['offset']}",
    "i", [$uid]
);

$page_title = 'My Students';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="container-fluid p-0">
  <div class="row g-0">
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>LearnHub</div>
      <div class="sidebar-section">Instructor</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/instructor/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link" href="/lms/instructor/courses.php"><i class="bi bi-collection-play"></i>My Courses</a>
        <a class="nav-link" href="/lms/instructor/create-course.php"><i class="bi bi-plus-circle"></i>New Course</a>
        <a class="nav-link active" href="/lms/instructor/students.php"><i class="bi bi-people"></i>Students</a>
        <a class="nav-link" href="/lms/instructor/earnings.php"><i class="bi bi-cash-stack"></i>Earnings</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>
    <div class="col-lg-10 p-4">
      <h4 class="fw-bold mb-1">My Students</h4>
      <p class="text-muted mb-4"><?= $total ?> unique student<?= $total !== 1 ? 's' : '' ?> across all courses</p>

      <?php if (empty($students)): ?>
      <div class="text-center py-5 border rounded-lms">
        <i class="bi bi-people fs-1 text-muted d-block mb-2"></i>
        <h6>No students yet. Publish a course to get started!</h6>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table lms-table">
          <thead><tr>
            <th>Student</th>
            <th>Email</th>
            <th>Courses</th>
            <th>Enrolled On</th>
          </tr></thead>
          <tbody>
            <?php foreach ($students as $s): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar-sm" style="width:34px;height:34px;font-size:.85rem"><?= strtoupper(substr($s['name'],0,1)) ?></div>
                  <span class="fw-semibold small"><?= e($s['name']) ?></span>
                </div>
              </td>
              <td><small class="text-muted"><?= e($s['email']) ?></small></td>
              <td>
                <span class="badge bg-accent"><?= $s['courses_enrolled'] ?></span>
                <small class="text-muted ms-1 d-none d-lg-inline"><?= e(mb_strimwidth($s['course_names'], 0, 50, '…')) ?></small>
              </td>
              <td><small class="text-muted"><?= date('d M Y', strtotime($s['first_enrolled'])) ?></small></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination_links($pag['total_pages'], $pag['current_page'], '/lms/instructor/students.php?') ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
