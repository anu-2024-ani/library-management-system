<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../config/database.php';
// Include authentication functions
require_once __DIR__ . '/../includes/auth.php';
// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}
?>
<?php
// Include the header template
include __DIR__ . '/../includes/header.php';
?>
<div class="page-card">
    <h1>Admin Dashboard</h1>
    <!-- Welcome message displaying the current user's full name -->
    <p class="muted">Welcome, <?= e(current_user()['full_name']) ?>.</p>
    <!-- Quick links to various admin management sections -->
    <div class="quick-links">
        <a class="card-link" href="<?= BASE_URL ?>/admin/books/index.php">Manage Books</a>
        <a class="card-link" href="<?= BASE_URL ?>/admin/users/index.php">Manage Users</a>
        <a class="card-link" href="<?= BASE_URL ?>/admin/issues/index.php">Manage Issues</a>
        <a class="card-link" href="<?= BASE_URL ?>/admin/users/requests.php">Registration Requests</a>
        <a class="card-link" href="<?= BASE_URL ?>/admin/issues/index.php">Issue & Return</a>
        <a class="card-link" href="<?= BASE_URL ?>/admin/borrow-requests/index.php">Borrow Requests</a>
        <?= post_action(BASE_URL . '/admin/notifications/generate.php', [], 'Generate Due Alerts', 'card-link') ?>
<a class="card-link" href="<?= BASE_URL ?>/admin/issues/reservations.php">Reservations</a>
<a href="<?= BASE_URL ?>/admin/digital-resources/index.php">Digital Resources</a>
<a href="<?= BASE_URL ?>/ai-assistant.php">Library Assistant</a>
    </div>
</div>
<?php
// Include the footer template
include __DIR__ . '/../includes/footer.php';
?>