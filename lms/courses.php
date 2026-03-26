<?php
/**
 * Courses listing — search, filter by category/price/level/rating
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Browse Courses';

// ── Filters ──────────────────────────────────────────────
$q         = trim($_GET['q']       ?? '');
$cat_id    = (int)($_GET['category'] ?? 0);
$price_f   = $_GET['price']   ?? '';   // free | paid
$level_f   = $_GET['level']   ?? '';   // beginner | intermediate | advanced
$sort_f    = $_GET['sort']    ?? 'popular'; // popular | newest | price_asc | price_desc | rating
$page      = max(1, (int)($_GET['page'] ?? 1));
$per_page  = 12;

// Build WHERE
$where   = ["c.status = 'approved'"];
$params  = [];
$types   = '';

if ($q) {
    $like = "%$q%";
    $where[] = "(c.title LIKE ? OR c.description LIKE ?)";
    $params  = array_merge($params, [$like, $like]);
    $types  .= 'ss';
}
if ($cat_id) {
    $where[] = "c.category_id = ?";
    $params[] = $cat_id; $types .= 'i';
}
if ($price_f === 'free') { $where[] = "c.price = 0"; }
if ($price_f === 'paid') { $where[] = "c.price > 0"; }
if ($level_f && in_array($level_f, ['beginner','intermediate','advanced','all'])) {
    $where[] = "c.level = ?";
    $params[] = $level_f; $types .= 's';
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

$order_sql = match($sort_f) {
    'newest'     => 'ORDER BY c.created_at DESC',
    'price_asc'  => 'ORDER BY c.price ASC',
    'price_desc' => 'ORDER BY c.price DESC',
    'rating'     => 'ORDER BY avg_rating DESC',
    default      => 'ORDER BY enrollment_count DESC',
};

// Count
$count_row = db_fetch_one($conn,
    "SELECT COUNT(DISTINCT c.id) AS n FROM courses c $where_sql",
    $types, $params
);
$total = (int)($count_row['n'] ?? 0);
$pag   = paginate($total, $per_page, $page);

// Fetch
$courses = db_fetch_all($conn,
    "SELECT c.*, u.name AS instructor_name, cat.name AS category_name,
            COALESCE(AVG(r.rating),0) AS avg_rating, COUNT(DISTINCT r.id) AS review_count,
            COUNT(DISTINCT e.id) AS enrollment_count
     FROM courses c
     JOIN users u ON c.instructor_id = u.id
     JOIN categories cat ON c.category_id = cat.id
     LEFT JOIN reviews r ON r.course_id = c.id
     LEFT JOIN enrollments e ON e.course_id = c.id
     $where_sql
     GROUP BY c.id $order_sql
     LIMIT {$per_page} OFFSET {$pag['offset']}",
    $types, $params
);

$categories = db_fetch_all($conn, "SELECT * FROM categories ORDER BY name");

// Wishlist IDs
$wishlist_ids = [];
if (is_logged_in() && is_student()) {
    $wl = db_fetch_all($conn, "SELECT course_id FROM wishlist WHERE user_id=?", "i", [current_user_id()]);
    $wishlist_ids = array_column($wl, 'course_id');
}

include __DIR__ . '/includes/header.php';
?>

<section class="py-4 bg-light-lms border-bottom">
  <div class="container">
    <div class="row g-3 align-items-center">
      <div class="col-md-8">
        <form method="GET" class="d-flex gap-2">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input type="search" name="q" class="form-control" placeholder="Search courses…" value="<?= e($q) ?>">
          </div>
          <button class="btn btn-accent px-4">Search</button>
        </form>
      </div>
      <div class="col-md-4 text-md-end">
        <span class="text-muted small"><?= number_format($total) ?> <?= $total === 1 ? 'result' : 'results' ?></span>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">

      <!-- ── Sidebar filters ── -->
      <div class="col-lg-3">
        <form method="GET" id="filter-form">
          <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>

          <div class="mb-4">
            <h6 class="fw-bold mb-3">Category</h6>
            <div class="d-flex flex-column gap-1">
              <a href="?<?= http_build_query(array_merge($_GET, ['category' => 0, 'page' => 1])) ?>"
                 class="text-decoration-none small <?= !$cat_id ? 'text-accent fw-bold' : 'text-muted' ?>">All Categories</a>
              <?php foreach ($categories as $cat): ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['category' => $cat['id'], 'page' => 1])) ?>"
                 class="text-decoration-none small <?= $cat_id == $cat['id'] ? 'text-accent fw-bold' : 'text-muted' ?>">
                <i class="bi <?= e($cat['icon']) ?> me-1"></i><?= e($cat['name']) ?>
              </a>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="mb-4">
            <h6 class="fw-bold mb-3">Price</h6>
            <?php foreach ([''=>'All', 'free'=>'Free', 'paid'=>'Paid'] as $val => $lbl): ?>
            <div class="form-check">
              <input class="form-check-input auto-submit-filter" type="radio" name="price" value="<?= $val ?>"
                     id="price_<?= $val ?: 'all' ?>" form="filter-form" <?= $price_f === $val ? 'checked' : '' ?>>
              <label class="form-check-label" for="price_<?= $val ?: 'all' ?>"><?= $lbl ?></label>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="mb-4">
            <h6 class="fw-bold mb-3">Level</h6>
            <?php foreach ([''=>'All Levels','beginner'=>'Beginner','intermediate'=>'Intermediate','advanced'=>'Advanced'] as $val => $lbl): ?>
            <div class="form-check">
              <input class="form-check-input auto-submit-filter" type="radio" name="level" value="<?= $val ?>"
                     id="level_<?= $val ?: 'all' ?>" form="filter-form" <?= $level_f === $val ? 'checked' : '' ?>>
              <label class="form-check-label" for="level_<?= $val ?: 'all' ?>"><?= $lbl ?></label>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="mb-4">
            <h6 class="fw-bold mb-3">Sort By</h6>
            <select name="sort" class="form-select form-select-sm auto-submit-filter" form="filter-form">
              <option value="popular"    <?= $sort_f==='popular'    ? 'selected':'' ?>>Most Popular</option>
              <option value="newest"     <?= $sort_f==='newest'     ? 'selected':'' ?>>Newest</option>
              <option value="rating"     <?= $sort_f==='rating'     ? 'selected':'' ?>>Highest Rated</option>
              <option value="price_asc"  <?= $sort_f==='price_asc'  ? 'selected':'' ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sort_f==='price_desc' ? 'selected':'' ?>>Price: High to Low</option>
            </select>
          </div>

          <button type="submit" class="btn btn-accent w-100">Apply Filters</button>
          <a href="/lms/courses.php" class="btn btn-link w-100 text-muted small">Clear All</a>
        </form>
      </div>

      <!-- ── Course grid ── -->
      <div class="col-lg-9">
        <?php if ($q): ?>
        <p class="text-muted mb-3">Search results for "<strong><?= e($q) ?></strong>"</p>
        <?php endif; ?>

        <?php if (empty($courses)): ?>
        <div class="text-center py-5">
          <i class="bi bi-search fs-1 text-muted d-block mb-3"></i>
          <h5>No courses found</h5>
          <p class="text-muted">Try adjusting your filters or search term.</p>
          <a href="/lms/courses.php" class="btn btn-accent">Browse All Courses</a>
        </div>
        <?php else: ?>
        <div class="row g-3">
          <?php foreach ($courses as $c): ?>
          <?php $in_wish = in_array($c['id'], $wishlist_ids); ?>
          <div class="col-sm-6 col-xl-4">
            <div class="course-card">
              <div class="card-img-wrapper">
                <a href="/lms/course.php?id=<?= $c['id'] ?>">
                  <img src="<?= thumbnail_url($c['thumbnail']) ?>" alt="<?= e($c['title']) ?>" class="card-img-top" loading="lazy">
                </a>
                <?php if (is_logged_in() && is_student()): ?>
                <button class="btn-wishlist <?= $in_wish ? 'active' : '' ?>" data-course-id="<?= $c['id'] ?>">
                  <i class="bi bi-heart<?= $in_wish ? '-fill text-danger' : '' ?>"></i>
                </button>
                <?php endif; ?>
                <?php if ($c['price'] == 0): ?><span class="badge bg-success position-absolute top-0 start-0 m-2">FREE</span><?php endif; ?>
              </div>
              <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between mb-1">
                  <span class="badge-level"><?= ucfirst(e($c['level'])) ?></span>
                  <small class="text-muted"><?= e($c['category_name']) ?></small>
                </div>
                <h6 class="card-title"><a href="/lms/course.php?id=<?= $c['id'] ?>"><?= e($c['title']) ?></a></h6>
                <small class="instructor-name mb-2">by <?= e($c['instructor_name']) ?></small>
                <div class="d-flex align-items-center gap-1 mb-2">
                  <?= star_rating((float)$c['avg_rating']) ?>
                  <small class="text-muted">(<?= $c['review_count'] ?>)</small>
                </div>
                <div class="mt-auto d-flex align-items-center justify-content-between">
                  <span class="course-price"><?= format_price((float)$c['price']) ?></span>
                  <small class="text-muted"><i class="bi bi-people me-1"></i><?= number_format($c['enrollment_count']) ?></small>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <div class="mt-4">
          <?php
          $base = '/lms/courses.php?' . http_build_query(array_merge($_GET, ['page' => '']));
          echo pagination_links($pag['total_pages'], $pag['current_page'], rtrim($base, '='));
          ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
