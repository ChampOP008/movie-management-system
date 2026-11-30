<?php
// Session configuration - must be set before session_start()
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', $isHttps ? 1 : 0);

// Support DATABASE_URL (Render / Railway / Neon) or discrete env vars
$databaseUrl = getenv('DATABASE_URL');
if ($databaseUrl) {
    $parts = parse_url($databaseUrl);
    define('DB_HOST', $parts['host'] ?? 'localhost');
    define('DB_PORT', (string)($parts['port'] ?? '5432'));
    define('DB_NAME', ltrim($parts['path'] ?? '/movies', '/'));
    define('DB_USER', $parts['user'] ?? 'postgres');
    define('DB_PASS', $parts['pass'] ?? '');
} else {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_PORT', getenv('DB_PORT') ?: '5432');
    define('DB_NAME', getenv('DB_NAME') ?: 'movies');
    define('DB_USER', getenv('DB_USER') ?: 'postgres');
    define('DB_PASS', getenv('DB_PASS') ?: '');
}

// Application settings
define('SITE_NAME', 'Movie Booking System');
define('SITE_URL', getenv('SITE_URL') ?: 'http://localhost/movies');

// Error reporting (disable display_errors in production)
$isDev = (getenv('APP_ENV') ?: 'development') === 'development';
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? 1 : 0);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
