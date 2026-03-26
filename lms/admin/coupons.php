<?php
/**
 * Admin — Manage Coupons
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('admin', '/lms/admin/login.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['add_coupon'])) {
        $code     = strtoupper(trim($_POST['code'] ?? ''));
        $type     = $_POST['discount_type'] ?? 'percent';
        $value    = (float)($_POST['discount_value'] ?? 0);
        $max_uses = $_POST['max_uses'] !== '' ? (int)$_POST['max_uses'] : null;
        $expires  = $_POST['expires_at'] ?: null;

        if (!$code) { $error = 'Coupon code is required.'; }
        elseif ($value <= 0) { $error = 'Discount value must be positive.'; }
        elseif (db_fetch_one($conn, "SELECT id FROM coupons WHERE code=?", "s", [$code])) { $error = 'Code already exists.'; }
        else {
            db_insert($conn,
                "INSERT INTO coupons (code, discount_type, discount_value, max_uses, expires_at) VALUES (?,?,?,?,?)",
                "ssdis", [$code, $type, $value, $max_uses, $expires]
            );
            set_flash('success', "Coupon '$code' created!"); header('Location: /lms/admin/coupons.php'); exit;
        }
    }

    if (isset($_POST['toggle_coupon'])) {
        $cid = (int)$_POST['coupon_id'];
        db_query($conn, "UPDATE coupons SET is_active = NOT is_active WHERE id=?", "i", [$cid]);
        header('Location: /lms/admin/coupons.php'); exit;
    }

    if (isset($_POST['delete_coupon'])) {
        db_query($conn, "DELETE FROM coupons WHERE id=?", "i", [(int)$_POST['coupon_id']]);
        set_flash('success', 'Coupon deleted.'); header('Location: /lms/admin/coupons.php'); exit;
    }
}

$coupons = db_fetch_all($conn, "SELECT * FROM coupons ORDER BY created_at DESC");

$page_title = 'Manage Coupons';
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
        <a class="nav-link" href="/lms/admin/categories.php"><i class="bi bi-tags"></i>Categories</a>
        <a class="nav-link active" href="/lms/admin/coupons.php"><i class="bi bi-ticket-perforated"></i>Coupons</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>
    <div class="col-lg-10 p-4">
      <?php render_flash(); ?>
      <h4 class="fw-bold mb-4">Manage Coupons</h4>
      <div class="row g-4">
        <!-- Add form -->
        <div class="col-lg-4">
          <div class="card border-0 shadow-sm rounded-lms">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-3">Create Coupon</h5>
              <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
              <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                  <label class="form-label">Coupon Code</label>
                  <input type="text" name="code" class="form-control text-uppercase" placeholder="SAVE50" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Discount Type</label>
                  <select name="discount_type" class="form-select">
                    <option value="percent">Percentage (%)</option>
                    <option value="fixed">Fixed Amount (₹)</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Discount Value</label>
                  <input type="number" name="discount_value" class="form-control" min="1" step="0.01" placeholder="e.g. 50" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Max Uses (leave blank = unlimited)</label>
                  <input type="number" name="max_uses" class="form-control" min="1" placeholder="100">
                </div>
                <div class="mb-3">
                  <label class="form-label">Expiry Date (optional)</label>
                  <input type="date" name="expires_at" class="form-control" min="<?= date('Y-m-d') ?>">
                </div>
                <button type="submit" name="add_coupon" class="btn btn-accent w-100">Create Coupon</button>
              </form>
            </div>
          </div>
        </div>

        <!-- List -->
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm rounded-lms">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-3">All Coupons (<?= count($coupons) ?>)</h5>
              <div class="table-responsive">
                <table class="table lms-table">
                  <thead><tr>
                    <th>Code</th><th>Type</th><th>Value</th><th>Used</th>
                    <th>Expires</th><th>Status</th><th class="text-end">Actions</th>
                  </tr></thead>
                  <tbody>
                    <?php foreach ($coupons as $cp): ?>
                    <tr>
                      <td><code class="fw-bold"><?= e($cp['code']) ?></code></td>
                      <td><?= ucfirst($cp['discount_type']) ?></td>
                      <td><?= $cp['discount_type']==='percent' ? $cp['discount_value'].'%' : '₹'.$cp['discount_value'] ?></td>
                      <td><?= $cp['used_count'] ?><?= $cp['max_uses'] ? '/'.$cp['max_uses'] : '' ?></td>
                      <td><small class="text-muted"><?= $cp['expires_at'] ? date('d M Y', strtotime($cp['expires_at'])) : 'Never' ?></small></td>
                      <td>
                        <span class="badge <?= $cp['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                          <?= $cp['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                      </td>
                      <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                          <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="coupon_id" value="<?= $cp['id'] ?>">
                            <button type="submit" name="toggle_coupon"
                                    class="btn btn-sm <?= $cp['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                              <i class="bi <?= $cp['is_active'] ? 'bi-pause' : 'bi-play' ?>"></i>
                            </button>
                          </form>
                          <form method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="coupon_id" value="<?= $cp['id'] ?>">
                            <button type="submit" name="delete_coupon" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Delete coupon '<?= e($cp['code']) ?>'?">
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
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
