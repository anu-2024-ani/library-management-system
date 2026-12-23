<?php
// Optional machine-specific overrides (gitignored). Copy config/local.example.php to config/local.php.
if (file_exists(__DIR__ . '/local.php')) {
    require_once __DIR__ . '/local.php';
}

// Helper: read a setting from a constant (local.php), then an environment variable, then a default
if (!function_exists('cfg')) {
    function cfg($key, $default = '') {
        if (defined($key)) return constant($key);
        $env = getenv($key);
        return ($env !== false && $env !== '') ? $env : $default;
    }
}

// Define the application name
if (!defined('APP_NAME')) define('APP_NAME', 'Library V2');
// Define the base URL for the application (no trailing slash)
if (!defined('BASE_URL')) define('BASE_URL', rtrim(cfg('LMS_BASE_URL', 'http://localhost/library-management-system'), '/'));
// Define the path for file uploads
if (!defined('UPLOAD_PATH')) define('UPLOAD_PATH', __DIR__ . '/../uploads/');
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,          // session cookie, cleared when the browser closes
        'path'     => '/',
        'secure'   => $isHttps,   // only sent over HTTPS when the site is served over HTTPS
        'httponly' => true,       // not readable from JavaScript
        'samesite' => 'Lax',      // not sent on cross-site POST requests
    ]);
    session_start();
}
