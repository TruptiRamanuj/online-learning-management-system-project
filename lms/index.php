<?php
/**
 * LearnHub Homepage — Great Learning inspired
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'LearnHub — Learn Tech Skills Online | Free & Paid Courses';

// All approved courses with full stats
$all_courses = db_fetch_all($conn,
    "SELECT c.*, u.name AS instructor_name, cat.name AS category_name, cat.id AS cat_id,
            COALESCE(AVG(r.rating),0) AS avg_rating,
            COUNT(DISTINCT r.id) AS review_count,
            COUNT(DISTINCT e.id) AS enrollment_count
     FROM courses c
     JOIN users u ON c.instructor_id = u.id
     JOIN categories cat ON c.category_id = cat.id
     LEFT JOIN reviews r ON r.course_id = c.id
     LEFT JOIN enrollments e ON e.course_id = c.id
     WHERE c.status = 'approved'
     GROUP BY c.id
     ORDER BY enrollment_count DESC"
);

// Categories with course counts
$categories = db_fetch_all($conn,
    "SELECT cat.*, COUNT(c.id) AS course_count
     FROM categories cat
     LEFT JOIN courses c ON c.category_id = cat.id AND c.status='approved'
     GROUP BY cat.id ORDER BY course_count DESC"
);

// Platform stats
$stats = [
    'learners'    => db_fetch_one($conn, "SELECT COUNT(*) AS n FROM users WHERE role='student'")['n'] ?? 0,
    'courses'     => db_fetch_one($conn, "SELECT COUNT(*) AS n FROM courses WHERE status='approved'")['n'] ?? 0,
    'instructors' => db_fetch_one($conn, "SELECT COUNT(*) AS n FROM users WHERE role='instructor'")['n'] ?? 0,
    'lessons'     => db_fetch_one($conn, "SELECT COUNT(*) AS n FROM lessons")['n'] ?? 0,
];

// Wishlist
$wishlist_ids = [];
if (is_logged_in() && is_student()) {
    $wl = db_fetch_all($conn, "SELECT course_id FROM wishlist WHERE user_id=?", "i", [current_user_id()]);
    $wishlist_ids = array_column($wl, 'course_id');
}

// Group courses by category for tabs
$courses_by_cat = [];
foreach ($all_courses as $c) {
    $courses_by_cat[$c['cat_id']][] = $c;
}

// Free courses
$free_courses = array_filter($all_courses, fn($c) => $c['price'] == 0);

// Testimonials
$testimonials = [
    ['name'=>'Rahul Sharma',   'role'=>'Software Engineer @ TCS',      'avatar'=>'R', 'color'=>'#a435f0',
     'text'=>'LearnHub transformed my career. I completed the PHP & MySQL bootcamp and landed a job at TCS within 3 months. The hands-on projects were exactly what employers look for.'],
    ['name'=>'Priya Nair',     'role'=>'Data Analyst @ Infosys',        'avatar'=>'P', 'color'=>'#0d6efd',
     'text'=>'The Python Data Science course is world-class. Bob explains complex ML concepts so clearly. I went from zero data science knowledge to building real ML models at work.'],
    ['name'=>'Arjun Mehta',    'role'=>'Frontend Developer @ Wipro',    'avatar'=>'A', 'color'=>'#198754',
     'text'=>'I was a complete beginner. The HTML/CSS/JS course gave me 30+ real projects for my portfolio. Within 2 months I had a junior developer job offer. Best investment ever!'],
    ['name'=>'Sneha Patel',    'role'=>'UX Designer @ Accenture',       'avatar'=>'S', 'color'=>'#dc3545',
     'text'=>'The UI/UX Design masterclass with Figma is incredible. The mobile banking app project was exactly what interviewers wanted to see. I got placed at Accenture!'],
    ['name'=>'Vikram Singh',   'role'=>'Full Stack Dev @ Startup',      'avatar'=>'V', 'color'=>'#fd7e14',
     'text'=>'React.js course is the most comprehensive I have found. After completing it I built my startup\'s entire frontend. The Redux Toolkit section especially saved me weeks.'],
];

// Learning paths
$paths = [
    ['icon'=>'bi-code-slash',    'color'=>'#a435f0', 'title'=>'Full Stack Web Dev',   'desc'=>'HTML → CSS → JS → PHP → React', 'courses'=>3],
    ['icon'=>'bi-bar-chart-line','color'=>'#0d6efd', 'title'=>'Data Science & AI',    'desc'=>'Python → NumPy → ML → TensorFlow','courses'=>2],
    ['icon'=>'bi-palette',       'color'=>'#e91e8c', 'title'=>'UI/UX Design',          'desc'=>'UX Research → Figma → Design Systems','courses'=>1],
    ['icon'=>'bi-phone',         'color'=>'#198754', 'title'=>'Backend Engineering',   'desc'=>'Node.js → Django → APIs → Databases','courses'=>2],
];

include __DIR__ . '/includes/header.php';
?>

<!-- ════════════════════════════════════════════════════════════
     HERO — Great Learning style: dark with gradient + search
     ════════════════════════════════════════════════════════════ -->
<section class="gl-hero" style="
  background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
  padding: 70px 0 60px; position: relative; overflow: hidden;">
  <!-- Background particles -->
  <div style="position:absolute;inset:0;pointer-events:none;overflow:hidden">
    <?php for ($i = 0; $i < 20; $i++): ?>
    <div style="
      position:absolute;
      width:<?= rand(4,10) ?>px; height:<?= rand(4,10) ?>px;
      background:rgba(164,53,240,<?= rand(1,4)/10 ?>);
      border-radius:50%;
      top:<?= rand(5,95) ?>%;left:<?= rand(5,95) ?>%;
      animation: float <?= rand(4,8) ?>s ease-in-out infinite alternate;
      animation-delay:<?= rand(0,4) ?>s"></div>
    <?php endfor; ?>
  </div>

  <div class="container" style="position:relative;z-index:2">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
         <!-- Badge -->
        

        <h1 class="fw-black mb-4 text-white" style="font-size:clamp(2rem,5vw,3.2rem);line-height:1.15">
          Learn In-Demand<br>
          <span style="background:linear-gradient(90deg,#a435f0,#ec4899);-webkit-background-clip:text;-webkit-text-fill-color:transparent">Tech Skills</span>
          &amp; Get Hired
        </h1>

        <p class="mb-5" style="color:#a8b0c0;font-size:1.1rem;max-width:520px;line-height:1.7">
          Join <strong style="color:white"><?= number_format($stats['learners']) ?>+ learners</strong> mastering web development,
          data science, AI, and design with hands-on projects and expert instructors.
        </p>

        <!-- Search bar -->
        <form action="/lms/courses.php" method="GET" class="mb-4">
          <div class="d-flex gap-2" style="max-width:540px">
            <div class="position-relative flex-grow-1">
              <i class="bi bi-search position-absolute" style="left:16px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:1.1rem"></i>
              <input type="search" name="q" class="form-control form-control-lg border-0"
                     style="padding-left:48px;border-radius:50px;font-size:.95rem;height:54px;box-shadow:0 0 0 2px rgba(164,53,240,.3)"
                     placeholder="Search courses, skills, topics...">
            </div>
            <button type="submit" class="btn btn-lg px-4 fw-bold"
                    style="background:linear-gradient(135deg,#a435f0,#ec4899);color:white;border:none;border-radius:50px;white-space:nowrap;min-width:120px">
              Explore
            </button>
          </div>
        </form>

        <!-- Quick links -->
        <div class="d-flex flex-wrap gap-2 mb-4">
          <?php $popular = ['Web Development','Data Science','Machine Learning','React.js','Python','UI/UX Design']; ?>
          <?php foreach ($popular as $tag): ?>
          <a href="/lms/courses.php?q=<?= urlencode($tag) ?>"
             class="text-decoration-none px-3 py-1 rounded-pill small"
             style="background:rgba(255,255,255,.08);color:#d1d7dc;border:1px solid rgba(255,255,255,.12);transition:.2s"
             onmouseover="this.style.background='rgba(164,53,240,.3)'"
             onmouseout="this.style.background='rgba(255,255,255,.08)'">
            <?= $tag ?>
          </a>
          <?php endforeach; ?>
        </div>

        <!-- Trust badges -->
        <div class="d-flex flex-wrap gap-4" style="color:#6b7280;font-size:.85rem">
          <span style="color:#d1d7dc"><i class="bi bi-check-circle-fill text-success me-1"></i>Free courses available</span>
          <span style="color:#d1d7dc"><i class="bi bi-check-circle-fill text-success me-1"></i>Industry certificates</span>
          <span style="color:#d1d7dc"><i class="bi bi-check-circle-fill text-success me-1"></i>Lifetime access</span>
          <span style="color:#d1d7dc"><i class="bi bi-check-circle-fill text-success me-1"></i>30-day refund</span>
        </div>
      </div>

      <!-- Hero right: floating course cards preview -->
       <div class="col-lg-5 d-none d-lg-block">
        <div style="position:relative;height:380px"> 
          <!-- Main card -->

           <div style="position:absolute;top:0;left:20px;right:0;background:white;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.4)">
            <img src="assets/images/girl with laptop.jpg"  style="width:100%;height:400px;object-fit:cover">
           <!-- <?php $hero_c = $all_courses[0] ?? null; if ($hero_c): ?>
            <img src="<?= thumbnail_url($hero_c['thumbnail']) ?>"
                 style="width:100%;height:160px;object-fit:cover" alt="">
            <div class="p-3">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge" style="background:var(--accent-light);color:var(--accent);font-size:.7rem"><?= e($hero_c['category_name']) ?></span>
                <span style="font-weight:800;color:var(--accent)"><?= format_price((float)$hero_c['price']) ?></span>
              </div>
              <div style="font-weight:700;font-size:.9rem;color:#1c1d1f"><?= e(mb_strimwidth($hero_c['title'],0,50,'…')) ?></div>
              <div class="d-flex align-items-center gap-2 mt-1">
                <?= star_rating((float)$hero_c['avg_rating'], false) ?>
                <small style="color:#6a6f73">(<?= $hero_c['review_count'] ?> reviews)</small>
              </div>
            </div>
            <?php endif; ?>
          </div> -->

           <!-- Floating stat badges -->
          
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ════════════════ STATS TICKER ════════════════ -->
<div style="background:#1c1d1f;padding:18px 0;border-top:1px solid #2d2d2d;border-bottom:1px solid #2d2d2d">
  <div class="container">
    <div class="row g-4 text-center">
      <?php $stat_items = [
        ['num'=>number_format($stats['learners']).'+'  , 'lbl'=>'Learners Enrolled', 'icon'=>'bi-people-fill',       'color'=>'#a435f0'],
        ['num'=>$stats['courses'].'+',                   'lbl'=>'Expert Courses',     'icon'=>'bi-collection-play',   'color'=>'#0d6efd'],
        ['num'=>$stats['lessons'].'+',                   'lbl'=>'Video Lessons',      'icon'=>'bi-play-circle-fill',  'color'=>'#198754'],
        ['num'=>$stats['instructors'].'+',               'lbl'=>'Top Instructors',    'icon'=>'bi-person-badge-fill', 'color'=>'#fd7e14'],
        ['num'=>'4.8★',                                  'lbl'=>'Average Rating',     'icon'=>'bi-star-fill',         'color'=>'#ffc107'],
      ];
      foreach ($stat_items as $si): ?>
      <div class="col-6 col-md">
        <div class="d-flex align-items-center justify-content-center gap-2">
          <i class="bi <?= $si['icon'] ?>" style="color:<?= $si['color'] ?>;font-size:1.4rem"></i>
          <div class="text-start">
            <div style="font-size:1.25rem;font-weight:800;color:white"><?= $si['num'] ?></div>
            <div style="font-size:.75rem;color:#6a6f73"><?= $si['lbl'] ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ════════════════ LEARNING PATHS ════════════════ -->
<section style="padding:60px 0;background:#f7f9fa">
  <div class="container">
    <div class="text-center mb-5">
      <div class="d-inline-block px-3 py-1 rounded-pill mb-3" style="background:var(--accent-light);color:var(--accent);font-size:.8rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase">Career Paths</div>
      <h2 class="fw-black mb-2" style="font-size:clamp(1.6rem,3vw,2.2rem)">Choose Your Learning Path</h2>
      <p class="text-muted" style="max-width:500px;margin:auto">Structured roadmaps designed by industry experts to take you from beginner to job-ready professional.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($paths as $path): ?>
      <div class="col-sm-6 col-lg-3">
        <div class="h-100 p-4 rounded-4 border bg-white position-relative overflow-hidden"
             style="transition:.3s;cursor:pointer"
             onmouseover="this.style.transform='translateY(-6px)';this.style.boxShadow='0 12px 32px rgba(0,0,0,.12)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
          <div style="position:absolute;top:-20px;right:-20px;width:100px;height:100px;background:<?= $path['color'] ?>;border-radius:50%;opacity:.06"></div>
          <div style="width:56px;height:56px;background:<?= $path['color'] ?>20;border-radius:14px;display:grid;place-items:center;margin-bottom:1rem">
            <i class="bi <?= $path['icon'] ?>" style="font-size:1.5rem;color:<?= $path['color'] ?>"></i>
          </div>
          <h5 class="fw-bold mb-1"><?= $path['title'] ?></h5>
          <p class="text-muted small mb-3"><?= $path['desc'] ?></p>
          <div class="d-flex align-items-center justify-content-between">
            <span class="badge rounded-pill" style="background:<?= $path['color'] ?>20;color:<?= $path['color'] ?>"><?= $path['courses'] ?> courses</span>
            <i class="bi bi-arrow-right" style="color:<?= $path['color'] ?>"></i>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ════════════════ COURSES WITH VIDEO PREVIEW TABS ════════════════ -->
<section style="padding:60px 0;background:white">
  <div class="container">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
      <div>
        <div class="d-inline-block px-3 py-1 rounded-pill mb-2" style="background:var(--accent-light);color:var(--accent);font-size:.8rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase">All Courses</div>
        <h2 class="fw-black mb-0" style="font-size:clamp(1.5rem,3vw,2rem)">Explore Our Top Courses</h2>
      </div>
      <a href="/lms/courses.php" class="btn btn-outline-accent px-4">Browse All →</a>
    </div>

    <!-- Category filter tabs -->
    <div class="d-flex gap-2 flex-wrap mb-4" id="category-tabs">
      <button class="btn btn-sm cat-tab active-tab px-4"
              style="border-radius:50px;border:1.5px solid var(--accent);background:var(--accent);color:white;font-weight:600"
              onclick="filterCat('all', this)">
        All <span class="ms-1 badge" style="background:rgba(255,255,255,.25)"><?= count($all_courses) ?></span>
      </button>
      <?php foreach ($categories as $cat):
        if (!isset($courses_by_cat[$cat['id']])) continue; ?>
      <button class="btn btn-sm cat-tab px-4"
              style="border-radius:50px;border:1.5px solid #d1d7dc;color:#3e4143;font-weight:600"
              onclick="filterCat('cat-<?= $cat['id'] ?>', this)">
        <i class="bi <?= e($cat['icon']) ?> me-1"></i><?= e($cat['name']) ?>
        <span class="ms-1 badge bg-secondary" style="opacity:.6"><?= $cat['course_count'] ?></span>
      </button>
      <?php endforeach; ?>
    </div>

    <!-- Course cards grid with VIDEO HOVER PREVIEW -->
    <div class="row g-4" id="courses-grid">
      <?php foreach ($all_courses as $c):
        $in_wish = in_array($c['id'], $wishlist_ids);
      ?>
      <div class="col-sm-6 col-lg-4 col-xl-3 course-item" data-cat="cat-<?= $c['cat_id'] ?>">
        <div class="gl-course-card h-100"
             style="border-radius:14px;overflow:hidden;border:1px solid #e8e8e8;transition:.3s;background:white;display:flex;flex-direction:column"
             onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 12px 32px rgba(0,0,0,.12)';showVideoHover(this)"
             onmouseout="this.style.transform='';this.style.boxShadow='';hideVideoHover(this)">

          <!-- Thumbnail with video hover -->
          <div class="position-relative" style="aspect-ratio:16/9;overflow:hidden">
            <!-- Static thumbnail -->
            <img src="<?= thumbnail_url($c['thumbnail']) ?>"
                 alt="<?= e($c['title']) ?>"
                 class="course-thumb w-100 h-100"
                 style="object-fit:cover;transition:.3s">

            <!-- Video preview on hover (iframe lazy-loaded) -->
            <?php if (!empty($c['preview_video'])): ?>
            <div class="video-hover-wrapper position-absolute inset-0 w-100 h-100"
                 style="top:0;left:0;right:0;bottom:0;opacity:0;transition:.4s;pointer-events:none">
              <iframe class="video-hover-iframe w-100 h-100"
                      data-src="<?= e($c['preview_video']) ?>&autoplay=1&mute=1&controls=0&loop=1&rel=0"
                      frameborder="0" style="border:0;pointer-events:none" allow="autoplay"></iframe>
            </div>
            <?php endif; ?>

            <!-- Overlay badges -->
            <div class="position-absolute top-0 start-0 m-2 d-flex gap-1 flex-wrap">
              <?php if ($c['price'] == 0): ?>
              <span class="badge bg-success">FREE</span>
              <?php endif; ?>
              <?php if ($c['is_featured']): ?>
              <span class="badge" style="background:#f59e0b">⭐ Featured</span>
              <?php endif; ?>
              <span class="badge" style="background:rgba(0,0,0,.5);color:white;font-size:.65rem"><?= ucfirst($c['level']) ?></span>
            </div>

            <!-- Wishlist -->
            <?php if (is_logged_in() && is_student()): ?>
            <button class="btn-wishlist position-absolute top-0 end-0 m-2 <?= $in_wish ? 'active' : '' ?>"
                    data-course-id="<?= $c['id'] ?>"
                    style="width:32px;height:32px;background:rgba(255,255,255,.9);border:none;border-radius:50%;display:grid;place-items:center;cursor:pointer;transition:.2s;z-index:5">
              <i class="bi bi-heart<?= $in_wish ? '-fill text-danger' : '' ?>"></i>
            </button>
            <?php endif; ?>

            <!-- Play button overlay -->
            <div class="play-overlay position-absolute top-50 start-50 translate-middle"
                 style="opacity:0;transition:.3s;pointer-events:none">
              <div style="width:48px;height:48px;background:rgba(164,53,240,.9);border-radius:50%;display:grid;place-items:center">
                <i class="bi bi-play-fill text-white fs-5"></i>
              </div>
            </div>
          </div>

          <!-- Card body -->
          <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span style="font-size:.72rem;font-weight:700;color:var(--accent);text-transform:uppercase;letter-spacing:.04em"><?= e($c['category_name']) ?></span>
              <small class="text-muted" style="font-size:.72rem"><i class="bi bi-people me-1"></i><?= number_format($c['enrollment_count']) ?></small>
            </div>

            <h6 class="fw-bold mb-1" style="font-size:.9rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.4">
              <a href="/lms/course.php?id=<?= $c['id'] ?>" class="text-decoration-none text-dark stretched-link"><?= e($c['title']) ?></a>
            </h6>

            <small class="text-muted mb-2" style="font-size:.78rem">by <?= e($c['instructor_name']) ?></small>

            <?php if ($c['avg_rating'] > 0): ?>
            <div class="d-flex align-items-center gap-1 mb-2">
              <span style="font-size:.8rem;font-weight:700;color:#b4690e"><?= number_format((float)$c['avg_rating'],1) ?></span>
              <?= star_rating((float)$c['avg_rating'], false) ?>
              <span class="text-muted" style="font-size:.75rem">(<?= $c['review_count'] ?>)</span>
            </div>
            <?php endif; ?>

            <!-- Duration + lessons -->
            <div class="d-flex gap-3 mb-2" style="font-size:.75rem;color:#6a6f73">
              <span><i class="bi bi-play-circle me-1"></i><?= $c['total_duration'] ? format_duration($c['total_duration'] * 60) : 'Self-paced' ?></span>
              <span><i class="bi bi-collection me-1"></i>Multiple lessons</span>
            </div>

            <div class="mt-auto d-flex align-items-center justify-content-between pt-2 border-top">
              <div>
                <span style="font-size:1.1rem;font-weight:800;color:#1c1d1f">
                  <?= $c['price'] > 0 ? '₹'.number_format($c['price']) : '<span style="color:#198754">Free</span>' ?>
                </span>
              </div>
              <a href="/lms/course.php?id=<?= $c['id'] ?>"
                 class="btn btn-sm px-3 fw-semibold"
                 style="background:var(--accent);color:white;border:none;border-radius:8px;font-size:.8rem;z-index:2;position:relative">
                <?= $c['price'] > 0 ? 'Enroll' : 'Start Free' ?>
              </a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="text-center mt-5">
      <a href="/lms/courses.php" class="btn btn-lg px-5 fw-bold"
         style="background:linear-gradient(135deg,#a435f0,#ec4899);color:white;border:none;border-radius:50px">
        View All <?= count($all_courses) ?> Courses <i class="bi bi-arrow-right ms-2"></i>
      </a>
    </div>
  </div>
</section>

<!-- ════════════════ FREE COURSES SECTION ════════════════ -->
<?php if (!empty($free_courses)): ?>
<section style="padding:60px 0;background:linear-gradient(135deg,#065f46,#064e3b)">
  <div class="container">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-5">
      <div>
        <span class="badge mb-2 px-3 py-2" style="background:rgba(16,185,129,.2);color:#34d399;font-size:.8rem">100% FREE</span>
        <h2 class="fw-black text-white mb-1" style="font-size:clamp(1.5rem,3vw,2rem)">Start Learning for Free</h2>
        <p style="color:#6ee7b7;margin:0">No credit card required. Learn at your own pace.</p>
      </div>
      <a href="/lms/courses.php?price=free" class="btn btn-outline-light px-4">All Free Courses →</a>
    </div>
    <div class="row g-4">
      <?php foreach (array_slice($free_courses, 0, 3) as $c): ?>
      <div class="col-md-4">
        <div style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:14px;overflow:hidden;transition:.3s"
             onmouseover="this.style.background='rgba(255,255,255,.14)'"
             onmouseout="this.style.background='rgba(255,255,255,.08)'">
          <div style="aspect-ratio:16/9;overflow:hidden">
            <img src="<?= thumbnail_url($c['thumbnail']) ?>" alt="<?= e($c['title']) ?>"
                 style="width:100%;height:100%;object-fit:cover">
          </div>
          <div class="p-3">
            <span class="badge bg-success mb-2">FREE</span>
            <h6 class="fw-bold text-white mb-1"><?= e($c['title']) ?></h6>
            <small style="color:#6ee7b7">by <?= e($c['instructor_name']) ?></small>
            <div class="mt-3">
              <a href="/lms/course.php?id=<?= $c['id'] ?>"
                 class="btn w-100 fw-bold"
                 style="background:#10b981;color:white;border:none;border-radius:8px">
                <i class="bi bi-play-circle me-2"></i>Start Learning Free
              </a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ════════════════ HOW IT WORKS ════════════════ -->
<section style="padding:60px 0;background:#f7f9fa">
  <div class="container">
    <div class="text-center mb-5">
      <div class="d-inline-block px-3 py-1 rounded-pill mb-3" style="background:var(--accent-light);color:var(--accent);font-size:.8rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase">Process</div>
      <h2 class="fw-black mb-2" style="font-size:clamp(1.5rem,3vw,2rem)">How LearnHub Works</h2>
    </div>
    <div class="row g-4 text-center">
      <?php $steps = [
        ['num'=>'01','icon'=>'bi-search',        'color'=>'#a435f0','title'=>'Discover',   'desc'=>'Search and find the perfect course for your career goals from our curated library.'],
        ['num'=>'02','icon'=>'bi-play-circle',   'color'=>'#0d6efd','title'=>'Learn',       'desc'=>'Watch high-quality HD video lessons at your own pace — anytime, anywhere.'],
        ['num'=>'03','icon'=>'bi-code-square',   'color'=>'#198754','title'=>'Practice',    'desc'=>'Build real-world projects that demonstrate your skills to potential employers.'],
        ['num'=>'04','icon'=>'bi-award',         'color'=>'#fd7e14','title'=>'Get Hired',   'desc'=>'Earn an industry-recognised certificate and land your dream job with confidence.'],
      ]; foreach ($steps as $i => $step): ?>
      <div class="col-sm-6 col-lg-3">
        <div class="position-relative">
          <?php if ($i < 3): ?>
          <div class="d-none d-lg-block" style="position:absolute;top:28px;left:calc(50% + 40px);width:calc(100% - 80px);height:2px;background:linear-gradient(90deg,<?= $step['color'] ?>,transparent);z-index:0"></div>
          <?php endif; ?>
          <div style="width:56px;height:56px;border-radius:50%;background:<?= $step['color'] ?>;color:white;display:grid;place-items:center;font-size:1.4rem;margin:auto auto 1rem;position:relative;z-index:1;box-shadow:0 4px 16px <?= $step['color'] ?>44">
            <i class="bi <?= $step['icon'] ?>"></i>
          </div>
          <div style="font-size:.75rem;font-weight:700;color:<?= $step['color'] ?>;margin-bottom:.4rem;letter-spacing:.08em"><?= $step['num'] ?></div>
          <h5 class="fw-bold mb-2"><?= $step['title'] ?></h5>
          <p class="text-muted small"><?= $step['desc'] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ════════════════ TESTIMONIALS ════════════════ -->
<section style="padding:60px 0;background:white">
  <div class="container">
    <div class="text-center mb-5">
      <div class="d-inline-block px-3 py-1 rounded-pill mb-3" style="background:var(--accent-light);color:var(--accent);font-size:.8rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase">Success Stories</div>
      <h2 class="fw-black mb-2" style="font-size:clamp(1.5rem,3vw,2rem)">Our Learners Got Placed At</h2>
      <!-- Company logos row -->
      <div class="d-flex flex-wrap justify-content-center align-items-center gap-4 mt-3 mb-2">
        <?php $companies = ['Google','Amazon','TCS','Infosys','Wipro','Accenture','Microsoft','Flipkart']; ?>
        <?php foreach ($companies as $co): ?>
        <span style="font-size:1.1rem;font-weight:800;color:#9ca3af;letter-spacing:-.02em"><?= $co ?></span>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="row g-4">
      <?php foreach ($testimonials as $t): ?>
      <div class="col-md-6 col-lg-4">
        <div style="border:1px solid #e8e8e8;border-radius:16px;padding:24px;height:100%;transition:.3s;position:relative"
             onmouseover="this.style.boxShadow='0 8px 32px rgba(0,0,0,.1)';this.style.borderColor='var(--accent)'"
             onmouseout="this.style.boxShadow='';this.style.borderColor='#e8e8e8'">
          <!-- Quote icon -->
          <div style="position:absolute;top:16px;right:20px;font-size:2.5rem;color:var(--accent);opacity:.12;font-family:Georgia,serif;line-height:1">"</div>
          <!-- Stars -->
          <div class="mb-3">
            <?php for($s=0;$s<5;$s++): ?><i class="bi bi-star-fill" style="color:#f59e0b;font-size:.8rem"></i><?php endfor; ?>
          </div>
          <p style="font-size:.9rem;line-height:1.7;color:#374151;margin-bottom:1.2rem"><?= e($t['text']) ?></p>
          <div class="d-flex align-items-center gap-3">
            <div style="width:44px;height:44px;border-radius:50%;background:<?= $t['color'] ?>;color:white;display:grid;place-items:center;font-weight:800;font-size:1.1rem;flex-shrink:0">
              <?= $t['avatar'] ?>
            </div>
            <div>
              <div style="font-weight:700;font-size:.9rem;color:#1c1d1f"><?= e($t['name']) ?></div>
              <div style="font-size:.78rem;color:#6a6f73"><?= e($t['role']) ?></div>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ════════════════ INSTRUCTORS ════════════════ -->
<section style="padding:60px 0;background:#f7f9fa">
  <div class="container">
    <div class="text-center mb-5">
      <div class="d-inline-block px-3 py-1 rounded-pill mb-3" style="background:var(--accent-light);color:var(--accent);font-size:.8rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase">Meet Our Experts</div>
      <h2 class="fw-black mb-2" style="font-size:clamp(1.5rem,3vw,2rem)">Learn from Industry Leaders</h2>
    </div>
    <?php $instructors = db_fetch_all($conn,
      "SELECT u.*, COUNT(DISTINCT c.id) AS course_count,
              COUNT(DISTINCT e.user_id) AS student_count,
              COALESCE(AVG(r.rating),0) AS avg_rating
       FROM users u
       LEFT JOIN courses c ON c.instructor_id=u.id AND c.status='approved'
       LEFT JOIN enrollments e ON e.course_id=c.id
       LEFT JOIN reviews r ON r.course_id=c.id
       WHERE u.role='instructor'
       GROUP BY u.id"); ?>
    <div class="row g-4 justify-content-center">
      <?php foreach ($instructors as $inst): ?>
      <div class="col-sm-6 col-md-4 col-lg-3">
        <div class="text-center p-4 bg-white border rounded-4"
             style="transition:.3s"
             onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,.1)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
          <div style="width:80px;height:80px;border-radius:50%;background:var(--accent);color:white;display:grid;place-items:center;font-size:2rem;font-weight:800;margin:auto auto 1rem;box-shadow:0 4px 16px rgba(164,53,240,.3)">
            <?= strtoupper(substr($inst['name'],0,1)) ?>
          </div>
          <h6 class="fw-bold mb-1"><?= e($inst['name']) ?></h6>
          <p class="text-muted small mb-3" style="font-size:.8rem"><?= e(mb_strimwidth($inst['bio'] ?? 'Expert Instructor', 0, 60, '…')) ?></p>
          <div class="d-flex justify-content-center gap-3" style="font-size:.78rem;color:#6a6f73">
            <span><i class="bi bi-star-fill text-warning me-1"></i><?= number_format((float)$inst['avg_rating'],1) ?></span>
            <span><i class="bi bi-people me-1"></i><?= $inst['student_count'] ?></span>
            <span><i class="bi bi-collection-play me-1"></i><?= $inst['course_count'] ?></span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ════════════════ CTA BANNER ════════════════ -->
<section style="padding:70px 0;background:linear-gradient(135deg,#0f0c29,#302b63,#24243e)">
  <div class="container text-center">
    <h2 class="fw-black text-white mb-3" style="font-size:clamp(1.8rem,4vw,2.8rem)">
      Ready to Start Your<br>
      <span style="background:linear-gradient(90deg,#a435f0,#ec4899);-webkit-background-clip:text;-webkit-text-fill-color:transparent">Tech Career Journey?</span>
    </h2>
    <p style="color:#a8b0c0;font-size:1.1rem;margin-bottom:2rem;max-width:500px;margin-left:auto;margin-right:auto">
      Join <?= number_format($stats['learners']) ?>+ learners already transforming their careers with LearnHub.
    </p>
    <div class="d-flex flex-wrap gap-3 justify-content-center">
      <a href="/lms/register.php" class="btn btn-lg px-5 fw-bold"
         style="background:linear-gradient(135deg,#a435f0,#ec4899);color:white;border:none;border-radius:50px">
        Get Started Free <i class="bi bi-arrow-right ms-2"></i>
      </a>
      <a href="/lms/courses.php" class="btn btn-lg px-5 fw-bold"
         style="background:rgba(255,255,255,.1);color:white;border:1px solid rgba(255,255,255,.3);border-radius:50px">
        Browse Courses
      </a>
    </div>
    <div class="d-flex flex-wrap justify-content-center gap-4 mt-4" style="color:#6b7280;font-size:.85rem">
      <span style="color:#d1d7dc"><i class="bi bi-check2 text-success me-1"></i>No credit card needed</span>
      <span style="color:#d1d7dc"><i class="bi bi-check2 text-success me-1"></i>Cancel anytime</span>
      <span style="color:#d1d7dc"><i class="bi bi-check2 text-success me-1"></i>30-day money-back</span>
    </div>
  </div>
</section>

<!-- Scroll to top -->
<button id="scroll-top-btn" class="btn btn-accent rounded-circle shadow"
  style="position:fixed;bottom:1.5rem;right:1.5rem;width:44px;height:44px;display:none;place-items:center;z-index:999">
  <i class="bi bi-chevron-up"></i>
</button>

<style>
@keyframes float { from { transform:translateY(0) } to { transform:translateY(-20px) } }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }

.cat-tab { transition:.2s !important; }
.active-tab { background:var(--accent) !important; color:white !important; border-color:var(--accent) !important; }
.cat-tab:not(.active-tab):hover { border-color:var(--accent) !important; color:var(--accent) !important; }

/* Video hover card */
.gl-course-card:hover .play-overlay { opacity:1 !important; }
.gl-course-card:hover .course-thumb { transform:scale(1.05); }
</style>

<script>
// Category filter tabs
function filterCat(cat, btn) {
  document.querySelectorAll('.cat-tab').forEach(b => {
    b.classList.remove('active-tab');
    b.style.background = '';
    b.style.color = '#3e4143';
    b.style.borderColor = '#d1d7dc';
  });
  btn.classList.add('active-tab');
  btn.style.background = 'var(--accent)';
  btn.style.color = 'white';
  btn.style.borderColor = 'var(--accent)';

  document.querySelectorAll('.course-item').forEach(item => {
    if (cat === 'all' || item.dataset.cat === cat) {
      item.style.display = '';
      item.style.animation = 'fadeIn .3s ease';
    } else {
      item.style.display = 'none';
    }
  });
}

// Video hover preview
let hoverTimers = {};
function showVideoHover(card) {
  const wrapper = card.querySelector('.video-hover-wrapper');
  const iframe  = card.querySelector('.video-hover-iframe');
  if (!wrapper || !iframe) return;
  // Delay 600ms before showing video to avoid flicker on fast mouse-overs
  hoverTimers[card] = setTimeout(() => {
    if (!iframe.src || iframe.src === 'about:blank') {
      iframe.src = iframe.dataset.src;
    }
    wrapper.style.opacity = '1';
    wrapper.style.pointerEvents = 'auto';
  }, 600);
}
function hideVideoHover(card) {
  clearTimeout(hoverTimers[card]);
  const wrapper = card.querySelector('.video-hover-wrapper');
  if (wrapper) {
    wrapper.style.opacity = '0';
    wrapper.style.pointerEvents = 'none';
  }
}

@keyframes fadeIn { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:none} }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
