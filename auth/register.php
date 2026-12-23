<?php
// Include database configuration
require_once __DIR__ . '/../config/database.php';
// Include utility functions
require_once __DIR__ . '/../includes/functions.php';

// Initialize error and success messages
$error = '';
$success = '';

// Handle POST request for registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject cross-site form posts
    csrf_enforce();
    // Get and trim form inputs
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate required fields
    if (!$full_name || !$username || !$email || !$password || !$confirm_password) {
        $error = 'Please fill in all required fields.';
    // Validate email format
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    // Check password match
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    // Validate password strength
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
        $error = 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.';
    } else {
        // Check if username or email already exists in users or registration_requests
        $check = $pdo->prepare("
            SELECT id FROM users WHERE username = ? OR email = ?
            UNION
            SELECT id FROM registration_requests WHERE username = ? OR email = ?
            LIMIT 1
        ");
        $check->execute([$username, $email, $username, $email]);

        // If exists, set error
        if ($check->fetch()) {
            $error = 'Username or email already exists or is pending approval.';
        } else {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert registration request
            $stmt = $pdo->prepare("
                INSERT INTO registration_requests
                (full_name, username, email, password_hash, department, semester)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $full_name, $username, $email, $password_hash, $department, $semester
            ]);

            // Set success message
            $success = 'Registration request submitted. Wait for admin approval.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h1>Create Request</h1>
        <p class="muted">Submit your account request for admin approval.</p>

        <?php if ($error): ?>
            <!-- Display error message -->
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <!-- Display success message -->
            <div class="alert success"><?= e($success) ?></div>
        <?php endif; ?>

        <!-- Registration form -->
        <form method="POST" id="registerForm">
<?= csrf_field() ?>
            <label>Full Name</label>
            <input type="text" name="full_name" required>

            <label>Username</label>
            <input type="text" name="username" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Department</label>
            <input type="text" name="department">

            <label>Semester</label>
            <input type="text" name="semester">

            <label>Password</label>
            <div class="password-wrap">
                <input type="password" name="password" id="password" required>
                <button type="button" class="toggle-password" data-target="password">👁</button>
            </div>

            <label>Confirm Password</label>
            <div class="password-wrap">
                <input type="password" name="confirm_password" id="confirm_password" required>
                <button type="button" class="toggle-password" data-target="confirm_password">👁</button>
            </div>

            <!-- Password strength rules display -->
            <div class="password-rules" id="passwordRules">
                <p id="rule-length" class="invalid">At least 8 characters</p>
                <p id="rule-lower" class="invalid">At least 1 lowercase letter</p>
                <p id="rule-upper" class="invalid">At least 1 uppercase letter</p>
                <p id="rule-number" class="invalid">At least 1 number</p>
                <p id="rule-special" class="invalid">At least 1 special character</p>
            </div>

            <button type="submit">Submit Request</button>
        </form>

        <p class="auth-link">Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Login</a></p>
    </div>

    <script>
        // Get password input element
        const password = document.getElementById('password');

        // Get rule elements for validation display
        const checks = {
            length: document.getElementById('rule-length'),
            lower: document.getElementById('rule-lower'),
            upper: document.getElementById('rule-upper'),
            number: document.getElementById('rule-number'),
            special: document.getElementById('rule-special')
        };

        // Add input event listener to password field for real-time validation
        password.addEventListener('input', function () {
            const value = password.value;

            // Check and update each rule
            toggleRule(checks.length, value.length >= 8);
            toggleRule(checks.lower, /[a-z]/.test(value));
            toggleRule(checks.upper, /[A-Z]/.test(value));
            toggleRule(checks.number, /\d/.test(value));
            toggleRule(checks.special, /[^A-Za-z\d]/.test(value));
        });

        // Function to toggle valid/invalid classes on rule elements
        function toggleRule(element, valid) {
            element.classList.toggle('valid', valid);
            element.classList.toggle('invalid', !valid);
        }

        // Add click event listeners to password toggle buttons
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function () {
                const target = document.getElementById(this.dataset.target);
                target.type = target.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
</body>
</html>