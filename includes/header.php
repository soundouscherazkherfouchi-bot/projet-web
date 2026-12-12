<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

$conference = getConference($pdo);

$currentPage = basename($_SERVER['PHP_SELF']);

function navActive($page, $currentPage) {
    return $page === $currentPage ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($conference['title'] ?? 'TECHCONF 2027') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css?v=20261212">

    <?php foreach (($extraStylesheets ?? []) as $stylesheet): ?>
        <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/<?= e($stylesheet) ?>?v=20261212">
    <?php endforeach; ?>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>

<body>

<header class="site-header">
    <nav class="navbar">

        <!-- 3D TECHCONF LOGO -->
        <a href="index.php" class="brand-logo" aria-label="TECHCONF Home">

            <span class="logo-scene">
                <span class="logo-tile">
                    <span class="logo-letter">T</span>
                </span>
                <span class="logo-back">T</span>
            </span>

            <span class="logo-word">
                TECHCONF<span class="logo-dot">.</span>
            </span>

        </a>

        <button class="menu-toggle" id="menuToggle" aria-label="Open navigation menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <ul class="nav-links" id="navLinks">
            <li><a class="<?= navActive('index.php', $currentPage) ?>" href="index.php">Home</a></li>
            <li><a class="<?= navActive('program.php', $currentPage) ?>" href="program.php">Program</a></li>
            <li><a class="<?= navActive('speakers.php', $currentPage) ?>" href="speakers.php">Speakers</a></li>
            <li><a class="<?= navActive('venue.php', $currentPage) ?>" href="venue.php">Venue</a></li>
            <li><a class="<?= navActive('gallery.php', $currentPage) ?>" href="gallery.php">Gallery</a></li>
            <li><a class="<?= navActive('faq.php', $currentPage) ?>" href="faq.php">FAQ</a></li>
            <li><a class="<?= navActive('contact.php', $currentPage) ?>" href="contact.php">Contact</a></li>
        </ul>

        <a href="register.php" class="nav-register">
            Register <span>↗</span>
        </a>

    </nav>
</header>

