<?php
/**
 * Authentication & Session Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Login ────────────────────────────────────────────────────────────
function auth_login(array $user): void
{
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email']= $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

// ── Logout ───────────────────────────────────────────────────────────
function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ── Check if logged in ───────────────────────────────────────────────
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

// ── Get current user ID ──────────────────────────────────────────────
function current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

// ── Get current user role ────────────────────────────────────────────
function current_role(): string
{
    return $_SESSION['user_role'] ?? '';
}

// ── Role checks ──────────────────────────────────────────────────────
function is_admin():      bool { return current_role() === 'admin'; }
function is_instructor(): bool { return current_role() === 'instructor'; }
function is_student():    bool { return current_role() === 'student'; }

// ── Require login; redirect if not ──────────────────────────────────
function require_login(string $redirect = '/lms/login.php'): void
{
    if (!is_logged_in()) {
        header("Location: $redirect");
        exit;
    }
}

// ── Require specific role ────────────────────────────────────────────
function require_role(string $role, string $redirect = '/lms/index.php'): void
{
    require_login();
    if (current_role() !== $role) {
        header("Location: $redirect");
        exit;
    }
}

// ── Flash messages ───────────────────────────────────────────────────
function set_flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function render_flash(): void
{
    $f = get_flash();
    if (!$f) return;
    $cls = match($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    echo "<div class='alert $cls alert-dismissible fade show' role='alert'>
            " . htmlspecialchars($f['msg']) . "
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}
