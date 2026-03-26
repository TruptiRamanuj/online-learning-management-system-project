<?php
/**
 * Admin — Manage Categories
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('admin', '/lms/admin/login.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['add_category'])) {
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? 'bi-book');
        if (!$name) { $error = 'Category name is required.'; }
        else {
            $slug = slugify($name);
            $exists = db_fetch_one($conn, "SELECT id FROM categories WHERE name=? OR slug=?", "ss", [$name, $slug]);
            if ($exists) { $error = 'Category already exists.'; }
            else {
                db_insert($conn, "INSERT INTO categories (name, slug, icon) VALUES (?,?,?)", "sss", [$name, $slug, $icon]);
                set_flash('success', 'Category added!');
                header('Location: /lms/admin/categories.php'); exit;
            }
        }
    }

    if (isset($_POST['delete_category'])) {
        $cid = (int)$_POST['cat_id'];
        $used = db_fetch_one($conn, "SELECT COUNT(*) AS n FROM courses WHERE category_id=?", "i", [$cid])['n'] ?? 0;
        if ($used > 0) { $error = "Cannot delete — $used courses use this category."; }
        else {
            db_query($conn, "DELETE FROM categories WHERE id=?", "i", [$cid]);
            set_flash('success', 'Category deleted.'); header('Location: /lms/admin/categories.php'); exit;
        }
    }
}

$categories = db_fetch_all($conn,
    "SELECT cat.*, COUNT(c.id) AS course_count
     FROM categories cat LEFT JOIN courses c ON c.category_id=cat.id
     GROUP BY cat.id ORDER BY cat.name"
);

$page_title = 'Manage Categories';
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
        <a class="nav-link" href="/lms/admin/users.php"><i class="bi bi-people"></i>Users</a>
        <a class="nav-link active" href="/lms/admin/categories.php"><i class="bi bi-tags"></i>Categories</a>
        <a class="nav-link" href="/lms/admin/coupons.php"><i class="bi bi-ticket-perforated"></i>Coupons</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>
    <div class="col-lg-10 p-4">
      <?php render_flash(); ?>
      <h4 class="fw-bold mb-4">Manage Categories</h4>

      <div class="row g-4">
        <!-- Add form -->
        <div class="col-lg-4">
          <div class="card border-0 shadow-sm rounded-lms">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-3">Add New Category</h5>
              <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
              <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                  <label class="form-label">Category Name</label>
                  <input type="text" name="name" class="form-control" placeholder="e.g. Cloud Computing" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Bootstrap Icon Class</label>
                  <input type="text" name="icon" class="form-control" value="bi-book" placeholder="bi-book">
                  <small class="text-muted">From <a href="https://icons.getbootstrap.com/" target="_blank">Bootstrap Icons</a></small>
                </div>
                <button type="submit" name="add_category" class="btn btn-accent w-100">Add Category</button>
              </form>
            </div>
          </div>
        </div>

        <!-- List -->
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm rounded-lms">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-3">All Categories (<?= count($categories) ?>)</h5>
              <div class="table-responsive">
                <table class="table lms-table">
                  <thead><tr><th>Icon</th><th>Name</th><th>Slug</th><th>Courses</th><th class="text-end">Action</th></tr></thead>
                  <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                      <td><i class="bi <?= e($cat['icon']) ?> fs-5 text-accent"></i></td>
                      <td class="fw-semibold"><?= e($cat['name']) ?></td>
                      <td><code><?= e($cat['slug']) ?></code></td>
                      <td><?= $cat['course_count'] ?></td>
                      <td class="text-end">
                        <form method="POST" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                          <button type="submit" name="delete_category"
                                  class="btn btn-sm btn-outline-danger"
                                  data-confirm="Delete '<?= e(addslashes($cat['name'])) ?>'?"
                                  <?= $cat['course_count'] > 0 ? 'disabled title="Has courses"' : '' ?>>
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
