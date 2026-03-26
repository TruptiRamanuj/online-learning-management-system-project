<?php
/**
 * Course Detail Page — Full Rich Version
 * Includes: preview video, thumbnail, requirements, what-you-learn grid,
 * full curriculum with accordion, instructor card, ratings breakdown, reviews
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$course_id = (int)($_GET['id'] ?? 0);
if (!$course_id) { header('Location: /lms/courses.php'); exit; }

$course = db_fetch_one($conn,
    "SELECT c.*, u.name AS instructor_name, u.bio AS instructor_bio, u.avatar AS instructor_avatar,
            u.created_at AS instructor_joined,
            cat.name AS category_name
     FROM courses c
     JOIN users u ON c.instructor_id = u.id
     JOIN categories cat ON c.category_id = cat.id
     WHERE c.id = ? AND c.status = 'approved'",
    "i", [$course_id]
);
if (!$course) { header('Location: /lms/courses.php'); exit; }

// Sections with lessons
$sections = db_fetch_all($conn,
    "SELECT * FROM sections WHERE course_id = ? ORDER BY sort_order", "i", [$course_id]);
foreach ($sections as &$sec) {
    $sec['lessons'] = db_fetch_all($conn,
        "SELECT * FROM lessons WHERE section_id = ? ORDER BY sort_order", "i", [$sec['id']]);
}
unset($sec);

// Reviews with rating breakdown
$reviews = db_fetch_all($conn,
    "SELECT r.*, u.name FROM reviews r
     JOIN users u ON r.user_id = u.id
     WHERE r.course_id = ? ORDER BY r.created_at DESC",
    "i", [$course_id]);

$avg_rating   = get_avg_rating($conn, $course_id);
$review_count = count($reviews);

// Rating distribution
$rating_dist = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
foreach ($reviews as $r) $rating_dist[(int)$r['rating']]++;

// Enrollment info
$enrolled     = is_logged_in() && is_enrolled($conn, current_user_id(), $course_id);
$in_wish      = is_logged_in() && is_student() && (bool)db_fetch_one($conn,
    "SELECT id FROM wishlist WHERE user_id=? AND course_id=?", "ii", [current_user_id(), $course_id]);
$has_review   = is_logged_in() && (bool)db_fetch_one($conn,
    "SELECT id FROM reviews WHERE user_id=? AND course_id=?", "ii", [current_user_id(), $course_id]);
$enroll_count = (int)(db_fetch_one($conn,
    "SELECT COUNT(*) AS n FROM enrollments WHERE course_id=?", "i", [$course_id])['n'] ?? 0);

// Total lessons / duration
$total_lessons  = array_sum(array_map(fn($s) => count($s['lessons']), $sections));
$total_duration = (int)($course['total_duration'] ?? 0);

// Instructor stats
$inst_courses = (int)(db_fetch_one($conn,
    "SELECT COUNT(*) AS n FROM courses WHERE instructor_id=? AND status='approved'",
    "i", [$course['instructor_id']])['n'] ?? 0);
$inst_students = (int)(db_fetch_one($conn,
    "SELECT COUNT(DISTINCT e.user_id) AS n FROM enrollments e
     JOIN courses c ON c.id=e.course_id WHERE c.instructor_id=?",
    "i", [$course['instructor_id']])['n'] ?? 0);
$inst_rating = (float)(db_fetch_one($conn,
    "SELECT COALESCE(AVG(r.rating),0) AS avg FROM reviews r
     JOIN courses c ON c.id=r.course_id WHERE c.instructor_id=?",
    "i", [$course['instructor_id']])['avg'] ?? 0);

// What you'll learn (pipe-separated)
$learn_items = array_filter(array_map('trim', explode('|', $course['what_you_learn'] ?? '')));
$req_items   = array_filter(array_map('trim', explode('|', $course['requirements']   ?? '')));

// Related courses
$related = db_fetch_all($conn,
    "SELECT c.*, COALESCE(AVG(r.rating),0) AS avg_rating
     FROM courses c LEFT JOIN reviews r ON r.course_id=c.id
     WHERE c.category_id=? AND c.id!=? AND c.status='approved'
     GROUP BY c.id ORDER BY avg_rating DESC LIMIT 3",
    "ii", [$course['category_id'], $course_id]);

// Handle review POST
$review_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    verify_csrf();
    require_login();
    if (!$enrolled)    { $review_error = 'Enroll in the course to leave a review.'; }
    elseif ($has_review) { $review_error = 'You have already reviewed this course.'; }
    else {
        $rating  = (int)($_POST['rating']  ?? 0);
        $comment = trim($_POST['comment']  ?? '');
        if ($rating < 1 || $rating > 5) { $review_error = 'Please select a valid rating.'; }
        else {
            db_query($conn,
                "INSERT INTO reviews (user_id, course_id, rating, comment) VALUES (?,?,?,?)",
                "iiis", [current_user_id(), $course_id, $rating, $comment]);
            set_flash('success', 'Review submitted! Thank you.');
            header("Location: /lms/course.php?id=$course_id#reviews");
            exit;
        }
    }
}

$page_title = $course['title'];
include __DIR__ . '/includes/header.php';
?>

<!-- ================================================================
     COURSE HERO — dark background with thumbnail preview on desktop
     ================================================================ -->
<div class="course-hero py-0">
  <div class="container-fluid px-0">
    <div class="course-hero-inner py-4" style="background:linear-gradient(135deg,#1c1d1f 65%,#2d1b4e 100%)">
      <div class="container">
        <div class="row align-items-start">
          <!-- Left: meta -->
          <div class="col-lg-8">
            <nav aria-label="breadcrumb" class="mb-3">
              <ol class="breadcrumb mb-0" style="--bs-breadcrumb-divider-color:#6a6f73">
                <li class="breadcrumb-item"><a href="/lms/courses.php" class="text-white-50 text-decoration-none">Courses</a></li>
                <li class="breadcrumb-item">
                  <a href="/lms/courses.php?category=<?= $course['category_id'] ?>" class="text-white-50 text-decoration-none"><?= e($course['category_name']) ?></a>
                </li>
              </ol>
            </nav>

            <h1 class="fw-black mb-3 lh-sm" style="font-size:clamp(1.5rem,4vw,2.2rem)"><?= e($course['title']) ?></h1>

            <p class="mb-3" style="color:#d1d7dc;font-size:1.05rem"><?= e($course['short_desc'] ?? '') ?></p>

            <!-- Rating + badges row -->
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
              <?php if ($avg_rating > 0): ?>
              <div class="d-flex align-items-center gap-1">
                <span class="text-warning fw-bold"><?= number_format($avg_rating, 1) ?></span>
                <?= star_rating($avg_rating, false) ?>
                <a href="#reviews" class="text-white-50 small">(<?= $review_count ?> ratings)</a>
              </div>
              <?php endif; ?>
              <span style="color:#d1d7dc" class="small"><i class="bi bi-people me-1"></i><?= number_format($enroll_count) ?> students enrolled</span>
              <span class="badge bg-warning text-dark fw-semibold"><?= ucfirst(e($course['level'])) ?></span>
              <?php if ($course['price'] == 0): ?>
              <span class="badge bg-success fw-semibold px-3">FREE</span>
              <?php endif; ?>
            </div>

            <!-- Instructor + meta -->
            <div class="d-flex flex-wrap gap-4 mb-3" style="color:#a8b0c0;font-size:.88rem">
              <span><i class="bi bi-person me-1"></i>
                Created by <strong style="color:#c4bcf5"><?= e($course['instructor_name']) ?></strong>
              </span>
              <span><i class="bi bi-translate me-1"></i><?= e($course['language'] ?? 'English') ?></span>
              <span><i class="bi bi-calendar3 me-1"></i>Last updated <?= date('M Y', strtotime($course['updated_at'])) ?></span>
              <span><i class="bi bi-clock me-1"></i><?= format_duration($total_duration * 60) ?> total</span>
              <span><i class="bi bi-play-circle me-1"></i><?= $total_lessons ?> lessons</span>
            </div>
          </div>

          <!-- Right: thumbnail / video preview (desktop only) -->
          <div class="col-lg-4 d-none d-lg-block">
            <div style="border-radius:12px;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.5)">
              <?php if ($course['preview_video']): ?>
              <div class="ratio ratio-16x9">
                <iframe src="<?= e($course['preview_video']) ?>"
                        title="Course preview" frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen style="border-radius:12px"></iframe>
              </div>
              <?php else: ?>
              <img src="<?= thumbnail_url($course['thumbnail']) ?>"
                   alt="<?= e($course['title']) ?>"
                   style="width:100%;aspect-ratio:16/9;object-fit:cover">
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ================================================================
     MOBILE PREVIEW VIDEO / THUMBNAIL (shown below hero on mobile)
     ================================================================ -->
<div class="d-lg-none">
  <?php if ($course['preview_video']): ?>
  <div class="ratio ratio-16x9">
    <iframe src="<?= e($course['preview_video']) ?>"
            title="Course preview" frameborder="0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen></iframe>
  </div>
  <?php else: ?>
  <img src="<?= thumbnail_url($course['thumbnail']) ?>"
       alt="<?= e($course['title']) ?>" class="w-100"
       style="aspect-ratio:16/9;object-fit:cover">
  <?php endif; ?>
</div>

<!-- ================================================================
     MAIN CONTENT + STICKY SIDEBAR
     ================================================================ -->
<div class="container py-5">
  <div class="row g-5">

    <!-- ──────────── LEFT: Main content ──────────── -->
    <div class="col-lg-8">

      <?php render_flash(); ?>

      <!-- ── What You'll Learn ── -->
      <?php if (!empty($learn_items)): ?>
      <section class="mb-5 border rounded-lms p-4">
        <h3 class="fw-bold mb-4" style="font-size:1.3rem">What You'll Learn</h3>
        <div class="row g-2">
          <?php foreach ($learn_items as $item): ?>
          <div class="col-md-6 d-flex gap-2 align-items-start">
            <i class="bi bi-check2 text-success flex-shrink-0 mt-1" style="font-size:1rem"></i>
            <span style="font-size:.9rem"><?= e($item) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- ── Course Content / Curriculum ── -->
      <section class="mb-5">
        <h3 class="fw-bold mb-1" style="font-size:1.3rem">Course Content</h3>
        <div class="d-flex flex-wrap gap-3 text-muted small mb-3">
          <span><?= count($sections) ?> sections</span>
          <span>•</span>
          <span><?= $total_lessons ?> lessons</span>
          <span>•</span>
          <span><?= format_duration($total_duration * 60) ?> total length</span>
        </div>

        <div class="accordion border rounded-lms overflow-hidden" id="curriculumAccordion">
          <?php foreach ($sections as $si => $sec): ?>
          <div class="accordion-item border-0 border-bottom">
            <h2 class="accordion-header m-0">
              <button class="accordion-button <?= $si > 0 ? 'collapsed' : '' ?> fw-semibold py-3"
                      type="button" data-bs-toggle="collapse"
                      data-bs-target="#sec<?= $sec['id'] ?>" style="font-size:.95rem">
                <span><?= e($sec['title']) ?></span>
                <span class="ms-auto me-3 text-muted small fw-normal">
                  <?= count($sec['lessons']) ?> lesson<?= count($sec['lessons'])!==1?'s':'' ?>
                  &nbsp;•&nbsp;
                  <?php
                    $sec_dur = array_sum(array_column($sec['lessons'], 'duration'));
                    echo format_duration($sec_dur);
                  ?>
                </span>
              </button>
            </h2>
            <div id="sec<?= $sec['id'] ?>" class="accordion-collapse collapse <?= $si===0?'show':'' ?>">
              <div class="accordion-body p-0">
                <?php foreach ($sec['lessons'] as $lesson): ?>
                <div class="curriculum-item <?= $lesson['is_preview'] ? 'preview-lesson' : '' ?>
                            border-top d-flex align-items-center gap-2 px-3 py-2"
                     style="font-size:.88rem">
                  <i class="bi bi-<?= $lesson['is_preview'] ? 'play-circle text-accent' : 'play-circle text-muted' ?> lesson-icon flex-shrink-0"></i>
                  <span class="flex-grow-1"><?= e($lesson['title']) ?></span>
                  <?php if ($lesson['is_preview']): ?>
                  <a href="<?= e($lesson['video_url']) ?>" target="_blank"
                     class="badge text-decoration-none ms-1"
                     style="background:var(--accent-light);color:var(--accent);font-size:.72rem">
                    Preview
                  </a>
                  <?php endif; ?>
                  <span class="lesson-duration text-muted ms-2" style="font-size:.78rem;white-space:nowrap">
                    <?= format_duration($lesson['duration']) ?>
                  </span>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- ── Requirements ── -->
      <?php if (!empty($req_items)): ?>
      <section class="mb-5">
        <h3 class="fw-bold mb-3" style="font-size:1.3rem">Requirements</h3>
        <ul class="list-unstyled mb-0">
          <?php foreach ($req_items as $req): ?>
          <li class="d-flex gap-2 align-items-start mb-2">
            <i class="bi bi-dot fs-4 text-accent flex-shrink-0" style="line-height:1.2"></i>
            <span style="font-size:.9rem"><?= e($req) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <!-- ── Full Description ── -->
      <section class="mb-5">
        <h3 class="fw-bold mb-3" style="font-size:1.3rem">Description</h3>
        <div id="desc-content" style="max-height:280px;overflow:hidden;position:relative;font-size:.93rem;line-height:1.8;color:#3e4143">
          <?= nl2br(e($course['description'] ?? '')) ?>
          <div id="desc-fade" style="position:absolute;bottom:0;left:0;right:0;height:80px;background:linear-gradient(transparent,white);pointer-events:none"></div>
        </div>
        <button id="desc-toggle" class="btn btn-link ps-0 text-accent fw-semibold mt-2" style="font-size:.9rem">
          Show more <i class="bi bi-chevron-down ms-1"></i>
        </button>
      </section>

      <!-- ── Instructor Card ── -->
      <section class="mb-5">
        <h3 class="fw-bold mb-4" style="font-size:1.3rem">Your Instructor</h3>
        <div class="d-flex gap-4 align-items-start flex-wrap">
          <!-- Avatar -->
          <div class="avatar-sm flex-shrink-0 d-flex align-items-center justify-content-center"
               style="width:80px;height:80px;font-size:2rem;border-radius:50%;background:var(--accent);color:#fff;font-weight:700">
            <?= strtoupper(substr($course['instructor_name'], 0, 1)) ?>
          </div>
          <div class="flex-grow-1">
            <h5 class="fw-bold mb-1"><?= e($course['instructor_name']) ?></h5>
            <p class="text-muted small mb-3">Expert Instructor</p>
            <!-- Instructor stats -->
            <div class="d-flex flex-wrap gap-4 mb-3">
              <div class="text-center">
                <div class="fw-bold"><?= number_format($inst_rating, 1) ?> <i class="bi bi-star-fill text-warning"></i></div>
                <small class="text-muted">Instructor Rating</small>
              </div>
              <div class="text-center">
                <div class="fw-bold"><?= number_format($inst_students) ?></div>
                <small class="text-muted">Students</small>
              </div>
              <div class="text-center">
                <div class="fw-bold"><?= $inst_courses ?></div>
                <small class="text-muted">Course<?= $inst_courses!==1?'s':'' ?></small>
              </div>
              <div class="text-center">
                <div class="fw-bold"><?= date('Y', strtotime($course['instructor_joined'])) ?></div>
                <small class="text-muted">Member since</small>
              </div>
            </div>
            <p style="font-size:.9rem;line-height:1.7;color:#3e4143">
              <?= nl2br(e($course['instructor_bio'] ?? 'An expert instructor dedicated to your success.')) ?>
            </p>
          </div>
        </div>
      </section>

      <!-- ── Reviews ── -->
      <section id="reviews" class="mb-5">
        <h3 class="fw-bold mb-4" style="font-size:1.3rem">
          Student Reviews
          <?php if ($avg_rating > 0): ?>
          <span class="text-muted fs-6 fw-normal ms-2"><?= star_rating($avg_rating) ?></span>
          <?php endif; ?>
        </h3>

        <!-- Rating breakdown bar chart -->
        <?php if ($review_count > 0): ?>
        <div class="row g-3 mb-4 align-items-center">
          <div class="col-md-3 text-center">
            <div style="font-size:4rem;font-weight:800;line-height:1;color:var(--accent)"><?= number_format($avg_rating, 1) ?></div>
            <?= star_rating($avg_rating, false) ?>
            <div class="text-muted small mt-1">Course Rating</div>
          </div>
          <div class="col-md-9">
            <?php for ($star = 5; $star >= 1; $star--): ?>
            <?php $pct = $review_count > 0 ? round($rating_dist[$star] / $review_count * 100) : 0; ?>
            <div class="d-flex align-items-center gap-2 mb-1">
              <div class="progress flex-grow-1" style="height:8px">
                <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--accent)"></div>
              </div>
              <div class="d-flex align-items-center gap-1" style="width:80px;font-size:.8rem;white-space:nowrap">
                <i class="bi bi-star-fill text-warning" style="font-size:.7rem"></i>
                <span><?= $star ?></span>
                <span class="text-muted">(<?= $rating_dist[$star] ?>)</span>
              </div>
            </div>
            <?php endfor; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Leave a review -->
        <?php if (is_logged_in() && is_student() && $enrolled && !$has_review): ?>
        <div class="border rounded-lms p-4 mb-4" style="background:var(--light-bg)">
          <h6 class="fw-bold mb-3">Leave Your Review</h6>
          <?php if ($review_error): ?>
          <div class="alert alert-danger py-2"><?= e($review_error) ?></div>
          <?php endif; ?>
          <form method="POST">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label fw-semibold">Rating</label>
              <div class="star-input">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= ($_POST['rating'] ?? 0) == $i ? 'checked' : '' ?>>
                <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i>1?'s':'' ?>">★</label>
                <?php endfor; ?>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Your Review</label>
              <textarea name="comment" class="form-control" rows="4"
                        placeholder="What did you like or dislike? What would you tell someone considering this course?"><?= e($_POST['comment'] ?? '') ?></textarea>
            </div>
            <button type="submit" name="submit_review" class="btn btn-accent px-4">Submit Review</button>
          </form>
        </div>
        <?php endif; ?>

        <!-- Review list -->
        <?php if (empty($reviews)): ?>
        <p class="text-muted">No reviews yet. Be the first to review this course!</p>
        <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($reviews as $rev): ?>
          <div class="border rounded-lms p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
              <div class="avatar-sm flex-shrink-0"
                   style="width:42px;height:42px;font-size:1rem;background:var(--accent);color:#fff;border-radius:50%;display:grid;place-items:center;font-weight:700">
                <?= strtoupper(substr($rev['name'], 0, 1)) ?>
              </div>
              <div class="flex-grow-1">
                <div class="fw-semibold"><?= e($rev['name']) ?></div>
                <div class="d-flex align-items-center gap-2">
                  <?= star_rating((float)$rev['rating'], false) ?>
                  <small class="text-muted"><?= date('d M Y', strtotime($rev['created_at'])) ?></small>
                </div>
              </div>
            </div>
            <?php if ($rev['comment']): ?>
            <p class="mb-0" style="font-size:.92rem;line-height:1.7;color:#3e4143"><?= nl2br(e($rev['comment'])) ?></p>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </section>

      <!-- ── Related Courses ── -->
      <?php if (!empty($related)): ?>
      <section class="mb-5">
        <h3 class="fw-bold mb-4" style="font-size:1.3rem">More <?= e($course['category_name']) ?> Courses</h3>
        <div class="row g-3">
          <?php foreach ($related as $rc): ?>
          <div class="col-md-4">
            <a href="/lms/course.php?id=<?= $rc['id'] ?>" class="text-decoration-none">
              <div class="course-card">
                <img src="<?= thumbnail_url($rc['thumbnail']) ?>" alt="<?= e($rc['title']) ?>" class="card-img-top">
                <div class="card-body py-2 px-3">
                  <div class="card-title small fw-semibold" style="-webkit-line-clamp:2;display:-webkit-box;-webkit-box-orient:vertical;overflow:hidden">
                    <?= e($rc['title']) ?>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-1">
                    <?= star_rating((float)$rc['avg_rating'], false) ?>
                    <span class="fw-bold small"><?= format_price((float)$rc['price']) ?></span>
                  </div>
                </div>
              </div>
            </a>
          </div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

    </div><!-- /col-lg-8 -->

    <!-- ──────────── RIGHT: Sticky enroll card ──────────── -->
    <div class="col-lg-4">
      <div class="sticky-enroll-card" style="top:80px">

        <!-- Thumbnail on card (mobile hidden, desktop shown) -->
        <div class="d-lg-none">
          <img src="<?= thumbnail_url($course['thumbnail']) ?>"
               alt="<?= e($course['title']) ?>"
               class="w-100" style="aspect-ratio:16/9;object-fit:cover">
        </div>

        <!-- Preview video trigger on desktop -->
        <?php if ($course['preview_video']): ?>
        <div class="position-relative d-none d-lg-block">
          <img src="<?= thumbnail_url($course['thumbnail']) ?>"
               alt="<?= e($course['title']) ?>"
               class="w-100" style="aspect-ratio:16/9;object-fit:cover">
          <div class="position-absolute top-50 start-50 translate-middle"
               style="width:56px;height:56px;background:rgba(164,53,240,.9);border-radius:50%;display:grid;place-items:center;cursor:pointer"
               onclick="document.getElementById('preview-modal').style.display='flex'">
            <i class="bi bi-play-fill text-white fs-4"></i>
          </div>
          <div class="position-absolute bottom-0 start-0 end-0 text-center py-2"
               style="background:rgba(0,0,0,.6);color:white;font-size:.8rem;cursor:pointer"
               onclick="document.getElementById('preview-modal').style.display='flex'">
            <i class="bi bi-play-circle me-1"></i>Preview this course
          </div>
        </div>
        <?php endif; ?>

        <div class="p-4">
          <!-- Price -->
          <div class="mb-3">
            <div class="enroll-price" id="final-price-display" style="font-size:2rem;font-weight:800;line-height:1">
              <?= $course['price'] > 0 ? '₹' . number_format($course['price'], 2) : '<span class="text-success fs-3">Free</span>' ?>
            </div>
            <?php if ($course['discount_price']): ?>
            <div class="text-muted text-decoration-line-through small mt-1">₹<?= number_format($course['discount_price'], 2) ?></div>
            <?php endif; ?>
          </div>

          <?php if ($enrolled): ?>
          <!-- Already enrolled -->
          <a href="/lms/student/learn.php?course=<?= $course_id ?>" class="btn btn-accent w-100 btn-lg mb-3">
            <i class="bi bi-play-circle me-2"></i>Continue Learning
          </a>
          <div class="text-center text-success small">
            <i class="bi bi-check-circle-fill me-1"></i>You are enrolled in this course
          </div>
          <?php else: ?>
          <!-- Enroll form -->
          <?php if ($course['price'] > 0): ?>
          <div class="mb-3">
            <div class="input-group input-group-sm">
              <input type="text" id="coupon-input" class="form-control" placeholder="Enter coupon code">
              <button class="btn btn-outline-secondary fw-semibold" id="apply-coupon-btn"
                      data-course-id="<?= $course_id ?>">Apply</button>
            </div>
            <div id="coupon-msg" class="small mt-1"></div>
          </div>
          <?php endif; ?>

          <form method="POST" action="/lms/student/enroll.php">
            <?= csrf_field() ?>
            <input type="hidden" name="course_id" value="<?= $course_id ?>">
            <input type="hidden" name="coupon_code" id="coupon-hidden" value="">
            <button type="submit" class="btn btn-accent w-100 btn-lg mb-2 fw-bold">
              <?= $course['price'] > 0 ? '<i class="bi bi-lock me-2"></i>Enroll Now' : '<i class="bi bi-gift me-2"></i>Enroll for Free' ?>
            </button>
          </form>

          <?php if (!is_logged_in()): ?>
          <div class="text-center my-2 text-muted small">or</div>
          <a href="/lms/login.php" class="btn btn-outline-secondary w-100 mb-2">
            <i class="bi bi-box-arrow-in-right me-2"></i>Log in to Enroll
          </a>
          <?php elseif (is_student()): ?>
          <button class="btn btn-outline-secondary w-100 btn-wishlist d-flex align-items-center justify-content-center gap-2 mb-2 <?= $in_wish ? 'active' : '' ?>"
                  data-course-id="<?= $course_id ?>">
            <i class="bi bi-heart<?= $in_wish ? '-fill text-danger' : '' ?>"></i>
            <?= $in_wish ? 'In Wishlist' : 'Add to Wishlist' ?>
          </button>
          <?php endif; ?>

          <p class="text-center text-muted small mb-0">30-Day Money-Back Guarantee</p>
          <?php endif; ?>

          <!-- Course includes -->
          <div class="mt-4 pt-3 border-top">
            <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing:.05em;color:var(--muted)">This Course Includes</h6>
            <ul class="list-unstyled mb-0">
              <li class="d-flex align-items-center gap-2 mb-2 small">
                <i class="bi bi-play-circle text-accent" style="width:16px"></i>
                <span><?= format_duration($total_duration * 60) ?> on-demand video</span>
              </li>
              <li class="d-flex align-items-center gap-2 mb-2 small">
                <i class="bi bi-collection-play text-accent" style="width:16px"></i>
                <span><?= $total_lessons ?> lessons in <?= count($sections) ?> sections</span>
              </li>
              <li class="d-flex align-items-center gap-2 mb-2 small">
                <i class="bi bi-phone text-accent" style="width:16px"></i>
                <span>Access on mobile &amp; desktop</span>
              </li>
              <li class="d-flex align-items-center gap-2 mb-2 small">
                <i class="bi bi-infinity text-accent" style="width:16px"></i>
                <span>Full lifetime access</span>
              </li>
              <li class="d-flex align-items-center gap-2 small">
                <i class="bi bi-award text-accent" style="width:16px"></i>
                <span>Certificate of completion</span>
              </li>
            </ul>
          </div>

          <!-- Share -->
          <div class="mt-3 pt-3 border-top text-center">
            <small class="text-muted fw-semibold">Share this course</small>
            <div class="d-flex justify-content-center gap-2 mt-2">
              <a href="https://twitter.com/intent/tweet?text=<?= urlencode($course['title']) ?>&url=<?= urlencode('http://localhost/lms/course.php?id=' . $course_id) ?>"
                 target="_blank" class="btn btn-sm btn-outline-secondary px-3"><i class="bi bi-twitter-x"></i></a>
              <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode('http://localhost/lms/course.php?id=' . $course_id) ?>"
                 target="_blank" class="btn btn-sm btn-outline-secondary px-3"><i class="bi bi-linkedin"></i></a>
              <button onclick="navigator.clipboard.writeText(window.location.href);showToast('Link copied!','success')"
                      class="btn btn-sm btn-outline-secondary px-3"><i class="bi bi-link-45deg"></i></button>
            </div>
          </div>
        </div>
      </div>
    </div><!-- /col-lg-4 -->

  </div><!-- /row -->
</div><!-- /container -->

<!-- ================================================================
     PREVIEW VIDEO MODAL
     ================================================================ -->
<?php if ($course['preview_video']): ?>
<div id="preview-modal"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:9999;align-items:center;justify-content:center;padding:1rem"
     onclick="if(event.target===this){closePreview()}">
  <div style="width:100%;max-width:820px;position:relative">
    <button onclick="closePreview()"
            style="position:absolute;top:-44px;right:0;background:none;border:none;color:#fff;font-size:1.5rem;cursor:pointer">
      <i class="bi bi-x-circle-fill"></i> Close
    </button>
    <div class="ratio ratio-16x9">
      <iframe id="preview-iframe"
              src="<?= e($course['preview_video']) ?>&autoplay=1"
              frameborder="0"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowfullscreen style="border-radius:12px"></iframe>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Scroll to top -->
<button id="scroll-top-btn" class="btn btn-accent rounded-circle shadow"
  style="position:fixed;bottom:1.5rem;right:1.5rem;width:44px;height:44px;display:none;place-items:center;z-index:999">
  <i class="bi bi-chevron-up"></i>
</button>

<style>
/* Description toggle */
#desc-content.expanded { max-height:none; }
#desc-content.expanded #desc-fade { display:none; }

/* Enroll card thumbnail play button hover */
.position-relative:hover .translate-middle {
  transform: translate(-50%, -50%) scale(1.1) !important;
  transition: transform .2s;
}
</style>

<script>
// Description expand/collapse
const descContent = document.getElementById('desc-content');
const descToggle  = document.getElementById('desc-toggle');
const descFade    = document.getElementById('desc-fade');
if (descToggle) {
  descToggle.addEventListener('click', () => {
    const expanded = descContent.classList.toggle('expanded');
    descToggle.innerHTML = expanded
      ? 'Show less <i class="bi bi-chevron-up ms-1"></i>'
      : 'Show more <i class="bi bi-chevron-down ms-1"></i>';
    if (descFade) descFade.style.display = expanded ? 'none' : 'block';
  });
}

// Preview modal
function closePreview() {
  const modal = document.getElementById('preview-modal');
  if (modal) {
    modal.style.display = 'none';
    // Stop video by resetting src
    const iframe = document.getElementById('preview-iframe');
    if (iframe) { const s = iframe.src; iframe.src = ''; iframe.src = s.replace('&autoplay=1',''); }
  }
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closePreview(); });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
