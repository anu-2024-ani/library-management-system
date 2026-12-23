<?php
// Function to set a flash message in session
function set_flash($key, $message) {
    $_SESSION['flash'][$key] = $message;
}

// Function to get and remove a flash message from session
function get_flash($key) {
    if (isset($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}