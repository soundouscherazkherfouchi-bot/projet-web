<?php
// Shared admin layout (top part + sidebar). Owned by member A, reused by C and D.
//
// Usage in any admin page (3 steps):
//   1. At the very top of the page, require includes/auth.php, set $pageTitle,
//      then include includes/admin_header.php.
//   2. Write the page content.
//   3. At the very bottom, include includes/admin_footer.php.
// See admin/dashboard.php for a working example.

$pageTitle = $pageTitle ?? 'Admin';
$current   = basename($_SERVER['SCRIPT_NAME']);

// To add a page to the sidebar, add one line here (file => label).
$navItems = [
    'dashboard.php'     => 'Dashboard',
    'conference.php'    => 'Conference info',
    'team.php'          => 'Organizing team',
    'program.php'       => 'Program',
    'speakers.php'      => 'Speakers',
    'registrations.php' => 'Registrations',
    'messages.php'      => 'Messages',
];
$admin = currentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Admin</title>
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css">
</head>
<body class="admin-page">
  <div class="admin-layout">
    <aside class="sidebar">
      <div class="sidebar-brand">Conference admin</div>
      <nav>
        <?php foreach ($navItems as $file => $label): ?>
          <a href="<?= e(BASE_URL) ?>/admin/<?= e($file) ?>"
             class="<?= $current === $file ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(BASE_URL) ?>/public/index.php" target="_blank" rel="noopener">View public site</a>
      </nav>
      <div class="sidebar-user">
        <span><?= e($admin['name']) ?></span>
        <form method="post" action="<?= e(BASE_URL) ?>/admin/logout.php">
          <?= csrfField() ?>
          <button type="submit" class="btn-link">Log out</button>
        </form>
      </div>
    </aside>

    <main class="content">
      <h1><?= e($pageTitle) ?></h1>
      <?php showFlash(); ?>
