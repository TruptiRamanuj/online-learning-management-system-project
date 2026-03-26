<?php
/**
 * Admin — Manage Users (block / delete)
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('admin', '/lms/admin/login.php');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $uid_target = (int)($_POST['user_id'] ?? 0);

    // Prevent self-action
    if ($uid_target === current_user_id()) {
        set_flash('error', 'You cannot modify your own admin account.');
        header('Location: /lms/admin/users.php'); exit;
    }

    if (isset($_POST['toggle_block'])) {
        db_query($conn, "UPDATE users SET is_active = NOT is_active WHERE id=?", "i", [$uid_target]);
        set_flash('success', 'User status updated.');
    } elseif (isset($_POST['delete_user'])) {
        db_query($conn, "DELETE FROM users WHERE id=? AND role != 'admin'", "i", [$uid_target]);
        set_flash('success', 'User deleted.');
    }
    header('Location: /lms/admin/users.php'); exit;
}

// Filters
$role_f = $_GET['role'] ?? '';
$q      = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = 20;

$where  = ['1=1']; $params = []; $types = '';
if ($role_f && in_array($role_f, ['student','instructor','admin'])) {
    $where[] = "role=?"; $params[] = $role_f; $types .= 's';
}
if ($q) {
    $like = "%$q%";
    $where[] = "(name LIKE ? OR email LIKE ?)";
    $params = array_merge($params, [$like, $like]); $types .= 'ss';
}
$where_sql = implode(' AND ', $where);

$total = (int)(db_fetch_one($conn, "SELECT COUNT(*) AS n FROM users WHERE $where_sql", $types, $params)['n'] ?? 0);
$pag   = paginate($total, $per, $page);

$users = db_fetch_all($conn,
    "SELECT u.*,
       (SELECT COUNT(*) FROM enrollments WHERE user_id=u.id) AS enrollments,
       (SELECT COUNT(*) FROM courses WHERE instructor_id=u.id) AS courses_count
     FROM users u WHERE $where_sql ORDER BY u.created_at DESC
     LIMIT {$per} OFFSET {$pag['offset']}",
    $types, $params
);

$page_title = 'Manage Users';
include dirname(__DIR__) . '/includes/header.php';
?>
<div class="container-fluid p-0">
  <div class="row g-0">
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-shield-lock-fill"></i></span>Admin</div>
      <div class="sidebar-section">Management</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/admin/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link" href="/lms/admin/courses.php"><i class="bi bi-collection-play"></i>Courses</a>
        <a class="nav-link active" href="/lms/admin/users.php"><i class="bi bi-people"></i>Users</a>
        <a class="nav-link" href="/lms/admin/categories.php"><i class="bi bi-tags"></i>Categories</a>
        <a class="nav-link" href="/lms/admin/coupons.php"><i class="bi bi-ticket-perforated"></i>Coupons</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>
    <div class="col-lg-10 p-4">
      <?php render_flash(); ?>
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h4 class="fw-bold mb-1">Manage Users</h4>
          <p class="text-muted mb-0"><?= $total ?> registered users</p>
        </div>
      </div>

      <form class="d-flex flex-wrap gap-2 mb-4" method="GET">
        <input type="search" name="q" class="form-control" style="max-width:240px"
               placeholder="Search name or email…" value="<?= e($q) ?>">
        <select name="role" class="form-select" style="max-width:150px">
          <option value="">All Roles</option>
          <option value="student" <?= $role_f==='student' ? 'selected' : '' ?>>Students</option>
          <option value="instructor" <?= $role_f==='instructor' ? 'selected' : '' ?>>Instructors</option>
          <option value="admin" <?= $role_f==='admin' ? 'selected' : '' ?>>Admins</option>
        </select>
        <button class="btn btn-accent">Filter</button>
        <a href="/lms/admin/users.php" class="btn btn-outline-secondary">Clear</a>
      </form>

      <div class="table-responsive">
        <table class="table lms-table align-middle">
          <thead><tr>
            <th>User</th><th>Role</th><th>Joined</th>
            <th>Enrollments</th><th>Courses</th><th>Status</th>
            <th class="text-end">Actions</th>
          </tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr class="<?= !$u['is_active'] ? 'table-secondary' : '' ?>">
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar-sm" style="width:34px;height:34px;font-size:.85rem">
                    <?= strtoupper(substr($u['name'],0,1)) ?>
                  </div>
                  <div>
                    <div class="fw-semibold small"><?= e($u['name']) ?></div>
                    <small class="text-muted"><?= e($u['email']) ?></small>
                  </div>
                </div>
              </td>
              <td>
                <span class="badge <?= $u['role']==='admin' ? 'bg-danger' : ($u['role']==='instructor' ? 'bg-accent' : 'bg-secondary') ?>">
                  <?= ucfirst($u['role']) ?>
                </span>
              </td>
              <td><small class="text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></small></td>
              <td><?= $u['enrollments'] ?></td>
              <td><?= $u['courses_count'] ?></td>
              <td>
                <?php if ($u['is_active']): ?>
                <span class="badge bg-success">Active</span>
                <?php else: ?>
                <span class="badge bg-danger">Blocked</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ($u['id'] !== current_user_id()): ?>
                <div class="d-flex gap-1 justify-content-end">
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" name="toggle_block"
                            class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                            title="<?= $u['is_active'] ? 'Block' : 'Unblock' ?>">
                      <i class="bi <?= $u['is_active'] ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                    </button>
                  </form>
                  <?php if ($u['role'] !== 'admin'): ?>
                  <form method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" name="delete_user"
                            class="btn btn-sm btn-outline-danger"
                            data-confirm="Delete user '<?= e(addslashes($u['name'])) ?>'? All their data will be lost."
                            title="Delete">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
                <?php else: ?>
                <small class="text-muted">You</small>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination_links($pag['total_pages'], $pag['current_page'], '/lms/admin/users.php?'.http_build_query(array_merge($_GET,['page'=>'']))) ?>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
