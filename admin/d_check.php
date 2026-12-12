<?php
/**
 * SETUP CHECK for Member D. Open http://localhost/conference/admin/d_check.php
 * Shows what matches (OK) and what must be adapted (FIX) between my code and your team's code.
 * Works only on localhost. DELETE THIS FILE before the final submission.
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Localhost only.'); }
error_reporting(E_ALL); ini_set('display_errors', '1');
if (session_status() === PHP_SESSION_NONE) session_start();

$rows = [];
function chk(string $label, bool $ok, string $detail = ''): void {
    global $rows; $rows[] = [$ok, $label, $detail];
}
function line($x) { return htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8'); }

$root = realpath(__DIR__ . '/..');

/* 1. Folders and files that must exist */
foreach (['config/db.php', 'includes/auth.php', 'includes/functions.php', 'includes/d_helpers.php'] as $f) {
    chk("File $f exists", is_file("$root/$f"), is_file("$root/$f") ? '' : 'Missing: ask the owner, or check the real file name.');
}
foreach (['includes/admin_header.php', 'includes/admin_footer.php'] as $f) {
    chk("A's layout $f exists (optional)", is_file("$root/$f"), 'If missing, my minimal layout is used. If A named it differently, edit d_header()/d_footer().');
}
foreach (['uploads/photos', 'uploads/certificates'] as $d) {
    chk("Folder $d exists and is writable", is_dir("$root/$d") && is_writable("$root/$d"), 'Create it (and on Linux/Mac: chmod 775).');
}

/* 2. PHP configuration */
chk('PHP extension pdo_mysql', extension_loaded('pdo_mysql'), 'XAMPP: php.ini -> remove ; before extension=pdo_mysql, restart Apache.');
chk('PHP extension fileinfo (upload type check)', extension_loaded('fileinfo'), 'XAMPP: php.ini -> remove ; before extension=fileinfo, restart Apache.');
chk('file_uploads enabled', (bool)ini_get('file_uploads'));
chk('upload_max_filesize >= 2M (now ' . ini_get('upload_max_filesize') . ')', (int)ini_get('upload_max_filesize') >= 2);
chk('post_max_size >= 8M (now ' . ini_get('post_max_size') . ')', (int)ini_get('post_max_size') >= 8);

/* 3. Database connection: A must give me a PDO object named $pdo */
$pdo = null;
if (is_file("$root/config/db.php")) {
    try { require "$root/config/db.php"; } catch (Throwable $e) { chk('config/db.php runs without error', false, $e->getMessage()); }
}
if (!isset($pdo) && isset($conn)) { $pdo = $conn; }                // common alternative name
if (!isset($pdo) && isset($db))   { $pdo = $db; }
chk('Variable $pdo exists and is a PDO object', isset($pdo) && $pdo instanceof PDO,
    'A uses another name or mysqli. See the guide, section "Connection variable".');

/* 4. Tables and columns */
$expected = [
    'conference_info'      => ['id', 'title', 'capacity', 'start_date'],
    'organisateurs'        => ['id', 'name', 'email', 'password_hash'],
    'intervenants'         => ['id', 'name', 'photo', 'bio', 'topic'],
    'programme'            => ['id', 'day', 'start_time', 'end_time', 'title', 'intervenant_id', 'room'],
    'inscriptions'         => ['id', 'nom', 'prenom', 'email', 'phone', 'organisation', 'categorie', 'certificat_path', 'statut', 'created_at'],
    'inscription_sessions' => ['inscription_id', 'programme_id'],
    'messages_contact'     => ['id', 'name', 'email', 'subject', 'message', 'created_at', 'is_read'],
];
if (isset($pdo) && $pdo instanceof PDO) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($expected as $t => $cols) {
        if (!in_array($t, $tables, true)) { chk("Table $t exists", false, 'Missing. Real tables: ' . implode(', ', $tables)); continue; }
        $have = array_column($pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        $missing = array_diff($cols, $have);
        chk("Table $t has the columns I use", !$missing,
            $missing ? 'Missing: ' . implode(', ', $missing) . ' | Real columns: ' . implode(', ', $have) : '');
    }

    /* 5. Real values used by C: these must match my constants */
    if (in_array('inscriptions', $tables, true)) {
        $cats = $pdo->query('SELECT DISTINCT categorie FROM inscriptions')->fetchAll(PDO::FETCH_COLUMN);
        $sts  = $pdo->query('SELECT DISTINCT statut FROM inscriptions')->fetchAll(PDO::FETCH_COLUMN);
        require_once "$root/includes/d_helpers.php";
        chk('Values in inscriptions.categorie are known by D_CATEGORIES', !array_diff($cats, D_CATEGORIES),
            'In DB: [' . implode(', ', $cats) . ']  |  D_CATEGORIES: [' . implode(', ', D_CATEGORIES) . ']');
        chk('Values in inscriptions.statut are known by D_ST', !array_diff($sts, D_STATUSES),
            'In DB: [' . implode(', ', $sts) . ']  |  D_ST: [' . implode(', ', D_STATUSES) . ']');
        $cp = $pdo->query("SELECT certificat_path FROM inscriptions WHERE certificat_path IS NOT NULL AND certificat_path <> '' LIMIT 1")->fetchColumn();
        chk('certificat_path looks like a file name (not a long path)', $cp === false || !preg_match('#[/\\\\]#', $cp),
            'Example stored: ' . ($cp === false ? '(none yet)' : $cp) . ' -> my code uses basename() so it still works.');
    }
}

/* 6. C's waiting-list function */
if (is_file("$root/includes/functions.php")) { @include_once "$root/includes/functions.php"; }
chk('promoteWaitingList() exists (C) - otherwise my fallback is used', function_exists('promoteWaitingList'),
    'Not an error. If C named it differently, see the guide (waiting list).');

/* 7. Login session key: what does A store when logged in? */
$keys = array_keys($_SESSION);
echo '<!-- session keys: ' . line(implode(',', $keys)) . ' -->';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><title>D setup check</title>
<style>body{font-family:system-ui,sans-serif;max-width:980px;margin:20px auto;padding:0 12px}
.row{padding:8px 10px;border-bottom:1px solid #ddd}.ok{background:#e6f6ea}.bad{background:#fde8e8}
b.t{display:inline-block;width:48px}small{color:#555;display:block;margin-left:52px}</style></head><body>
<h1>Member D: setup check</h1>
<p>Green = OK. Red = <b>FIX</b> (read the grey text under it). Delete this file at the end.</p>
<?php foreach ($rows as [$ok, $label, $detail]): ?>
  <div class="row <?= $ok ? 'ok' : 'bad' ?>"><b class="t"><?= $ok ? 'OK' : 'FIX' ?></b><?= line($label) ?>
  <?php if (!$ok && $detail): ?><small><?= line($detail) ?></small><?php endif; ?></div>
<?php endforeach; ?>
<p>Session keys currently set (log in first to see A's login key): <code><?= line(implode(', ', $keys) ?: '(none)') ?></code></p>
</body></html>
