<?php
/**
 * Member D helpers, included by every page of Member D.
 * Everything is prefixed d_ so it never clashes with A's functions.php.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

// If A named the PDO object differently ($conn, $db...), make it available as $pdo.
if (!isset($GLOBALS['pdo'])) {
    foreach (['conn', 'db', 'dbh', 'connection', 'pdo_conn', 'bdd'] as $n) {
        if (isset($GLOBALS[$n]) && $GLOBALS[$n] instanceof PDO) { $GLOBALS['pdo'] = $GLOBALS[$n]; break; }
    }
}

// MY names (left) -> the REAL values stored in inscriptions.statut (right).
// If C uses other words (e.g. French), change ONLY the right side here.
const D_ST = ['pending' => 'pending', 'confirmed' => 'confirmed', 'rejected' => 'rejected', 'waiting' => 'waiting'];
define('D_STATUSES', array_values(D_ST));
function d_badge_class(string $realValue): string {      // CSS class for the colored badge
    $k = array_search($realValue, D_ST, true);
    return $k === false ? 'pending' : $k;
}
// IMPORTANT: must match exactly the values C stores in inscriptions.categorie
const D_CATEGORIES = ['Student', 'Professional', 'Academic'];

if (!function_exists('h')) {
    function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

function d_redirect(string $url): void { header('Location: ' . $url); exit; }

/** d_flash('text','error') stores a message; d_flash() returns the HTML and clears it. */
function d_flash(?string $msg = null, string $type = 'success'): string {
    if ($msg !== null) { $_SESSION['d_flash'] = [$msg, $type]; return ''; }
    if (empty($_SESSION['d_flash'])) return '';
    [$m, $t] = $_SESSION['d_flash'];
    unset($_SESSION['d_flash']);
    return '<div class="alert ' . h($t) . '">' . h($m) . '</div>';
}

/* ---------- CSRF protection for every POST form ---------- */
function d_csrf_token(): string {
    if (empty($_SESSION['d_csrf'])) $_SESSION['d_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['d_csrf'];
}
function d_csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(d_csrf_token()) . '">';
}
function d_csrf_check(): void {
    $ok = isset($_POST['csrf']) && hash_equals($_SESSION['d_csrf'] ?? '', (string)$_POST['csrf']);
    if (!$ok) { http_response_code(403); exit('Invalid request (CSRF token).'); }
}

/* ---------- Safe image upload (speaker photos) ---------- */
function d_upload_image(array $file, string $destDir, int $maxBytes = 2097152): string {
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (code ' . $file['error'] . ').');
    if ($file['size'] > $maxBytes)        throw new RuntimeException('Image too large (max 2 MB).');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);   // real type, not the file name
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];            // random name, never the user's
    if (!move_uploaded_file($file['tmp_name'], $destDir . $name)) throw new RuntimeException('Could not save the image.');
    return $name;
}

/* ---------- Registrations: filter (shared by the list and the CSV export) ---------- */
function d_reg_filter(array $src): array {
    $where = []; $params = [];
    $q = trim((string)($src['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(i.nom LIKE :q1 OR i.prenom LIKE :q2 OR i.email LIKE :q3 OR i.organisation LIKE :q4)';
        foreach (['q1', 'q2', 'q3', 'q4'] as $k) $params[':' . $k] = '%' . $q . '%';
    }
    if (in_array($src['statut'] ?? '', D_STATUSES, true)) { $where[] = 'i.statut = :statut'; $params[':statut'] = $src['statut']; }
    if (in_array($src['categorie'] ?? '', D_CATEGORIES, true)) { $where[] = 'i.categorie = :cat'; $params[':cat'] = $src['categorie']; }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

/* ---------- Capacity helpers ---------- */
function d_places_left(PDO $pdo): int {
    $cap  = (int)$pdo->query('SELECT capacity FROM conference_info ORDER BY id LIMIT 1')->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM inscriptions WHERE statut IN (?, ?)');
    $st->execute([D_ST['pending'], D_ST['confirmed']]);
    return $cap - (int)$st->fetchColumn();
}

/** Uses C's promoteWaitingList($pdo) if it exists, otherwise a simple fallback. */
function d_promote_waiting(PDO $pdo): void {
    if (function_exists('promoteWaitingList')) { promoteWaitingList($pdo); return; }
    while (d_places_left($pdo) > 0) {
        $st = $pdo->prepare('SELECT id FROM inscriptions WHERE statut = ? ORDER BY created_at, id LIMIT 1');
        $st->execute([D_ST['waiting']]);
        $id = $st->fetchColumn();
        if (!$id) break;
        $pdo->prepare('UPDATE inscriptions SET statut = ? WHERE id = ?')->execute([D_ST['pending'], $id]);
    }
}

/* ---------- Layout: uses A's admin layout if it exists, otherwise a minimal one ---------- */
const D_SHOW_TITLE = true;   // set to false if A's layout already prints the page title

function d_header(string $title): void {
    $css = '<link rel="stylesheet" href="../assets/css/d_admin.css">';
    $layout = __DIR__ . '/admin_header.php';          // <- rename if A used another file name
    if (file_exists($layout)) {
        $pageTitle = $title;                          // A's header may use $pageTitle (or $title)
        require $layout;
        echo $css . '<div class="dpage">';
        if (D_SHOW_TITLE) echo '<h1>' . h($title) . '</h1>';
        echo d_flash();
        return;
    }
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?></title><?= $css ?>
<style>body{font-family:system-ui,sans-serif;margin:0;background:#f4f6f9}
nav{background:#1f3a5f;padding:10px 20px}nav a{color:#fff;margin-right:16px;text-decoration:none}</style></head><body>
<nav><a href="dashboard.php">Dashboard</a><a href="program.php">Program</a><a href="speakers.php">Speakers</a>
<a href="registrations.php">Registrations</a><a href="messages.php">Messages</a><a href="logout.php">Logout</a></nav><main class="dpage">
<h1><?= h($title) ?></h1><?= d_flash() ?>
<?php
}
function d_footer(): void {
    $layout = __DIR__ . '/admin_footer.php';
    if (file_exists(__DIR__ . '/admin_header.php')) echo '</div>';     // closes .dpage opened in d_header()
    if (file_exists($layout)) { require $layout; return; }
    echo '</main></body></html>';
}
