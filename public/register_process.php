<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Helper: go back to the form with a message
function back(string $type, string $msg, array $old = []): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    $_SESSION['old'] = $old;
    header('Location: register.php');
    exit;
}

// 1. Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

// 2. Read + clean text fields
$clean = fn($v) => trim(strip_tags((string)($v ?? '')));
$nom          = $clean($_POST['nom'] ?? '');
$prenom       = $clean($_POST['prenom'] ?? '');
$email        = strtolower($clean($_POST['email'] ?? ''));
$phone        = $clean($_POST['phone'] ?? '');
$organisation = $clean($_POST['organisation'] ?? '');
$categorie    = $_POST['categorie'] ?? '';
$terms        = isset($_POST['terms']) && $_POST['terms'] === '1';
$sessions     = $_POST['sessions'] ?? [];

$old = compact('nom', 'prenom', 'email', 'phone', 'organisation', 'categorie');

// 3. Validate
$errors = [];
if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100)                 $errors[] = 'Invalid last name.';
if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100)           $errors[] = 'Invalid first name.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL))                   $errors[] = 'Invalid email address.';
if (!preg_match('/^[0-9+\s().-]{8,15}$/', $phone))                $errors[] = 'Invalid phone number.';
if (mb_strlen($organisation) < 2 || mb_strlen($organisation) > 150) $errors[] = 'Invalid organization.';
if (!in_array($categorie, ['Student', 'Professional', 'Academic'], true)) $errors[] = 'Invalid category.';
if (!$terms)                                                      $errors[] = 'You must accept the terms.';

// Sessions: must be an array of ids that exist in DB
$sessionIds = [];
if (!is_array($sessions) || count($sessions) === 0) {
    $errors[] = 'Select at least one session.';
} else {
    $sessionIds = array_values(array_unique(array_map('intval', $sessions)));
    $in = implode(',', array_fill(0, count($sessionIds), '?'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM programme WHERE id IN ($in)");
    $stmt->execute($sessionIds);
    if ((int)$stmt->fetchColumn() !== count($sessionIds)) $errors[] = 'Invalid session selected.';
}

// 4. Certificate (Student only)
$certPath = null;
$tmpFile = null;
if ($categorie === 'Student') {
    $f = $_FILES['certificat'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Student certificate is required.';
    } elseif ($f['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Certificate is too large (max 2 MB).';
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($allowed[$mime])) {
            $errors[] = 'Certificate must be a PDF, JPG or PNG file.';
        } else {
            $tmpFile = $f['tmp_name'];
            $newName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $certPath = 'uploads/certificates/' . $newName;
        }
    }
}

if ($errors) back('error', implode(' ', $errors), $old);

// 5. Save (transaction)
$savedFile = null;
try {
    $pdo->beginTransaction();

    // Duplicate email
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM inscriptions WHERE email = ?");
    $stmt->execute([$email]);
    if ((int)$stmt->fetchColumn() > 0) {
        $pdo->rollBack();
        back('error', 'This email is already registered.', $old);
    }

    // Capacity check (lock rows so two people can't take the last place)
    $capacity = (int)$pdo->query("SELECT capacity FROM conference_info LIMIT 1")->fetchColumn();
    $taken = count($pdo->query("SELECT id FROM inscriptions
                            WHERE statut IN ('pending','confirmed') FOR UPDATE")->fetchAll());
    $statut = ($taken >= $capacity) ? 'waiting' : 'pending';

    // Move the file
    if ($certPath) {
        $dest = __DIR__ . '/../' . $certPath;
        if (!move_uploaded_file($tmpFile, $dest)) throw new RuntimeException('Upload failed');
        $savedFile = $dest;
    }

    // Insert registration
    $stmt = $pdo->prepare("INSERT INTO inscriptions
        (nom, prenom, email, phone, organisation, categorie, certificat_path, terms_accepted, statut, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, NOW())");
    $stmt->execute([$nom, $prenom, $email, $phone, $organisation, $categorie, $certPath, $statut]);
    $inscriptionId = (int)$pdo->lastInsertId();

    // Insert sessions
    $stmt = $pdo->prepare("INSERT INTO inscription_sessions (inscription_id, programme_id) VALUES (?, ?)");
    foreach ($sessionIds as $pid) $stmt->execute([$inscriptionId, $pid]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($savedFile && file_exists($savedFile)) unlink($savedFile);
    error_log('Registration failed: ' . $e->getMessage());
    back('error', 'Something went wrong. Please try again.', $old);
}

// 6. Success
$msg = ($statut === 'waiting')
    ? 'The conference is full. You have been added to the waiting list.'
    : 'Registration received! We will contact you by email.';
back('success', $msg);