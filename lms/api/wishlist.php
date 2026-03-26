<?php
/**
 * API — Wishlist Toggle (AJAX)
 * POST /lms/api/wishlist.php?course_id=X
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['error' => 'Method not allowed']); exit;
}

if (!is_logged_in()) {
    echo json_encode(['status' => 'login']); exit;
}

if (!is_student()) {
    echo json_encode(['status' => 'error', 'msg' => 'Only students can use wishlist']); exit;
}

$course_id = (int)($_GET['course_id'] ?? 0);
$uid       = current_user_id();

if (!$course_id) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid course']); exit;
}

$exists = db_fetch_one($conn,
    "SELECT id FROM wishlist WHERE user_id=? AND course_id=?", "ii", [$uid, $course_id]);

if ($exists) {
    db_query($conn, "DELETE FROM wishlist WHERE user_id=? AND course_id=?", "ii", [$uid, $course_id]);
    echo json_encode(['status' => 'removed']);
} else {
    db_insert($conn, "INSERT INTO wishlist (user_id, course_id) VALUES (?,?)", "ii", [$uid, $course_id]);
    echo json_encode(['status' => 'added']);
}
