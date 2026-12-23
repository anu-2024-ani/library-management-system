<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) session_start();

// Include database configuration
require_once __DIR__ . '/../config/database.php';
// Include utility functions
require_once __DIR__ . '/../includes/functions.php';

// Get current user data
$user = current_user();
$role = $user['role'] ?? null;
$displayName = $user['full_name'] ?? $user['username'] ?? 'User';

// Initialize notification count and preferences
$notifCount = 0;
$prefs = null;

// If user is logged in, get notification count and preferences
if ($user) {
    $stmtN = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmtN->execute([$user['id']]);
    $notifCount = (int)$stmtN->fetchColumn();

    $prefs = get_user_preferences($pdo, $user['id']);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($prefs['theme_preference'] ?? 'light') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= defined('APP_NAME') ? APP_NAME : 'Library Management System' ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="<?= !empty($prefs['compact_mode']) ? 'compact-mode' : '' ?> <?= !empty($prefs['large_text']) ? 'large-text' : '' ?>">
<header class="site-header">
    <div class="nav-wrap">
        <div class="nav-left">
            <!-- Brand link, redirects based on user role -->
            <a href="<?= BASE_URL ?>/<?= $user ? ($role === 'student' ? 'student/dashboard.php' : 'admin/dashboard.php') : 'index.php' ?>" class="brand">LibraryHub</a>

            <nav class="main-nav">
                <?php if (!$user): ?>
                    <!-- Public navigation links -->
                    <a href="<?= BASE_URL ?>/index.php">Home</a>
                    <a href="<?= BASE_URL ?>/about.php">About</a>
                    <a href="<?= BASE_URL ?>/policies.php">Policies</a>
                    <a href="<?= BASE_URL ?>/contact.php">Contact</a>
                    <a href="<?= BASE_URL ?>/feedback.php">Feedback</a>
                    <a href="<?= BASE_URL ?>/auth/login.php">Login</a>
                <?php elseif ($role === 'student'): ?>
                    <!-- Student navigation links -->
                    <a href="<?= BASE_URL ?>/student/dashboard.php">Dashboard</a>
                    <a href="<?= BASE_URL ?>/student/catalog.php">Catalog</a>
                    <a href="<?= BASE_URL ?>/student/my-books.php">My Books</a>
                    <a href="<?= BASE_URL ?>/student/history.php">History</a>
                    <a href="<?= BASE_URL ?>/student/favourites.php">Favourites</a>
                    <a href="<?= BASE_URL ?>/student/materials.php">Materials</a>
                    <a href="<?= BASE_URL ?>/student/request-book.php">Request Book</a>
                    <a href="<?= BASE_URL ?>/student/notifications.php">Notifications<?= $notifCount ? ' (' . $notifCount . ')' : '' ?></a>
                    <a href="<?= BASE_URL ?>/about.php">About</a>
                    <a href="<?= BASE_URL ?>/policies.php">Policies</a>
                    <a href="<?= BASE_URL ?>/contact.php">Contact</a>
                    <a href="<?= BASE_URL ?>/feedback.php">Feedback</a>
                <?php else: ?>
                    <!-- Admin navigation links -->
                    <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
                    <a href="<?= BASE_URL ?>/admin/books/index.php">Books</a>
                    <a href="<?= BASE_URL ?>/admin/users/index.php">Users</a>
                    <a href="<?= BASE_URL ?>/admin/issues/index.php">Issue/Return</a>
                    <a href="<?= BASE_URL ?>/admin/reservations/index.php">Reservations</a>
                    <a href="<?= BASE_URL ?>/admin/book-requests/index.php">Book Requests</a>
                    <a href="<?= BASE_URL ?>/admin/digital-resources/index.php">Digital Resources</a>
                    <a href="<?= BASE_URL ?>/admin/announcements/index.php">Announcements</a>
                    <a href="<?= BASE_URL ?>/admin/feedback/index.php">Feedback Inbox</a>
                    <a href="<?= BASE_URL ?>/admin/contact-messages/index.php">Contact Inbox</a>
                    <a href="<?= BASE_URL ?>/admin/reports.php">Reports</a>
                    <a href="<?= BASE_URL ?>/admin/settings.php">Settings</a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="nav-right">
            <!-- Theme toggle button -->
            <button type="button" class="theme-toggle" id="themeToggle" aria-label="Toggle theme">
                <span class="theme-icon">🌓</span>
            </button>

            <?php if ($user): ?>
                <!-- Profile menu for logged-in users -->
                <div class="profile-menu">
                    <button type="button" class="profile-toggle" id="profileToggle" aria-expanded="false">
                        <span class="profile-avatar"><?= strtoupper(substr($displayName, 0, 1)) ?></span>
                        <span class="profile-name"><?= e($displayName) ?></span>
                        <span>▾</span>
                    </button>

                    <div class="profile-dropdown" id="profileDropdown">
                        <div class="profile-dropdown-head">
                            <strong><?= e($displayName) ?></strong>
                            <small><?= e(ucfirst($role)) ?></small>
                        </div>
                        <a href="<?= BASE_URL ?>/profile.php">My Profile</a>
                        <a href="<?= BASE_URL ?>/change-password.php">Change Password</a>
                        <a href="<?= BASE_URL ?>/personalize.php">Personalize</a>
                        <?php if ($role === 'student'): ?>
                            <a href="<?= BASE_URL ?>/student/notifications.php">My Notifications</a>
                            <a href="<?= BASE_URL ?>/student/request-book.php">Request a Book</a>
                        <?php endif; ?>
                        <?= post_action(BASE_URL . '/auth/logout.php', [], 'Logout', 'danger-link') ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="main-content">
<script>
(function () {
    // Get DOM elements
    const root = document.documentElement;
    const toggle = document.getElementById('themeToggle');
    const profileToggle = document.getElementById('profileToggle');
    const profileDropdown = document.getElementById('profileDropdown');

    // Theme toggle event listener
    if (toggle) {
        toggle.addEventListener('click', function () {
            const current = root.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
        });
    }

    // Profile dropdown toggle
    if (profileToggle && profileDropdown) {
        profileToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = profileDropdown.classList.toggle('show');
            profileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        // Close dropdown on outside click
        document.addEventListener('click', function () {
            profileDropdown.classList.remove('show');
            profileToggle.setAttribute('aria-expanded', 'false');
        });

        // Prevent closing when clicking inside dropdown
        profileDropdown.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }
})();
</script>