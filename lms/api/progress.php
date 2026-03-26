<?php
/**
 * API — Mark Lesson Complete (AJAX)
 * POST /lms/api/progress.php
 * Body: lesson_id=X&course_id=Y
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['ok' => false]); exit;
}

if (!is_logged_in() || !is_student()) {
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']); exit;
}

$uid       = current_user_id();
$lesson_id = (int)($_POST['lesson_id'] ?? 0);
$course_id = (int)($_POST['course_id'] ?? 0);

if (!$lesson_id || !$course_id) {
    echo json_encode(['ok' => false, 'msg' => 'Missing parameters']); exit;
}

// Verify enrollment
if (!is_enrolled($conn, $uid, $course_id)) {
    echo json_encode(['ok' => false, 'msg' => 'Not enrolled']); exit;
}

// Verify lesson belongs to course
$lesson = db_fetch_one($conn, "SELECT id FROM lessons WHERE id=? AND course_id=?", "ii", [$lesson_id, $course_id]);
if (!$lesson) {
    echo json_encode(['ok' => false, 'msg' => 'Lesson not found']); exit;
}

// Upsert progress
$existing = db_fetch_one($conn,
    "SELECT id, completed FROM lesson_progress WHERE user_id=? AND lesson_id=?", "ii", [$uid, $lesson_id]);

if (!$existing) {
    db_insert($conn,
        "INSERT INTO lesson_progress (user_id, lesson_id, course_id, completed, completed_at) VALUES (?,?,?,1,NOW())",
        "iii", [$uid, $lesson_id, $course_id]
    );
} elseif (!$existing['completed']) {
    db_query($conn,
        "UPDATE lesson_progress SET completed=1, completed_at=NOW() WHERE user_id=? AND lesson_id=?",
        "ii", [$uid, $lesson_id]
    );
}

$progress = course_progress($conn, $uid, $course_id);

echo json_encode(['ok' => true, 'progress' => $progress]);
