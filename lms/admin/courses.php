<?php
/**
 * Admin — Manage Courses (approve / reject / delete)
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('admin', '/lms/admin/login.php');

// Handle GET quick actions (approve / reject)
if (isset($_GET['action'], $_GET['id'], $_GET['csrf'])) {
    if (!hash_equals(csrf_token(), $_GET['csrf'])) { http_response_code(403); die('Invalid CSRF'); }
    $cid    = (int)$_GET['id'];
    $action = $_GET['action'];
    if ($action === 'approve') {
        db_query($conn, "UPDATE courses SET status='approved' WHERE id=?", "i", [$cid]);
        set_flash('success', 'Course approved and published.');
    } elseif ($action === 'reject') {
        db_query($conn, "UPDATE courses SET status='rejected' WHERE id=?", "i", [$cid]);
        set_flash('warning', 'Course rejected.');
    }
    header('Location: /lms/admin/courses.php'); exit;
}

// Handle POST delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course'])) {
    verify_csrf();
    $cid = (int)$_POST['course_id'];
    db_query($conn, "DELETE FROM courses WHERE id=?", "i", [$cid]);
    set_flash('success', 'Course deleted.');
    header('Location: /lms/admin/courses.php'); exit;
}

// Handle POST feature toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_feature'])) {
    verify_csrf();
    $cid = (int)$_POST['course_id'];
    db_query($conn, "UPDATE courses SET is_featured = NOT is_featured WHERE id=?", "i", [$cid]);
    header('Location: /lms/admin/courses.php'); exit;
}

// Filters
$status_f = $_GET['status'] ?? '';
$q        = trim($_GET['q'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$per      = 15;

$where = ['1=1'];
$params = []; $types = '';
if ($status_f && in_array($status_f, ['pending','approved','rejected','draft'])) {
    $where[] = "c.status=?"; $params[] = $status_f; $types .= 's';
}
if ($q) {
    $like = "%$q%";
    $where[] = "(c.title LIKE ? OR u.name LIKE ?)";
    $params = array_merge($params, [$like, $like]); $types .= 'ss';
}
$where_sql = implode(' AND ', $where);

$total = (int)(db_fetch_one($conn,
    "SELECT COUNT(*) AS n FROM courses c JOIN users u ON u.id=c.instructor_id WHERE $where_sql",
    $types, $params)['n'] ?? 0);
$pag = paginate($total, $per, $page);

$courses = db_fetch_all($conn,
    "SELECT c.*, u.name AS instructor_name, cat.name AS category_name,
            COUNT(DISTINCT e.id) AS enrollment_count
     FROM courses c
     JOIN users u ON u.id=c.instructor_id
     JOIN categories cat ON cat.id=c.category_id
     LEFT JOIN enrollments e ON e.course_id=c.id
     WHERE $where_sql GROUP BY c.id
     ORDER BY c.created_at DESC
     LIMIT {$per} OFFSET {$pag['offset']}",
    $types, $params
);

$page_title = 'Manage Courses';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="container-fluid p-0">
  <div class="row g-0">
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-shield-lock-fill"></i></span>Admin</div>
      <div class="sidebar-section">Management</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/admin/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link active" href="/lms/admin/courses.php"><i class="bi bi-collection-play"></i>Courses</a>
        <a class="nav-link" href="/lms/admin/users.php"><i class="bi bi-people"></i>Users</a>
        <a class="nav-link" href="/lms/admin/categories.php"><i class="bi bi-tags"></i>Categories</a>
        <a class="nav-link" href="/lms/admin/coupons.php"><i class="bi bi-ticket-perforated"></i>Coupons</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>
    <div class="col-lg-10 p-4">
      <?php render_flash(); ?>
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-1">Manage Courses</h4>
          <p class="text-muted mb-0"><?= $total ?> courses</p>
        </div>
      </div>

      <!-- Filters -->
      <form class="d-flex flex-wrap gap-2 mb-4" method="GET">
        <input type="search" name="q" class="form-control" style="max-width:240px"
               placeholder="Search title or instructor…" value="<?= e($q) ?>">
        <select name="status" class="form-select" style="max-width:160px">
          <option value="">All Statuses</option>
          <?php foreach (['pending','approved','rejected','draft'] as $s): ?>
          <option value="<?= $s ?>" <?= $status_f === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-accent">Filter</button>
        <a href="/lms/admin/courses.php" class="btn btn-outline-secondary">Clear</a>
      </form>

      <div class="table-responsive">
        <table class="table lms-table align-middle">
          <thead><tr>
            <th>Course</th><th>Instructor</th><th>Category</th>
            <th>Price</th><th>Students</th><th>Status</th><th>Featured</th><th class="text-end">Actions</th>
          </tr></thead>
          <tbody>
            <?php foreach ($courses as $c): ?>
            <tr>
              <td>
                <div class="d-flex gap-2 align-items-center">
                  <img src="<?= thumbnail_url($c['thumbnail']) ?>"
                       style="width:56px;height:38px;object-fit:cover;border-radius:6px" alt="">
                  <span class="fw-semibold small"><?= e(mb_strimwidth($c['title'],0,45,'…')) ?></span>
                </div>
              </td>
              <td><small><?= e($c['instructor_name']) ?></small></td>
              <td><small><?= e($c['category_name']) ?></small></td>
              <td><?= $c['price'] > 0 ? '₹'.number_format($c['price']) : '<span class="text-success">Free</span>' ?></td>
              <td><?= $c['enrollment_count'] ?></td>
              <td><span class="badge badge-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span></td>
              <td>
                <form method="POST" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                  <button type="submit" name="toggle_feature"
                          class="btn btn-sm <?= $c['is_featured'] ? 'btn-warning' : 'btn-outline-secondary' ?>"
                          title="<?= $c['is_featured'] ? 'Unfeature' : 'Feature' ?>">
                    <i class="bi bi-star<?= $c['is_featured'] ? '-fill' : '' ?>"></i>
                  </button>
                </form>
              </td>
              <td class="text-end">
                <div class="d-flex gap-1 justify-content-end">
                  <?php if ($c['status'] === 'pending'): ?>
                  <a href="/lms/admin/courses.php?action=approve&id=<?= $c['id'] ?>&csrf=<?= csrf_token() ?>"
                     class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check2"></i></a>
                  <a href="/lms/admin/courses.php?action=reject&id=<?= $c['id'] ?>&csrf=<?= csrf_token() ?>"
                     class="btn btn-sm btn-warning" title="Reject"><i class="bi bi-x"></i></a>
                  <?php elseif ($c['status'] === 'approved'): ?>
                  <a href="/lms/admin/courses.php?action=reject&id=<?= $c['id'] ?>&csrf=<?= csrf_token() ?>"
                     class="btn btn-sm btn-outline-warning" title="Unpublish"><i class="bi bi-eye-slash"></i></a>
                  <?php elseif ($c['status'] === 'rejected'): ?>
                  <a href="/lms/admin/courses.php?action=approve&id=<?= $c['id'] ?>&csrf=<?= csrf_token() ?>"
                     class="btn btn-sm btn-outline-success" title="Re-approve"><i class="bi bi-check2"></i></a>
                  <?php endif; ?>
                  <a href="/lms/course.php?id=<?= $c['id'] ?>" target="_blank"
                     class="btn btn-sm btn-outline-secondary" title="Preview"><i class="bi bi-eye"></i></a>
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                    <button type="submit" name="delete_course"
                            class="btn btn-sm btn-outline-danger"
                            data-confirm="Permanently delete '<?= e(addslashes($c['title'])) ?>'?"
                            title="Delete"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination_links($pag['total_pages'], $pag['current_page'], '/lms/admin/courses.php?'.http_build_query(array_merge($_GET,['page'=>'']))) ?>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
