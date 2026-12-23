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
$success = '';
$error = '';

// Fetch user profile data from database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

// Handle POST request for profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and trim form inputs
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');

    // Validate required fields
    if ($full_name === '' || $email === '' || $username === '') {
        $error = 'All fields are required.';
    // Validate email format
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check for duplicate email or username
        $check = $pdo->prepare("
            SELECT id FROM users
            WHERE (email = ? OR username = ?) AND id != ?
            LIMIT 1
        ");
        $check->execute([$email, $username, $user['id']]);

        if ($check->fetch()) {
            $error = 'Email or username already exists.';
        } else {
            // Update profile in database
            $update = $pdo->prepare("
                UPDATE users
                SET full_name = ?, email = ?, username = ?
                WHERE id = ?
            ");
            $update->execute([$full_name, $email, $username, $user['id']]);

            // Update session data
            $_SESSION['user']['full_name'] = $full_name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['username'] = $username;

            // Set success message and re-fetch profile
            $success = 'Profile updated successfully.';
            $stmt->execute([$user['id']]);
            $profile = $stmt->fetch();
        }
    }
}

// Include header template
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page title and description -->
    <h1>My Profile</h1>
    <p class="muted">Manage your personal information.</p>

    <!-- Display success message if set -->
    <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
    <!-- Display error message if set -->
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <!-- Profile update form -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <!-- Full name input -->
        <div class="full-width">
            <label for="full_name">Full Name</label>
            <input id="full_name" type="text" name="full_name" value="<?= e($profile['full_name'] ?? '') ?>" required>
        </div>

        <!-- Username input -->
        <div class="full-width">
            <label for="username">Username</label>
            <input id="username" type="text" name="username" value="<?= e($profile['username'] ?? '') ?>" required>
        </div>

        <!-- Email input -->
        <div class="full-width">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= e($profile['email'] ?? '') ?>" required>
        </div>

        <!-- Display user role (read-only) -->
        <div class="full-width">
            <p><strong>Role:</strong> <?= e(ucfirst($profile['role'] ?? $user['role'] ?? 'user')) ?></p>
        </div>

        <!-- Submit button -->
        <div class="full-width">
            <button type="submit">Update Profile</button>
        </div>
    </form>
</div>

<?php
// Include footer template
include __DIR__ . '/includes/footer.php';
?>