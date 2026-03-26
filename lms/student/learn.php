<?php
/**
 * Course Learning Page — video player + curriculum sidebar
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('student', '/lms/login.php');

$uid       = current_user_id();
$course_id = (int)($_GET['course']  ?? 0);
$lesson_id = (int)($_GET['lesson']  ?? 0);

// Check enrollment
if (!$course_id || !is_enrolled($conn, $uid, $course_id)) {
    set_flash('error', 'Please enroll first.');
    header('Location: /lms/courses.php'); exit;
}

$course = db_fetch_one($conn, "SELECT * FROM courses WHERE id=?", "i", [$course_id]);

// Get all sections + lessons
$sections = db_fetch_all($conn,
    "SELECT * FROM sections WHERE course_id=? ORDER BY sort_order", "i", [$course_id]);
$all_lessons = [];
foreach ($sections as &$sec) {
    $sec['lessons'] = db_fetch_all($conn,
        "SELECT * FROM lessons WHERE section_id=? ORDER BY sort_order", "i", [$sec['id']]);
    foreach ($sec['lessons'] as $l) $all_lessons[] = $l;
}
unset($sec);

// Default to first lesson
if (!$lesson_id && !empty($all_lessons)) $lesson_id = $all_lessons[0]['id'];
$lesson = db_fetch_one($conn, "SELECT * FROM lessons WHERE id=? AND course_id=?", "ii", [$lesson_id, $course_id]);

// Progress data
$completed_ids = array_column(db_fetch_all($conn,
    "SELECT lesson_id FROM lesson_progress WHERE user_id=? AND course_id=? AND completed=1",
    "ii", [$uid, $course_id]), 'lesson_id');
$progress = course_progress($conn, $uid, $course_id);
$already_completed = in_array($lesson_id, $completed_ids);

$page_title = $lesson ? e($lesson['title']) : 'Learning';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?> — LearnHub</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap">
<link rel="stylesheet" href="/lms/assets/css/main.css">
<style>
body { background: #1c1d1f; color: #fff; }
.learn-topbar { background: #1c1d1f; border-bottom: 1px solid #3e4143; padding: .6rem 1.5rem; }
.learn-topbar a { color: #d1d7dc; }
.video-area { background: #000; }
.lesson-meta { background: #1c1d1f; color: #d1d7dc; padding: 1.25rem 1.5rem; border-bottom: 1px solid #3e4143; }
.learn-sidebar { background: #fff; color: #1c1d1f; height: calc(100vh - 56px); overflow-y: auto; }
.learn-sidebar .sec-title { background: #f7f9fa; font-size: .8rem; font-weight: 700; padding: .6rem 1rem; border-bottom: 1px solid #e8e8e8; color: #6a6f73; text-transform: uppercase; letter-spacing: .05em; }
</style>
</head>
<body>

<!-- Top bar -->
<div class="learn-topbar d-flex align-items-center gap-3">
  <a href="/lms/student/dashboard.php" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>My Learning</a>
  <span class="text-muted">|</span>
  <span class="fw-semibold text-white small d-none d-md-inline"><?= e($course['title']) ?></span>
  <div class="ms-auto d-flex align-items-center gap-2">
    <small class="text-muted"><?= $progress ?>% complete</small>
    <div class="progress" style="width:120px;height:8px">
      <div class="progress-bar progress-bar-accent" id="course-progress-bar"
           style="width:<?= $progress ?>%" aria-valuenow="<?= $progress ?>">
      </div>
    </div>
  </div>
</div>

<div class="d-flex" style="height:calc(100vh - 56px)">
  <!-- Video + content -->
  <div class="flex-grow-1 overflow-auto video-area">
    <?php if ($lesson && $lesson['video_url']): ?>
    <div class="video-wrapper" style="border-radius:0;padding-bottom:56.25%;position:relative;background:#000">
      <iframe src="<?= e($lesson['video_url']) ?>"
              frameborder="0"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
              allowfullscreen
              style="position:absolute;top:0;left:0;width:100%;height:100%;border:0"
              title="<?= e($lesson['title']) ?>">
      </iframe>
    </div>
    <?php else: ?>
    <div class="d-flex align-items-center justify-content-center bg-dark" style="height:400px">
      <div class="text-center text-muted">
        <i class="bi bi-camera-video-off fs-1 d-block mb-3"></i>
        <p class="mb-0">No video available for this lesson.</p>
        <small>Check back later or contact your instructor.</small>
      </div>
    </div>
    <?php endif; ?>

    <div class="lesson-meta">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <h5 class="fw-bold mb-1"><?= e($lesson['title'] ?? 'Select a lesson') ?></h5>
          <small class="text-muted"><?= $lesson ? format_duration($lesson['duration']) : '' ?></small>
        </div>
        <div class="d-flex gap-2">
          <?php if ($lesson && !$already_completed): ?>
          <button class="btn btn-accent btn-sm" id="mark-complete-btn"
                  data-lesson-id="<?= $lesson['id'] ?>" data-course-id="<?= $course_id ?>">
            <i class="bi bi-check-circle me-1"></i>Mark Complete
          </button>
          <?php elseif ($already_completed): ?>
          <button class="btn btn-sm btn-success" disabled>
            <i class="bi bi-check-circle-fill me-1"></i>Completed
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Lesson sidebar -->
  <div class="learn-sidebar" style="width:340px;min-width:280px;flex-shrink:0">
    <div class="p-3 border-bottom">
      <strong class="small">Course Content</strong>
      <span class="float-end small text-muted"><?= count($completed_ids) ?>/<?= count($all_lessons) ?> done</span>
    </div>
    <?php foreach ($sections as $sec): ?>
    <div class="sec-title"><?= e($sec['title']) ?></div>
    <?php foreach ($sec['lessons'] as $l):
      $is_done   = in_array($l['id'], $completed_ids);
      $is_active = $l['id'] === $lesson_id;
    ?>
    <a href="?course=<?= $course_id ?>&lesson=<?= $l['id'] ?>" class="text-decoration-none">
      <div class="lesson-item <?= $is_active ? 'active' : '' ?>" data-lesson-id="<?= $l['id'] ?>">
        <?php if ($is_done): ?>
          <i class="bi bi-check-circle-fill check-icon"></i>
        <?php else: ?>
          <i class="bi bi-play-circle text-muted"></i>
        <?php endif; ?>
        <span class="flex-grow-1 small"><?= e($l['title']) ?></span>
        <small class="text-muted"><?= format_duration($l['duration']) ?></small>
      </div>
    </a>
    <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/lms/assets/js/main.js"></script>
</body>
</html>
