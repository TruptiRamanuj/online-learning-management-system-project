<?php
/**
 * Fake Payment Gateway Demo Page
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_role('student', '/lms/login.php');

$uid       = current_user_id();
$course_id = (int)($_GET['course_id'] ?? 0);
$coupon    = trim($_GET['coupon'] ?? '');

$course = db_fetch_one($conn, "SELECT * FROM courses WHERE id=? AND status='approved'", "i", [$course_id]);
if (!$course) { set_flash('error', 'Course not found.'); header('Location: /lms/courses.php'); exit; }

if (is_enrolled($conn, $uid, $course_id)) {
    set_flash('info', 'You are already enrolled!');
    header("Location: /lms/student/learn.php?course=$course_id"); exit;
}

$amount = (float)$course['price'];
$discount = 0;

// Apply coupon
if ($coupon && $amount > 0) {
    $result = apply_coupon($conn, $coupon, $amount);
    if ($result['valid']) {
        $discount = $amount - $result['final'];
        $amount   = $result['final'];
    }
}

$page_title = "Checkout - " . $course['title'];
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border-0 shadow-lg overflow-hidden" style="border-radius: 20px;">
                <div class="row g-0">
                    <!-- Left Side: Order Summary -->
                    <div class="col-md-5 bg-light p-4 p-lg-5">
                        <h4 class="fw-bold mb-4">Order Summary</h4>
                        <div class="d-flex gap-3 mb-4">
                            <img src="/lms/uploads/courses/<?= e($course['thumbnail']) ?>" 
                                 onerror="this.src='https:placehold.co/600x400?text=<?= urlencode($course['title']) ?>'"
                                 class="rounded shadow-sm" style="width: 80px; height: 60px; object-fit: cover;">
                            <div>
                                <h6 class="fw-bold mb-1"><?= e($course['title']) ?></h6>
                                <p class="text-muted small mb-0">by Learning Hub</p>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between mb-2">
                            <span>Original Price</span>
                            <span class="fw-semibold">₹<?= number_format($course['price'], 2) ?></span>
                        </div>
                        
                        <?php if ($discount > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Coupon Discount (<?= e($coupon) ?>)</span>
                            <span>-₹<?= number_format($discount, 2) ?></span>
                        </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mt-4">
                            <h5 class="fw-bold">Total</h5>
                            <h4 class="fw-bold text-accent">₹<?= number_format($amount, 2) ?></h4>
                        </div>
                        
                        <div class="mt-5 p-3 rounded bg-white shadow-sm small border-start border-4 border-warning">
                            <i class="bi bi-info-circle-fill text-warning me-2"></i>
                            <strong>Demo Mode:</strong> This is a simulated payment gateway. No real money will be charged.
                        </div>
                    </div>

                    <!-- Right Side: Payment Form -->
                    <div class="col-md-7 p-4 p-lg-5">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h4 class="fw-bold mb-0">Payment Method</h4>
                            <div class="d-flex gap-2">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" height="24" alt="PayPal">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" height="15" alt="Visa">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" height="24" alt="Mastercard">
                            </div>
                        </div>

                        <ul class="nav nav-pills mb-4 bg-light p-1 rounded-pill" id="pills-tab" role="tablist">
                            <li class="nav-item flex-fill" role="presentation">
                                <button class="nav-link active rounded-pill w-100" data-bs-toggle="pill" data-bs-target="#card" type="button">Card</button>
                            </li>
                            <li class="nav-item flex-fill" role="presentation">
                                <button class="nav-link rounded-pill w-100" data-bs-toggle="pill" data-bs-target="#upi" type="button">UPI</button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- Card Payment -->
                            <div class="tab-pane fade show active" id="card">
                                <form action="/lms/student/process_payment.php" method="POST" id="payment-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="course_id" value="<?= $course_id ?>">
                                    <input type="hidden" name="amount" value="<?= $amount ?>">
                                    <input type="hidden" name="coupon" value="<?= $coupon ?>">

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Card Number</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-credit-card"></i></span>
                                            <input type="text" class="form-control border-start-0" placeholder="4242 4242 4242 4242" value="4242424242424242">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-6 mb-3">
                                            <label class="form-label small fw-bold">Expiry Date</label>
                                            <input type="text" class="form-control" placeholder="MM/YY" value="12/28">
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label class="form-label small fw-bold">CVV</label>
                                            <input type="password" class="form-control" placeholder="***" value="123">
                                        </div>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold">Card Holder Name</label>
                                        <input type="text" class="form-control" placeholder="Full Name" value="<?= e(current_user_name()) ?>">
                                    </div>

                                    <button type="submit" class="btn btn-accent btn-lg w-100 shadow-sm py-3 fw-bold" id="pay-btn">
                                        <span class="spinner-border spinner-border-sm d-none me-2" id="pay-spinner"></span>
                                        Pay ₹<?= number_format($amount, 2) ?>
                                    </button>
                                </form>
                            </div>

                            <!-- UPI Payment -->
                            <div class="tab-pane fade" id="upi">
                                <div class="text-center py-4">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/e/e1/UPI-Logo-vector.svg" class="mb-4" height="40">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Enter UPI ID</label>
                                        <input type="text" class="form-control text-center form-control-lg" placeholder="yourname@upi" value="student@success">
                                    </div>
                                    <button type="button" class="btn btn-accent btn-lg w-100 shadow-sm py-3 fw-bold" onclick="simulatePay()">
                                        Pay via UPI
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <p class="text-muted small mb-0"><i class="bi bi-shield-lock-fill text-success me-1"></i> Secure 256-bit SSL Encrypted Payment</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function simulatePay() {
    const btn = document.getElementById('pay-btn');
    const spinner = document.getElementById('pay-spinner');
    const form = document.getElementById('payment-form');
    
    btn.disabled = true;
    spinner.classList.remove('d-none');
    
    setTimeout(() => {
        form.submit();
    }, 1500);
}

document.getElementById('payment-form').addEventListener('submit', function(e) {
    e.preventDefault();
    simulatePay();
});
</script>

<style>
.nav-pills .nav-link { color: #666; font-weight: 600; }
.nav-pills .nav-link.active { background-color: var(--accent); color: white; }
.form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 0.25rem rgba(164, 53, 240, 0.25); }
</style>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
