<?php
/**
 * Enrollment handler — POST only
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_role('student', '/lms/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /lms/index.php'); exit; }
verify_csrf();

$uid       = current_user_id();
$course_id = (int)($_POST['course_id'] ?? 0);
$coupon    = trim($_POST['coupon_code'] ?? '');

$course = db_fetch_one($conn, "SELECT * FROM courses WHERE id=? AND status='approved'", "i", [$course_id]);
if (!$course) { set_flash('error', 'Course not found.'); header('Location: /lms/courses.php'); exit; }

if (is_enrolled($conn, $uid, $course_id)) {
    set_flash('info', 'You are already enrolled!');
    header("Location: /lms/student/learn.php?course=$course_id"); exit;
}

$amount = (float)$course['price'];
$final_amount = $amount;

// Apply coupon
if ($coupon && $amount > 0) {
    $result = apply_coupon($conn, $coupon, $amount);
    if ($result['valid']) {
        $final_amount = $result['final'];
    }
}

// If paid course, redirect to payment page
if ($final_amount > 0) {
    header("Location: /lms/student/payment.php?course_id=$course_id" . ($coupon ? "&coupon=" . urlencode($coupon) : ""));
    exit;
}

// For free courses or fully discounted ones, enroll immediately
db_insert($conn,
    "INSERT INTO enrollments (user_id, course_id, amount_paid, coupon_code, payment_status) VALUES (?,?,?,?,?)",
    "iidss", [$uid, $course_id, $final_amount, $coupon ?: null, 'success']);

set_flash('success', 'Enrolled successfully! Happy learning 🎉');
header("Location: /lms/student/learn.php?course=$course_id");
exit;
