<?php
// Include configuration and utility functions
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

// Function to check if user is admin or librarian
function is_admin() {
    return isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin','librarian']);
}

// Function to check if user is student
function is_student() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'student';
}

// Function to check if user is faculty
function is_faculty() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'faculty';
}

// Redirect to login if not logged in
if (!is_logged_in()) {
    redirect('auth/login.php');
}

// Every POST to an authenticated page must carry a valid CSRF token
csrf_enforce();
