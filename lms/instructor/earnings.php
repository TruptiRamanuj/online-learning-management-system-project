<?php
/**
 * Instructor — Earnings Overview
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('instructor', '/lms/login.php');

$uid = current_user_id();

$summary = db_fetch_one($conn,
    "SELECT COALESCE(SUM(e.amount_paid),0) AS gross,
            COUNT(e.id) AS total_sales
     FROM enrollments e
     JOIN courses c ON c.id=e.course_id
     WHERE c.instructor_id=?",
    "i", [$uid]
);
$gross     = (float)$summary['gross'];
$net       = $gross * 0.70;   // 70% instructor cut
$platform  = $gross * 0.30;

// Per-course breakdown
$courses = db_fetch_all($conn,
    "SELECT c.title, c.price,
            COUNT(e.id) AS sales,
            COALESCE(SUM(e.amount_paid),0) AS revenue,
            COALESCE(SUM(e.amount_paid),0)*0.70 AS earnings
     FROM courses c
     LEFT JOIN enrollments e ON e.course_id=c.id
     WHERE c.instructor_id=?
     GROUP BY c.id ORDER BY revenue DESC",
    "i", [$uid]
);

// Monthly trend (last 6 months)
$monthly = db_fetch_all($conn,
    "SELECT DATE_FORMAT(e.enrolled_at,'%Y-%m') AS month,
            COALESCE(SUM(e.amount_paid),0) AS revenue
     FROM enrollments e
     JOIN courses c ON c.id=e.course_id
     WHERE c.instructor_id=? AND e.enrolled_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY month ORDER BY month",
    "i", [$uid]
);

$page_title = 'Earnings';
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
        <a class="nav-link" href="/lms/instructor/students.php"><i class="bi bi-people"></i>Students</a>
        <a class="nav-link active" href="/lms/instructor/earnings.php"><i class="bi bi-cash-stack"></i>Earnings</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>
    <div class="col-lg-10 p-4">
      <h4 class="fw-bold mb-1">Earnings Overview</h4>
      <p class="text-muted mb-4">You keep 70% of every sale. Platform fee is 30%.</p>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="dash-card">
            <div class="icon-box" style="background:#e6f9f0;color:#27ae60"><i class="bi bi-graph-up-arrow"></i></div>
            <div><div class="dash-num text-success">₹<?= number_format($net, 2) ?></div><div class="dash-lbl">Your Earnings (70%)</div></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="dash-card">
            <div class="icon-box bg-accent bg-opacity-10 text-accent"><i class="bi bi-cart-check"></i></div>
            <div><div class="dash-num"><?= $summary['total_sales'] ?></div><div class="dash-lbl">Total Sales</div></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="dash-card">
            <div class="icon-box" style="background:#f8f4ff;color:#7719aa"><i class="bi bi-building"></i></div>
            <div><div class="dash-num">₹<?= number_format($platform, 2) ?></div><div class="dash-lbl">Platform Fee (30%)</div></div>
          </div>
        </div>
      </div>

      <!-- Monthly chart -->
      <?php if (!empty($monthly)): ?>
      <div class="card border-0 shadow-sm rounded-lms mb-4">
        <div class="card-body p-4">
          <h5 class="fw-bold mb-3">Revenue — Last 6 Months</h5>
          <div style="max-height:240px">
            <?php
            $max_rev = max(array_column($monthly, 'revenue')) ?: 1;
            foreach ($monthly as $m):
              $pct = round($m['revenue'] / $max_rev * 100);
              $lbl = date('M Y', strtotime($m['month'] . '-01'));
            ?>
            <div class="d-flex align-items-center gap-2 mb-2">
              <small class="text-muted" style="width:70px"><?= $lbl ?></small>
              <div class="flex-grow-1 bg-light rounded" style="height:22px">
                <div class="bg-accent rounded" style="height:100%;width:<?= $pct ?>%;transition:.5s"></div>
              </div>
              <small class="fw-semibold" style="width:80px;text-align:right">₹<?= number_format($m['revenue']) ?></small>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Per-course breakdown -->
      <div class="card border-0 shadow-sm rounded-lms">
        <div class="card-body p-4">
          <h5 class="fw-bold mb-3">Per-Course Breakdown</h5>
          <div class="table-responsive">
            <table class="table lms-table">
              <thead><tr>
                <th>Course</th><th>Price</th><th>Sales</th>
                <th>Gross Revenue</th><th>Your Earnings</th>
              </tr></thead>
              <tbody>
                <?php foreach ($courses as $c): ?>
                <tr>
                  <td><span class="fw-semibold small"><?= e(mb_strimwidth($c['title'], 0, 50, '…')) ?></span></td>
                  <td><?= $c['price'] > 0 ? '₹' . number_format($c['price']) : '<span class="text-success">Free</span>' ?></td>
                  <td><?= $c['sales'] ?></td>
                  <td>₹<?= number_format($c['revenue'], 2) ?></td>
                  <td class="text-success fw-semibold">₹<?= number_format($c['earnings'], 2) ?></td>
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
<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
