<?php
// Shared helpers. Owned by member A: ask A before changing a function's behaviour.

require_once __DIR__ . '/../config/config.php';

/** Start the session once, with safer cookie settings. */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/** Clean an input string (trim + strip tags). Use on INPUT. */
function sanitize(?string $value): string
{
    return trim(strip_tags((string) $value));
}

/** Escape for HTML output. Use on OUTPUT: <?= e($row['name']) ?> */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Redirect then stop the script. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Flash messages: setFlash('success', 'Saved!') then showFlash() in the layout. */
function setFlash(string $type, string $message): void
{
    startSession();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function showFlash(): void
{
    startSession();
    foreach ($_SESSION['flash'] ?? [] as $flash) {
        echo '<div class="flash flash-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
    }
    unset($_SESSION['flash']);
}

/** The single conference row (id = 1). */
function getConference(PDO $pdo): array
{
    $row = $pdo->query('SELECT * FROM conference_info ORDER BY id LIMIT 1')->fetch();
    return $row ?: [];
}

/**
 * Remaining places = capacity - confirmed - pending.
 * Used by the registration form (C), the dashboard (A) and the public site (B).
 */
function countRemainingPlaces(PDO $pdo): int
{
    $capacity = (int) ($pdo->query('SELECT capacity FROM conference_info ORDER BY id LIMIT 1')->fetchColumn() ?: 0);
    $taken = (int) $pdo->query(
        "SELECT COUNT(*) FROM inscriptions WHERE statut IN ('confirmed','pending')"
    )->fetchColumn();
    return max(0, $capacity - $taken);
}
