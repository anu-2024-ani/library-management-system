<?php
// Include database configuration
require_once __DIR__ . '/config/database.php';
// Include authentication functions
require_once __DIR__ . '/includes/auth.php';
// Include utility functions
require_once __DIR__ . '/includes/functions.php';

// Get current user data
$user = current_user();
// Initialize success and error messages
$message = '';
$error = '';

// Handle POST request for password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form inputs
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Fetch current password hash from database
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $dbUser = $stmt->fetch();

    // Validate current password
    if (!$dbUser || !password_verify($current_password, $dbUser['password_hash'])) {
        $error = 'Current password is incorrect.';
    // Validate new password length
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters.';
    // Validate password confirmation
    } elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirm password do not match.';
    } else {
        // Hash new password and update in database
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $update->execute([$hash, $user['id']]);
        $message = 'Password changed successfully.';
    }
}

// Include header template
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page title -->
    <h1>Change Password</h1>

    <!-- Display success message if set -->
    <?php if ($message): ?><div class="alert success"><?= e($message) ?></div><?php endif; ?>
    <!-- Display error message if set -->
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <!-- Password change form -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <!-- Current password input -->
        <div class="full-width">
            <label>Current Password</label>
            <input type="password" name="current_password" required>
        </div>
        <!-- New password input -->
        <div class="full-width">
            <label>New Password</label>
            <input type="password" name="new_password" required>
        </div>
        <!-- Confirm new password input -->
        <div class="full-width">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required>
        </div>
        <!-- Submit button -->
        <div class="full-width">
            <button type="submit">Update Password</button>
        </div>
    </form>
</div>

<?php
// Include footer template
include __DIR__ . '/includes/footer.php';
?>