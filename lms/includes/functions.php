<?php
/**
 * Global Helper / Utility Functions
 */

// ── Base URL helper ──────────────────────────────────────────────────
if (!defined('BASE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('BASE_URL', $scheme . '://' . $host . '/lms');
}
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
}

// ── Sanitize output ──────────────────────────────────────────────────
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── Generate URL slug ────────────────────────────────────────────────
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// ── Format price ─────────────────────────────────────────────────────
function format_price(float $price): string
{
    if ($price <= 0) return '<span class="badge bg-success fs-6">Free</span>';
    return '₹' . number_format($price, 2);
}

// ── Star rating HTML ─────────────────────────────────────────────────
function star_rating(float $rating, bool $show_num = true): string
{
    $html = '<span class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i)       $html .= '<i class="bi bi-star-fill text-warning"></i>';
        elseif ($rating >= $i-0.5) $html .= '<i class="bi bi-star-half text-warning"></i>';
        else                     $html .= '<i class="bi bi-star text-warning"></i>';
    }
    $html .= '</span>';
    if ($show_num) $html .= ' <small class="text-muted">(' . number_format($rating,1) . ')</small>';
    return $html;
}

// ── Get average rating for a course ──────────────────────────────────
function get_avg_rating(mysqli $conn, int $course_id): float
{
    $row = db_fetch_one($conn,
        "SELECT COALESCE(AVG(rating),0) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE course_id=?",
        "i", [$course_id]
    );
    return $row ? round((float)$row['avg_r'], 1) : 0.0;
}

// ── Format duration (seconds → Xh Ym) ───────────────────────────────
function format_duration(int $seconds): string
{
    if ($seconds <= 0) return '0m';
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    return ($h ? "{$h}h " : '') . "{$m}m";
}

// ── Thumbnail URL ────────────────────────────────────────────────────
function thumbnail_url(?string $filename): string
{
    if ($filename && file_exists(dirname(__DIR__) . '/uploads/thumbnails/' . $filename)) {
        $path = dirname(__DIR__) . '/uploads/thumbnails/' . $filename;
        // If file starts with <svg, serve as inline data URI
        $content = file_get_contents($path);
        if ($content && str_starts_with(ltrim($content), '<svg')) {
            return 'data:image/svg+xml;base64,' . base64_encode($content);
        }
        return BASE_URL . '/uploads/thumbnails/' . urlencode($filename);
    }
    return BASE_URL . '/assets/images/course-placeholder.jpg';
}

// ── File upload handler ───────────────────────────────────────────────
/**
 * @param array  $file       $_FILES['field']
 * @param string $subdir     'thumbnails' | 'videos'
 * @param array  $allowed    mime types
 * @param int    $max_bytes
 * @return array ['ok'=>bool, 'filename'=>string|null, 'error'=>string|null]
 */
function handle_upload(array $file, string $subdir, array $allowed, int $max_bytes = 10485760): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Upload error code: ' . $file['error']];
    }
    if ($file['size'] > $max_bytes) {
        return ['ok' => false, 'filename' => null, 'error' => 'File too large (max ' . ($max_bytes/1048576) . 'MB)'];
    }
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Invalid file type: ' . $mime];
    }
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('', true) . '.' . strtolower($ext);
    $dest     = UPLOAD_DIR . $subdir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Could not save file'];
    }
    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

// ── Pagination helper ────────────────────────────────────────────────
function paginate(int $total, int $per_page, int $current_page): array
{
    $total_pages = max(1, (int)ceil($total / $per_page));
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $per_page;
    return compact('total_pages', 'current_page', 'offset', 'per_page');
}

function pagination_links(int $total_pages, int $current, string $base_url): string
{
    if ($total_pages <= 1) return '';
    $html = '<nav><ul class="pagination justify-content-center flex-wrap">';
    for ($i = 1; $i <= $total_pages; $i++) {
        $active = ($i === $current) ? 'active' : '';
        $sep    = strpos($base_url, '?') !== false ? '&' : '?';
        $html  .= "<li class='page-item $active'>
                     <a class='page-link' href='{$base_url}{$sep}page=$i'>$i</a>
                   </li>";
    }
    $html .= '</ul></nav>';
    return $html;
}

// ── CSRF token ────────────────────────────────────────────────────────
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    if (empty($_POST['csrf_token']) || !hash_equals(csrf_token(), $_POST['csrf_token'])) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

// ── Check if student is enrolled ─────────────────────────────────────
function is_enrolled(mysqli $conn, int $user_id, int $course_id): bool
{
    $row = db_fetch_one($conn,
        "SELECT id FROM enrollments WHERE user_id=? AND course_id=? AND payment_status='success'",
        "ii", [$user_id, $course_id]
    );
    return (bool)$row;
}

// ── Get course progress percentage ───────────────────────────────────
function course_progress(mysqli $conn, int $user_id, int $course_id): int
{
    $total = db_fetch_one($conn,
        "SELECT COUNT(*) AS cnt FROM lessons WHERE course_id=?", "i", [$course_id]);
    $done  = db_fetch_one($conn,
        "SELECT COUNT(*) AS cnt FROM lesson_progress WHERE user_id=? AND course_id=? AND completed=1",
        "ii", [$user_id, $course_id]);
    $t = (int)($total['cnt'] ?? 0);
    $d = (int)($done['cnt']  ?? 0);
    return $t > 0 ? (int)round($d / $t * 100) : 0;
}

// ── Apply coupon discount ─────────────────────────────────────────────
function apply_coupon(mysqli $conn, string $code, float $price): array
{
    $coupon = db_fetch_one($conn,
        "SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at > NOW()) AND (max_uses IS NULL OR used_count < max_uses)",
        "s", [$code]
    );
    if (!$coupon) return ['valid' => false, 'discount' => 0, 'final' => $price, 'msg' => 'Invalid or expired coupon'];
    $discount = $coupon['discount_type'] === 'percent'
        ? round($price * $coupon['discount_value'] / 100, 2)
        : min($price, $coupon['discount_value']);
    $final = max(0, $price - $discount);
    return ['valid' => true, 'discount' => $discount, 'final' => $final, 'msg' => 'Coupon applied!', 'coupon' => $coupon];
}
