<?php
// Logout: accepts POST only (with CSRF token), so a link on another site cannot log you out.
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    logoutAdmin();
    setFlash('success', 'You have been logged out.');
    redirect(BASE_URL . '/admin/login.php');
}

redirect(BASE_URL . '/admin/dashboard.php');
