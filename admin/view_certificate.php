<?php
// Serves a student certificate ONLY to a logged-in organizer (the uploads folder itself is blocked by .htaccess).
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/d_helpers.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT certificat_path FROM inscriptions WHERE id = ?');
$st->execute([$id]);
$path = $st->fetchColumn();

$dir  = realpath(__DIR__ . '/../uploads/certificates');
$file = ($path && $dir) ? realpath($dir . DIRECTORY_SEPARATOR . basename($path)) : false;
if (!$file || strpos($file, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {   // blocks ../ tricks
    http_response_code(404);
    exit('Certificate not found.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="certificate-' . $id . '.' . pathinfo($file, PATHINFO_EXTENSION) . '"');
readfile($file);
