<?php
// Admin login page (public: it is the only admin page without the guard).
define('AUTH_PUBLIC', true);
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? ''); // never sanitize/trim a password

    if (!verifyCsrf()) {
        $error = 'Your session expired. Please try again.';
    } elseif (isLoginLocked()) {
        $error = 'Too many failed attempts. Please wait a few minutes and try again.';
    } elseif ($email === '' || $password === '' || !isValidEmail($email)) {
        $error = 'Please enter a valid email and your password.';
    } elseif (loginAdmin($pdo, $email, $password)) {
        redirect(BASE_URL . '/admin/dashboard.php');
    } else {
        // Same message whether the email or the password is wrong
        $error = isLoginLocked()
            ? 'Too many failed attempts. Please wait a few minutes and try again.'
            : 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Organizer login</title>
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css">
</head>
<body class="login-page">
  <main class="login-box">
    <h1>Organizer login</h1>

    <?php showFlash(); ?>
    <?php if ($error !== ''): ?>
      <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="" novalidate>
      <?= csrfField() ?>

      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username">

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">

      <button type="submit" class="btn">Log in</button>
    </form>
  </main>
</body>
</html>
