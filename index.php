<?php
// Include main configuration file
require_once __DIR__ . '/config/config.php';
// Include utility functions
require_once __DIR__ . '/includes/functions.php';

// Check if user is not logged in
if (!is_logged_in()) {
    // Redirect to login page
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

// Check if user is a student
if ($_SESSION['user']['role'] === 'student') {
    // Redirect to student dashboard
    header('Location: ' . BASE_URL . '/student/dashboard.php');
    exit;
}

// Default redirect for admins or other roles to admin dashboard
header('Location: ' . BASE_URL . '/admin/dashboard.php');
exit;