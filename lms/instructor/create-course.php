<?php
/**
 * Instructor — Create New Course
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('instructor', '/lms/login.php');

$uid        = current_user_id();
$categories = db_fetch_all($conn, "SELECT * FROM categories ORDER BY name");
$errors     = [];
$form       = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Validate
    $title      = trim($form['title']     ?? '');
    $short_desc = trim($form['short_desc'] ?? '');
    $desc       = trim($form['description']?? '');
    $price      = (float)($form['price']   ?? 0);
    $cat_id     = (int)($form['category_id'] ?? 0);
    $level      = $form['level'] ?? 'all';
    $language   = trim($form['language'] ?? 'English');

    if (!$title)  $errors[] = 'Course title is required.';
    if (!$cat_id) $errors[] = 'Please select a category.';
    if (!in_array($level, ['beginner','intermediate','advanced','all'])) $errors[] = 'Invalid level.';
    if ($price < 0) $errors[] = 'Price cannot be negative.';

    // Thumbnail upload
    $thumbnail = null;
    if (!empty($_FILES['thumbnail']['name'])) {
        $up = handle_upload($_FILES['thumbnail'], 'thumbnails',
            ['image/jpeg','image/png','image/webp'], 5 * 1024 * 1024);
        if (!$up['ok']) $errors[] = 'Thumbnail: ' . $up['error'];
        else $thumbnail = $up['filename'];
    }

    if (empty($errors)) {
        $slug = slugify($title);
        // Ensure slug is unique
        $existing = db_fetch_one($conn, "SELECT id FROM courses WHERE slug=?", "s", [$slug]);
        if ($existing) $slug .= '-' . time();

        $course_id = db_insert($conn,
            "INSERT INTO courses (title, slug, description, short_desc, price, thumbnail, instructor_id, category_id, level, language, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,'pending')",
            "ssssdsiiss",
            [$title, $slug, $desc, $short_desc, $price, $thumbnail, $uid, $cat_id, $level, $language]
        );

        // Create default section
        $sec_id = db_insert($conn,
            "INSERT INTO sections (course_id, title, sort_order) VALUES (?,?,1)",
            "is", [$course_id, 'Section 1: Introduction']
        );

        // Add lessons from dynamic rows
        $lesson_titles   = $_POST['lesson_title']    ?? [];
        $lesson_videos   = $_POST['lesson_video']    ?? [];
        $lesson_durations= $_POST['lesson_duration'] ?? [];
        foreach ($lesson_titles as $i => $lt) {
            $lt = trim($lt);
            if (!$lt) continue;
            $lv  = trim($lesson_videos[$i] ?? '');
            $ld  = (int)($lesson_durations[$i] ?? 0) * 60; // minutes → seconds
            db_query($conn,
                "INSERT INTO lessons (section_id, course_id, title, video_url, duration, sort_order) VALUES (?,?,?,?,?,?)",
                "iissii", [$sec_id, $course_id, $lt, $lv, $ld, $i + 1]
            );
        }

        // Update total_duration
        db_query($conn,
            "UPDATE courses SET total_duration=(SELECT COALESCE(SUM(duration),0) FROM lessons WHERE course_id=?) WHERE id=?",
            "ii", [$course_id, $course_id]
        );

        set_flash('success', 'Course submitted for review! We\'ll notify you once it\'s approved.');
        header('Location: /lms/instructor/courses.php');
        exit;
    }
}

$page_title = 'Create New Course';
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
        <a class="nav-link active" href="/lms/instructor/create-course.php"><i class="bi bi-plus-circle"></i>New Course</a>
        <a class="nav-link" href="/lms/instructor/students.php"><i class="bi bi-people"></i>Students</a>
        <a class="nav-link" href="/lms/instructor/earnings.php"><i class="bi bi-cash-stack"></i>Earnings</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>

    <div class="col-lg-10 p-4">
      <div class="d-flex align-items-center gap-3 mb-4">
        <a href="/lms/instructor/courses.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
        <div>
          <h4 class="fw-bold mb-0">Create New Course</h4>
          <small class="text-muted">Fill in the details below and submit for admin review</small>
        </div>
      </div>

      <?php if ($errors): ?>
      <div class="alert alert-danger">
        <strong>Please fix the following errors:</strong>
        <ul class="mb-0 mt-1">
          <?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <div class="row g-4">
          <!-- Left: main info -->
          <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-lms mb-4">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Course Information</h5>
                <div class="mb-3">
                  <label class="form-label">Course Title <span class="text-danger">*</span></label>
                  <input type="text" name="title" class="form-control" maxlength="220"
                         placeholder="e.g. The Complete PHP & MySQL Bootcamp"
                         value="<?= e($form['title'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Short Description</label>
                  <input type="text" name="short_desc" class="form-control" maxlength="400"
                         placeholder="One-line hook for course cards"
                         value="<?= e($form['short_desc'] ?? '') ?>">
                </div>
                <div class="mb-3">
                  <label class="form-label">Full Description</label>
                  <textarea name="description" class="form-control" rows="6"
                            placeholder="Describe what students will learn, prerequisites, etc."><?= e($form['description'] ?? '') ?></textarea>
                </div>
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="form-label">Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                      <option value="">Select category…</option>
                      <?php foreach ($categories as $cat): ?>
                      <option value="<?= $cat['id'] ?>" <?= ($form['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                      </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Level</label>
                    <select name="level" class="form-select">
                      <?php foreach (['all'=>'All Levels','beginner'=>'Beginner','intermediate'=>'Intermediate','advanced'=>'Advanced'] as $v => $l): ?>
                      <option value="<?= $v ?>" <?= ($form['level'] ?? 'all') === $v ? 'selected' : '' ?>><?= $l ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Language</label>
                    <input type="text" name="language" class="form-control"
                           value="<?= e($form['language'] ?? 'English') ?>">
                  </div>
                </div>
              </div>
            </div>

            <!-- Lessons -->
            <div class="card border-0 shadow-sm rounded-lms mb-4">
              <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h5 class="fw-bold mb-0">Lessons</h5>
                  <button type="button" id="add-lesson-btn" class="btn btn-sm btn-outline-accent">
                    <i class="bi bi-plus me-1"></i>Add Lesson
                  </button>
                </div>
                <div class="row g-2 mb-2 d-none d-md-flex">
                  <div class="col-md-5"><small class="text-muted fw-semibold">Title</small></div>
                  <div class="col-md-5"><small class="text-muted fw-semibold">Video URL</small></div>
                  <div class="col-md-1"><small class="text-muted fw-semibold">Min</small></div>
                </div>
                <div id="lessons-container">
                  <div class="lesson-row border rounded p-3 mb-2">
                    <div class="row g-2 align-items-center">
                      <div class="col-md-5">
                        <input type="text" name="lesson_title[]" class="form-control form-control-sm"
                               placeholder="Lesson title" required>
                      </div>
                      <div class="col-md-5">
                        <input type="url" name="lesson_video[]" class="form-control form-control-sm"
                               placeholder="https://www.youtube.com/embed/...">
                      </div>
                      <div class="col-md-1">
                        <input type="number" name="lesson_duration[]" class="form-control form-control-sm"
                               placeholder="Min" min="0" value="5">
                      </div>
                      <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-lesson-btn"><i class="bi bi-trash"></i></button>
                      </div>
                    </div>
                  </div>
                </div>
                <p class="text-muted small mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>Use YouTube embed URLs: <code>https://www.youtube.com/embed/VIDEO_ID</code></p>
              </div>
            </div>
          </div>

          <!-- Right: media + pricing -->
          <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-lms mb-4">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Course Thumbnail</h5>
                <img id="thumb-preview" src="/lms/assets/images/course-placeholder.jpg"
                     class="w-100 rounded mb-3" style="aspect-ratio:16/9;object-fit:cover;display:block" alt="">
                <input type="file" name="thumbnail" class="form-control form-control-sm img-preview-input"
                       accept="image/jpeg,image/png,image/webp" data-preview="thumb-preview">
                <small class="text-muted">JPG / PNG / WebP, max 5MB</small>
              </div>
            </div>

            <div class="card border-0 shadow-sm rounded-lms mb-4">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Pricing</h5>
                <label class="form-label">Price (₹) — set 0 for free</label>
                <div class="input-group">
                  <span class="input-group-text">₹</span>
                  <input type="number" name="price" class="form-control" min="0" step="0.01"
                         placeholder="0.00" value="<?= e($form['price'] ?? '0') ?>">
                </div>
                <small class="text-muted">Platform takes 30% commission. Instructor earns 70%.</small>
              </div>
            </div>

            <div class="card border-0 shadow-sm rounded-lms bg-light-lms">
              <div class="card-body p-4">
                <h6 class="fw-bold mb-2"><i class="bi bi-info-circle text-accent me-1"></i>Submission Note</h6>
                <p class="text-muted small mb-0">Your course will be reviewed by an admin before going live. This typically takes 1–2 business days.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex gap-3 mt-2">
          <button type="submit" class="btn btn-accent btn-lg px-5 fw-semibold">
            <i class="bi bi-send me-2"></i>Submit for Review
          </button>
          <a href="/lms/instructor/courses.php" class="btn btn-outline-secondary btn-lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
