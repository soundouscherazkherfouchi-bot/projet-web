<?php
// Admin authentication helpers + guard. Owned by member A.
//
// EVERY admin page starts with this single line:
//     require_once __DIR__ . '/../includes/auth.php';
// A visitor who is not logged in is sent to the login page automatically.
// Only login.php defines AUTH_PUBLIC before including this file to skip the guard.

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/db.php';

const SESSION_TIMEOUT    = 1800; // 30 minutes of inactivity
const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 300;  // 5 minutes

startSession();

/* ---------- CSRF protection (use it in every POST form) ---------- */

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Put <?= csrfField() ?> inside every <form method="post">. */
function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

/** Call at the top of POST handling: if (!verifyCsrf()) { ...reject... } */
function verifyCsrf(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* ---------- Session state ---------- */

function isLoggedIn(): bool
{
    if (empty($_SESSION['admin_id'])) {
        return false;
    }
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        logoutAdmin();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

/** Redirects to the login page when nobody is logged in. */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to continue.');
        redirect(BASE_URL . '/admin/login.php');
    }
}

/** Data about the logged-in organizer (safe to display with e()). */
function currentAdmin(): array
{
    return [
        'id'   => $_SESSION['admin_id'] ?? null,
        'name' => $_SESSION['admin_name'] ?? '',
        'role' => $_SESSION['admin_role'] ?? '',
    ];
}

/* ---------- Login / logout ---------- */

function isLoginLocked(): bool
{
    return ($_SESSION['login_locked_until'] ?? 0) > time();
}

/** Returns true and opens the session if email + password are correct. */
function loginAdmin(PDO $pdo, string $email, string $password): bool
{
    $stmt = $pdo->prepare(
        'SELECT id, name, password_hash, role FROM organisateurs WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    // Always run password_verify (even for unknown emails) so response time does not reveal valid emails.
    $hash  = $admin['password_hash'] ?? '$2y$10$Fs4FdY1RlKdGbc3P8LRUZO3RvBGtOw/AA9NmrE/k1AacFI5er1oKS';
    $valid = password_verify($password, $hash);

    if ($admin && $valid) {
        session_regenerate_id(true); // prevents session fixation
        $_SESSION['admin_id']      = (int) $admin['id'];
        $_SESSION['admin_name']    = $admin['name'];
        $_SESSION['admin_role']    = $admin['role'];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
        return true;
    }

    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
        $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
        $_SESSION['login_attempts']     = 0;
    }
    return false;
}

function logoutAdmin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- The guard ---------- */

if (!defined('AUTH_PUBLIC')) {
    requireLogin();
}
