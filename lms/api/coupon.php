<?php
/**
 * API — Validate Coupon (AJAX)
 * GET /lms/api/coupon.php?code=XXX&course_id=Y
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json');

$code      = strtoupper(trim($_GET['code']      ?? ''));
$course_id = (int)($_GET['course_id'] ?? 0);

if (!$code || !$course_id) {
    echo json_encode(['valid' => false, 'msg' => 'Missing parameters']); exit;
}

$course = db_fetch_one($conn, "SELECT price FROM courses WHERE id=? AND status='approved'", "i", [$course_id]);
if (!$course) {
    echo json_encode(['valid' => false, 'msg' => 'Course not found']); exit;
}

$result = apply_coupon($conn, $code, (float)$course['price']);
echo json_encode($result);
