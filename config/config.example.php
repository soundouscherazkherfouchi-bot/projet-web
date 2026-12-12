<?php
// Copy this file to config/config.php and adapt the values to your machine.
// config/config.php is listed in .gitignore: never commit real credentials.

define('DB_HOST', 'localhost');
define('DB_NAME', 'conference_db');
define('DB_USER', 'root');   // XAMPP/WAMP default
define('DB_PASS', '');       // XAMPP/WAMP default is empty

// Base URL of the project (no trailing slash), used for links and redirects
define('BASE_URL', '/conference');

// Upload limits shared by everyone
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024); // 2 MB
