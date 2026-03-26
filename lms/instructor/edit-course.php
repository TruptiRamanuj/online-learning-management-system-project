<?php
/**
 * Instructor — Edit Existing Course
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('instructor', '/lms/login.php');

$uid       = current_user_id();
$course_id = (int)($_GET['id'] ?? 0);

$course = db_fetch_one($conn,
    "SELECT * FROM courses WHERE id=? AND instructor_id=?", "ii", [$course_id, $uid]);
if (!$course) { set_flash('error', 'Course not found or unauthorized.'); header('Location: /lms/instructor/courses.php'); exit; }

$categories = db_fetch_all($conn, "SELECT * FROM categories ORDER BY name");
$sections   = db_fetch_all($conn, "SELECT * FROM sections WHERE course_id=? ORDER BY sort_order", "i", [$course_id]);
foreach ($sections as &$sec) {
    $sec['lessons'] = db_fetch_all($conn,
        "SELECT * FROM lessons WHERE section_id=? ORDER BY sort_order", "i", [$sec['id']]);
}
unset($sec);

$errors = [];
$form   = $course; // pre-fill with current values

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form = array_merge($course, $_POST);

    $title      = trim($form['title']       ?? '');
    $short_desc = trim($form['short_desc']   ?? '');
    $desc       = trim($form['description']  ?? '');
    $price      = (float)($form['price']     ?? 0);
    $cat_id     = (int)($form['category_id'] ?? 0);
    $level      = $form['level']    ?? 'all';
    $language   = trim($form['language'] ?? 'English');

    if (!$title)  $errors[] = 'Course title is required.';
    if (!$cat_id) $errors[] = 'Please select a category.';

    // Thumbnail
    $thumbnail = $course['thumbnail'];
    if (!empty($_FILES['thumbnail']['name'])) {
        $up = handle_upload($_FILES['thumbnail'], 'thumbnails',
            ['image/jpeg','image/png','image/webp'], 5 * 1024 * 1024);
        if (!$up['ok']) $errors[] = 'Thumbnail: ' . $up['error'];
        else $thumbnail = $up['filename'];
    }

    if (empty($errors)) {
        db_query($conn,
            "UPDATE courses SET title=?, description=?, short_desc=?, price=?, thumbnail=?, category_id=?, level=?, language=?, status='pending', updated_at=NOW() WHERE id=?",
            "sssdsisi", [$title, $desc, $short_desc, $price, $thumbnail, $cat_id, $level, $language, $course_id]
        );

        // Update / add lessons via a simple re-sync
        $lesson_ids      = $_POST['lesson_id']       ?? [];
        $lesson_titles   = $_POST['lesson_title']    ?? [];
        $lesson_videos   = $_POST['lesson_video']    ?? [];
        $lesson_durations= $_POST['lesson_duration'] ?? [];

        // Use first section or create
        $sec = $sections[0] ?? null;
        if (!$sec) {
            $sec_id = db_insert($conn,
                "INSERT INTO sections (course_id, title, sort_order) VALUES (?,?,1)", "is", [$course_id, 'Section 1']);
        } else {
            $sec_id = $sec['id'];
        }

        // Delete lessons not in submitted IDs
        $existing_ids = array_map(fn($l) => $l['id'], $sec['lessons'] ?? []);
        $keep_ids = array_filter(array_map('intval', $lesson_ids));
        foreach ($existing_ids as $eid) {
            if (!in_array($eid, $keep_ids)) {
                db_query($conn, "DELETE FROM lessons WHERE id=?", "i", [$eid]);
            }
        }

        foreach ($lesson_titles as $i => $lt) {
            $lt = trim($lt);
            if (!$lt) continue;
            $lv  = trim($lesson_videos[$i]    ?? '');
            $ld  = (int)($lesson_durations[$i] ?? 0) * 60;
            $lid = (int)($lesson_ids[$i]       ?? 0);
            if ($lid && in_array($lid, $existing_ids)) {
                db_query($conn,
                    "UPDATE lessons SET title=?, video_url=?, duration=?, sort_order=? WHERE id=?",
                    "ssiii", [$lt, $lv, $ld, $i + 1, $lid]
                );
            } else {
                db_query($conn,
                    "INSERT INTO lessons (section_id, course_id, title, video_url, duration, sort_order) VALUES (?,?,?,?,?,?)",
                    "iissii", [$sec_id, $course_id, $lt, $lv, $ld, $i + 1]
                );
            }
        }

        db_query($conn,
            "UPDATE courses SET total_duration=(SELECT COALESCE(SUM(duration),0) FROM lessons WHERE course_id=?) WHERE id=?",
            "ii", [$course_id, $course_id]
        );

        set_flash('success', 'Course updated and resubmitted for review.');
        header('Location: /lms/instructor/courses.php'); exit;
    }
}

$all_lessons = [];
foreach ($sections as $sec) {
    foreach ($sec['lessons'] as $l) $all_lessons[] = $l;
}

$page_title = 'Edit Course';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid p-0">
  <div class="row g-0">
    <div class="col-lg-2 dash-sidebar d-none d-lg-block">
      <div class="sidebar-logo"><span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>LearnHub</div>
      <div class="sidebar-section">Instructor</div>
      <nav class="nav flex-column px-2 gap-1">
        <a class="nav-link" href="/lms/instructor/dashboard.php"><i class="bi bi-grid"></i>Dashboard</a>
        <a class="nav-link active" href="/lms/instructor/courses.php"><i class="bi bi-collection-play"></i>My Courses</a>
        <a class="nav-link" href="/lms/instructor/create-course.php"><i class="bi bi-plus-circle"></i>New Course</a>
        <a class="nav-link text-danger" href="/lms/logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </div>

    <div class="col-lg-10 p-4">
      <div class="d-flex align-items-center gap-3 mb-4">
        <a href="/lms/instructor/courses.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
        <div>
          <h4 class="fw-bold mb-0">Edit Course</h4>
          <small class="text-muted">Changes will re-submit the course for admin review</small>
        </div>
      </div>

      <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <div class="row g-4">
          <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-lms mb-4">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Course Information</h5>
                <div class="mb-3">
                  <label class="form-label">Course Title</label>
                  <input type="text" name="title" class="form-control" value="<?= e($form['title']) ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label">Short Description</label>
                  <input type="text" name="short_desc" class="form-control" value="<?= e($form['short_desc'] ?? '') ?>">
                </div>
                <div class="mb-3">
                  <label class="form-label">Full Description</label>
                  <textarea name="description" class="form-control" rows="5"><?= e($form['description'] ?? '') ?></textarea>
                </div>
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select">
                      <?php foreach ($categories as $cat): ?>
                      <option value="<?= $cat['id'] ?>" <?= $form['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                      </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Level</label>
                    <select name="level" class="form-select">
                      <?php foreach (['all'=>'All Levels','beginner'=>'Beginner','intermediate'=>'Intermediate','advanced'=>'Advanced'] as $v => $l): ?>
                      <option value="<?= $v ?>" <?= $form['level'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Language</label>
                    <input type="text" name="language" class="form-control" value="<?= e($form['language'] ?? 'English') ?>">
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
                <div id="lessons-container">
                  <?php foreach ($all_lessons as $i => $l): ?>
                  <div class="lesson-row border rounded p-3 mb-2">
                    <input type="hidden" name="lesson_id[]" value="<?= $l['id'] ?>">
                    <div class="row g-2 align-items-center">
                      <div class="col-md-5">
                        <input type="text" name="lesson_title[]" class="form-control form-control-sm"
                               value="<?= e($l['title']) ?>" placeholder="Lesson title" required>
                      </div>
                      <div class="col-md-5">
                        <input type="url" name="lesson_video[]" class="form-control form-control-sm"
                               value="<?= e($l['video_url'] ?? '') ?>" placeholder="YouTube embed URL">
                      </div>
                      <div class="col-md-1">
                        <input type="number" name="lesson_duration[]" class="form-control form-control-sm"
                               value="<?= intdiv($l['duration'], 60) ?>" placeholder="Min" min="0">
                      </div>
                      <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-lesson-btn"><i class="bi bi-trash"></i></button>
                      </div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-lms mb-4">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Thumbnail</h5>
                <img id="thumb-preview" src="<?= thumbnail_url($course['thumbnail']) ?>"
                     class="w-100 rounded mb-3" style="aspect-ratio:16/9;object-fit:cover" alt="">
                <input type="file" name="thumbnail" class="form-control form-control-sm img-preview-input"
                       accept="image/jpeg,image/png,image/webp" data-preview="thumb-preview">
                <small class="text-muted">Leave blank to keep current thumbnail</small>
              </div>
            </div>

            <div class="card border-0 shadow-sm rounded-lms">
              <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Pricing</h5>
                <div class="input-group">
                  <span class="input-group-text">₹</span>
                  <input type="number" name="price" class="form-control" min="0" step="0.01"
                         value="<?= e($form['price']) ?>">
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex gap-3 mt-2">
          <button type="submit" class="btn btn-accent btn-lg px-5">
            <i class="bi bi-save me-2"></i>Save Changes
          </button>
          <a href="/lms/instructor/courses.php" class="btn btn-outline-secondary btn-lg">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
