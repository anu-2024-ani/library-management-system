<?php
// Include database configuration for potential database interactions
require_once __DIR__ . '/config/database.php';
// Include authentication functions for user checks
require_once __DIR__ . '/includes/auth.php';
// Include utility functions for helpers like e() and current_user()
require_once __DIR__ . '/includes/functions.php';
// Include the header template with navigation and user info
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page title -->
    <h1>Library Policies</h1>
    <!-- Page subtitle -->
    <p class="muted">Rules, timings, fines, code of conduct, and digital resource usage.</p>

    <!-- Grid layout for policy sections -->
    <div class="info-grid">
        <!-- Borrowing rules section -->
        <div class="info-box">
            <h3>Borrowing Rules</h3>
            <p>Students may borrow books up to the configured system limit. Renewals may be blocked when reservations exist.</p>
        </div>
        <!-- Fine policy section -->
        <div class="info-box">
            <h3>Fine Policy</h3>
            <p>Late returns attract a daily fine according to library settings.</p>
        </div>
        <!-- Opening hours section -->
        <div class="info-box">
            <h3>Opening Hours</h3>
            <p>Mon–Sat, 9:00 AM – 12:00PM. Special digital resources may be available beyond desk hours.</p>
        </div>
        <!-- Digital resource usage section -->
        <div class="info-box">
            <h3>Digital Resource Usage</h3>
            <p>Digital library materials are for academic use only and should not be redistributed without permission.</p>
        </div>
    </div>
</div>

<?php
// Include the footer template with chatbot and closing tags
include __DIR__ . '/includes/footer.php';
?>