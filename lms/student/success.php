<?php
/**
 * Payment Success Page
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_role('student', '/lms/login.php');

$last_enrollment = $_SESSION['last_enrollment'] ?? null;
if (!$last_enrollment) {
    header('Location: /lms/student/courses.php');
    exit;
}

$course_id = (int)$last_enrollment['course_id'];
$course = db_fetch_one($conn, "SELECT * FROM courses WHERE id=?", "i", [$course_id]);

unset($_SESSION['last_enrollment']); // Clear session

// Auto-redirect to My Courses after 7 seconds
header('Refresh: 7; URL=/lms/student/courses.php');

$page_title = "Payment Successful";
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-6">
    <div class="row justify-content-center text-center">
        <div class="col-md-7">
            <!-- Animated Success Icon -->
            <div class="mb-5">
                <div class="success-animation">
                    <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                      <circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
                      <path class="checkmark__check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                    </svg>
                </div>
            </div>

            <h1 class="fw-black mb-3 text-dark">Payment Successful!</h1>
            <p class="text-muted fs-5 mb-5 px-lg-5">
                Thank you for your purchase. You have been successfully enrolled in <strong><?= e($course['title']) ?></strong>.
            </p>

            <div class="card border-0 shadow-sm mb-5 mx-auto" style="max-width: 450px; border-radius: 15px; background: #f8f9fa;">
                <div class="card-body p-4 text-start">
                    <h6 class="text-uppercase small fw-bold text-muted mb-4 border-bottom pb-2">Order Receipt</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Course</span>
                        <span class="fw-semibold"><?= e($course['title']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Transaction ID</span>
                        <span class="text-muted">LH-<?= strtoupper(substr(md5($course_id . current_user_id()), 0, 8)) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Date</span>
                        <span class="text-muted"><?= date('d M Y, h:i A') ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold">Amount Paid</span>
                        <span class="fw-bold text-accent fs-5">₹<?= number_format($last_enrollment['amount'], 2) ?></span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-sm-row flex-column gap-3 justify-content-center">
                <a href="/lms/student/learn.php?course=<?= $course_id ?>" class="btn btn-accent btn-lg px-5 py-3 rounded-pill fw-bold shadow">
                    Start Learning Now
                </a>
                <a href="/lms/student/my_courses.php" class="btn btn-outline-secondary btn-lg px-5 py-3 rounded-pill fw-bold">
                    Go to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.py-6 { padding-top: 5rem; padding-bottom: 5rem; }

/* Checkmark Animation */
.success-animation { margin: 20px auto; }
.checkmark__circle {
  stroke-dasharray: 166;
  stroke-dashoffset: 166;
  stroke-width: 2;
  stroke-miterlimit: 10;
  stroke: #7ac142;
  fill: none;
  animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
}
.checkmark {
  width: 100px;
  height: 100px;
  border-radius: 50%;
  display: block;
  stroke-width: 2;
  stroke: #fff;
  stroke-miterlimit: 10;
  margin: 10% auto;
  box-shadow: inset 0px 0px 0px #7ac142;
  animation: fill .4s ease-in-out .4s forwards, scale .3s ease-in-out .9s both;
}
.checkmark__check {
  transform-origin: 50% 50%;
  stroke-dasharray: 48;
  stroke-dashoffset: 48;
  animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards;
}
@keyframes stroke { 100% { stroke-dashoffset: 0; } }
@keyframes scale { 0%, 100% { transform: none; } 50% { transform: scale3d(1.1, 1.1, 1); } }
@keyframes fill { 100% { box-shadow: inset 0px 0px 0px 100px #7ac142; } }
</style>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
