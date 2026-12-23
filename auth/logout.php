<?php
// Include configuration (starts the session) and helpers
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Logging out is a state change: accept only a POST that carries a valid CSRF token
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    redirect('index.php');
}

// Clear all session data and the session cookie
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Redirect to login page
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
