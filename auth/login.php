<?php
// Include database configuration
require_once __DIR__ . '/../config/database.php';
// Include utility functions
require_once __DIR__ . '/../includes/functions.php';

// Check if user is already logged in and redirect to appropriate dashboard
if (is_logged_in()) {
    if (current_user()['role'] === 'student') {
        redirect('student/dashboard.php');
    }
    redirect('admin/dashboard.php');
}

// Initialize error message
$error = '';

// Handle POST request for login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject cross-site form posts
    csrf_enforce();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    // Get and trim login input (username or email)
    $login = trim($_POST['login'] ?? '');
    // Get password input
    $password = $_POST['password'] ?? '';

    // Validate that both fields are filled
    if ($login === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif (login_is_locked($pdo, $login, $ip)) {
        // Too many recent failures: block further attempts for a while
        $error = 'Too many failed login attempts. Please wait 15 minutes and try again.';
    } else {
        // Prepare query to fetch user by username or email
        $stmt = $pdo->prepare("
            SELECT users.id, users.full_name, users.username, users.email, users.password_hash, users.is_active, roles.name AS role
            FROM users
            JOIN roles ON roles.id = users.role_id
            WHERE users.username = ? OR users.email = ?
            LIMIT 1
        ");
        // Execute query with login input for both username and email
        $stmt->execute([$login, $login]);
        // Fetch user data
        $user = $stmt->fetch();

        // Verify password and user exists
        if ($user && password_verify($password, $user['password_hash']) && !(int)$user['is_active']) {
            // Correct password but the account was deactivated by an administrator
            $error = 'This account has been deactivated. Please contact the library.';
        } elseif ($user && password_verify($password, $user['password_hash'])) {
            login_clear_failures($pdo, $login, $ip);
            // Regenerate session ID for security
            session_regenerate_id(true);

            // Store user data in session
            $_SESSION['user'] = [
                'id' => $user['id'],
                'full_name' => $user['full_name'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role']
            ];

            // Redirect based on role
            if ($user['role'] === 'student') {
                redirect('student/dashboard.php');
            } else {
                redirect('admin/dashboard.php');
            }
        } else {
            // Record the failure (for throttling) and show a generic error
            login_record_failure($pdo, $login, $ip);
            $error = 'Invalid username/email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h1>Welcome back</h1>
        <p class="muted">Login to continue to <?= APP_NAME ?></p>

        <?php if ($error): ?>
            <!-- Display error message if any -->
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Login form -->
        <form method="POST">
<?= csrf_field() ?>
            <label for="login">Username or Email</label>
            <input type="text" id="login" name="login" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Login</button>
        </form>
        <p class="auth-link">Don’t have an account? <a href="<?= BASE_URL ?>/auth/register.php">Request Registration</a></p>
    </div>
</body>
</html>