<?php
/**
 * Student Wishlist Page
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('student', '/lms/login.php');

$uid = current_user_id();

$wishlist = db_fetch_all($conn,
    "SELECT c.*, u.name AS instructor_name, cat.name AS category_name,
            COALESCE(AVG(r.rating),0) AS avg_rating, COUNT(DISTINCT r.id) AS review_count
     FROM wishlist w
     JOIN courses c ON c.id = w.course_id
     JOIN users u ON u.id = c.instructor_id
     JOIN categories cat ON cat.id = c.category_id
     LEFT JOIN reviews r ON r.course_id = c.id
     WHERE w.user_id = ?
     GROUP BY c.id
     ORDER BY w.added_at DESC",
    "i", [$uid]
);

$page_title = 'My Wishlist';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid p-0">
  <div class="row g-0">
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>LearnHub</div>
      <div class="sidebar-section">Student</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/student/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link" href="/lms/student/courses.php"><i class="bi bi-play-circle"></i>My Courses</a>
        <a class="nav-link active" href="/lms/student/wishlist.php"><i class="bi bi-heart"></i>Wishlist</a>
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
          <h4 class="fw-bold mb-1">My Wishlist</h4>
          <p class="text-muted mb-0"><?= count($wishlist) ?> saved course<?= count($wishlist) !== 1 ? 's' : '' ?></p>
        </div>
        <a href="/lms/courses.php" class="btn btn-outline-accent">Browse More</a>
      </div>

      <?php if (empty($wishlist)): ?>
      <div class="text-center py-5 border rounded-lms">
        <i class="bi bi-heart fs-1 text-muted d-block mb-2"></i>
        <h6>Your wishlist is empty</h6>
        <p class="text-muted small">Click the ♡ on any course to save it here.</p>
        <a href="/lms/courses.php" class="btn btn-accent mt-2">Explore Courses</a>
      </div>
      <?php else: ?>
      <div class="row g-3">
        <?php foreach ($wishlist as $c): ?>
        <div class="col-sm-6 col-xl-4">
          <div class="course-card">
            <div class="card-img-wrapper">
              <a href="/lms/course.php?id=<?= $c['id'] ?>">
                <img src="<?= thumbnail_url($c['thumbnail']) ?>" alt="<?= e($c['title']) ?>" class="card-img-top" loading="lazy">
              </a>
              <button class="btn-wishlist active" data-course-id="<?= $c['id'] ?>" title="Remove from wishlist">
                <i class="bi bi-heart-fill text-danger"></i>
              </button>
              <?php if ($c['price'] == 0): ?>
              <span class="badge bg-success position-absolute top-0 start-0 m-2">FREE</span>
              <?php endif; ?>
            </div>
            <div class="card-body d-flex flex-column">
              <small class="text-accent fw-semibold"><?= e($c['category_name']) ?></small>
              <h6 class="card-title mt-1">
                <a href="/lms/course.php?id=<?= $c['id'] ?>"><?= e($c['title']) ?></a>
              </h6>
              <small class="instructor-name mb-2">by <?= e($c['instructor_name']) ?></small>
              <div class="d-flex align-items-center gap-1 mb-3">
                <?= star_rating((float)$c['avg_rating']) ?>
                <small class="text-muted">(<?= $c['review_count'] ?>)</small>
              </div>
              <div class="mt-auto d-flex align-items-center justify-content-between gap-2">
                <span class="course-price"><?= format_price((float)$c['price']) ?></span>
                <a href="/lms/course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-accent">Enroll Now</a>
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
