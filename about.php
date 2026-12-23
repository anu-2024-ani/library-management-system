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

<!-- Main page content container -->
<div class="page-card">
    <!-- Page title -->
    <h1>About Us</h1>
    <!-- Page subtitle -->
    <p class="muted">About the Libraryhub</p>

    <!-- Grid layout for information sections -->
    <div class="info-grid">
        <!-- Mission section -->
        <div class="info-box">
            <h3>Our Mission</h3>
            <p>To make Smit Library services easier, faster, and more accessible for students, faculty, and staff through a modern digital platform.</p>
        </div>

        <!-- Services offered section -->
        <div class="info-box">
            <h3>What We Offer</h3>
            <ul>
                <li>Search and discover books.</li>
                <li>Issue, return, renew, and reserve resources.</li>
                <li>Track fines, requests, and notifications.</li>
                <li>Access digital resources and library services.</li>
            </ul>
        </div>

        <!-- User eligibility section -->
        <div class="info-box">
            <h3>Who Can Use It</h3>
            <p>Students, librarians, and administrators can use the system based on their role and permissions.</p>
        </div>
    </div>
</div>

<?php
// Include the footer template with chatbot and closing tags
include __DIR__ . '/includes/footer.php';
?>