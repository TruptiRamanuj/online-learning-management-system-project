<?php
/**
 * Instructor — My Courses List
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('instructor', '/lms/login.php');

$uid = current_user_id();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course'])) {
    verify_csrf();
    $cid = (int)$_POST['course_id'];
    // Verify ownership
    $own = db_fetch_one($conn, "SELECT id FROM courses WHERE id=? AND instructor_id=?", "ii", [$cid, $uid]);
    if ($own) {
        db_query($conn, "DELETE FROM courses WHERE id=?", "i", [$cid]);
        set_flash('success', 'Course deleted successfully.');
    } else {
        set_flash('error', 'Unauthorized.');
    }
    header('Location: /lms/instructor/courses.php'); exit;
}

$page  = max(1, (int)($_GET['page'] ?? 1));
$per   = 10;
$total = (int)(db_fetch_one($conn,
    "SELECT COUNT(*) AS n FROM courses WHERE instructor_id=?", "i", [$uid])['n'] ?? 0);
$pag   = paginate($total, $per, $page);

$courses = db_fetch_all($conn,
    "SELECT c.*, cat.name AS category_name,
            COUNT(DISTINCT e.id) AS enrollment_count,
            COALESCE(SUM(e.amount_paid),0) AS total_revenue,
            COALESCE(AVG(r.rating),0) AS avg_rating
     FROM courses c
     JOIN categories cat ON cat.id=c.category_id
     LEFT JOIN enrollments e ON e.course_id=c.id
     LEFT JOIN reviews r ON r.course_id=c.id
     WHERE c.instructor_id=?
     GROUP BY c.id ORDER BY c.created_at DESC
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
      <div class="sidebar-section">Instructor</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/instructor/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link active" href="/lms/instructor/courses.php"><i class="bi bi-collection-play"></i>My Courses</a>
        <a class="nav-link" href="/lms/instructor/create-course.php"><i class="bi bi-plus-circle"></i>New Course</a>
        <a class="nav-link" href="/lms/instructor/students.php"><i class="bi bi-people"></i>Students</a>
        <a class="nav-link" href="/lms/instructor/earnings.php"><i class="bi bi-cash-stack"></i>Earnings</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>

    <div class="col-lg-10 p-4">
      <?php render_flash(); ?>
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-1">My Courses</h4>
          <p class="text-muted mb-0"><?= $total ?> total course<?= $total !== 1 ? 's' : '' ?></p>
        </div>
        <a href="/lms/instructor/create-course.php" class="btn btn-accent"><i class="bi bi-plus me-1"></i>New Course</a>
      </div>

      <?php if (empty($courses)): ?>
      <div class="text-center py-5 border rounded-lms">
        <i class="bi bi-camera-video fs-1 text-muted d-block mb-2"></i>
        <h6>No courses yet.</h6>
        <a href="/lms/instructor/create-course.php" class="btn btn-accent mt-2">Create Your First Course</a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table lms-table align-middle">
          <thead>
            <tr>
              <th>Course</th>
              <th>Status</th>
              <th>Students</th>
              <th>Revenue</th>
              <th>Rating</th>
              <th>Price</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($courses as $c): ?>
            <tr>
              <td>
                <div class="d-flex gap-3 align-items-center">
                  <img src="<?= thumbnail_url($c['thumbnail']) ?>" style="width:60px;height:40px;object-fit:cover;border-radius:6px" alt="">
                  <div>
                    <div class="fw-semibold small"><?= e(mb_strimwidth($c['title'], 0, 50, '…')) ?></div>
                    <small class="text-muted"><?= e($c['category_name']) ?></small>
                  </div>
                </div>
              </td>
              <td>
                <span class="badge badge-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span>
              </td>
              <td><i class="bi bi-people text-muted me-1"></i><?= $c['enrollment_count'] ?></td>
              <td class="fw-semibold text-success">₹<?= number_format($c['total_revenue']) ?></td>
              <td><?= number_format($c['avg_rating'], 1) ?> <i class="bi bi-star-fill text-warning"></i></td>
              <td><?= $c['price'] > 0 ? '₹' . number_format($c['price']) : '<span class="text-success">Free</span>' ?></td>
              <td class="text-end">
                <div class="d-flex gap-1 justify-content-end">
                  <a href="/lms/instructor/edit-course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="/lms/course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Preview" target="_blank">
                    <i class="bi bi-eye"></i>
                  </a>
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                    <button type="submit" name="delete_course" class="btn btn-sm btn-outline-danger"
                            data-confirm="Delete '<?= e(addslashes($c['title'])) ?>'? This cannot be undone."
                            title="Delete">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination_links($pag['total_pages'], $pag['current_page'], '/lms/instructor/courses.php?') ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
