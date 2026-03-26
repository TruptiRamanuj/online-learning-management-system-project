<?php
/**
 * Process Fake Payment
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_role('student', '/lms/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /lms/courses.php');
    exit;
}

verify_csrf();

$uid       = current_user_id();
$course_id = (int)($_POST['course_id'] ?? 0);
$amount    = (float)($_POST['amount'] ?? 0);
$coupon    = trim($_POST['coupon'] ?? '');

// Check if already enrolled
if (is_enrolled($conn, $uid, $course_id)) {
    set_flash('info', 'You are already enrolled!');
    header("Location: /lms/student/learn.php?course=$course_id");
    exit;
}

// Randomly simulate payment success / failure
$payment_status = rand(0, 1) ? 'success' : 'failed';

// In a real scenario, you would verify the amount and coupon again here
// before inserting into the database.

if ($payment_status === 'success') {
    $enroll_id = db_insert($conn,
        "INSERT INTO enrollments (user_id, course_id, amount_paid, coupon_code, payment_status, enrolled_at, created_at) 
         VALUES (?, ?, ?, ?, ?, NOW(), NOW())",
        "iidss", [$uid, $course_id, $amount, $coupon ?: null, $payment_status]
    );

    if ($enroll_id) {
        if ($coupon) {
            db_query($conn, "UPDATE coupons SET used_count = used_count + 1 WHERE code=?", "s", [$coupon]);
        }

        $_SESSION['last_enrollment'] = [
            'course_id' => $course_id,
            'amount' => $amount,
            'date' => date('Y-m-d H:i:s')
        ];

        header("Location: /lms/student/success.php");
        exit;
    }

    set_flash('error', 'Something went wrong when saving the enrollment. Please try again.');
    header("Location: /lms/student/payment.php?course_id=$course_id");
    exit;
}

// Payment failed path
// optional: we already logged failed attempt above
set_flash('error', 'Payment failed. Please try again.');
header("Location: /lms/student/failed.php?course_id=$course_id");
exit;
