<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../../config/database.php';
// Include authentication and utility functions
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Only admins and librarians may create accounts
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Admins can create every role; librarians only students and faculty
$allowedRoles = current_user()['role'] === 'admin'
    ? ['student', 'faculty', 'librarian', 'admin']
    : ['student', 'faculty'];

$error = '';
$success = '';
$old = ['full_name' => '', 'username' => '', 'email' => '', 'department' => '', 'semester' => '', 'role' => 'student'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$old['full_name'] || !$old['username'] || !$old['email'] || !$password) {
        $error = 'Name, username, email and password are required.';
    } elseif (!in_array($old['role'], $allowedRoles, true)) {
        $error = 'You are not allowed to create that role.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
        $error = 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.';
    } else {
        $dup = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $dup->execute([$old['username'], $old['email']]);
        if ($dup->fetch()) {
            $error = 'That username or email is already in use.';
        } else {
            $role = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
            $role->execute([$old['role']]);
            $roleId = $role->fetchColumn();

            $insert = $pdo->prepare("
                INSERT INTO users (role_id, full_name, username, email, password_hash, department, semester)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $insert->execute([
                $roleId, $old['full_name'], $old['username'], $old['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $old['department'] ?: null, $old['semester'] ?: null
            ]);
            $success = 'Account created for ' . $old['full_name'] . ' (' . $old['role'] . ').';
            $old = ['full_name' => '', 'username' => '', 'email' => '', 'department' => '', 'semester' => '', 'role' => 'student'];
        }
    }
}

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Add User</h1>
            <p class="muted">Create a student, faculty or staff account directly (no approval step needed).</p>
        </div>
        <a class="btn-link" href="<?= BASE_URL ?>/admin/users/index.php">← Back to users</a>
    </div>

    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>

    <form method="POST" class="grid-form" autocomplete="off">
        <?= csrf_field() ?>
        <div><label>Full Name</label><input type="text" name="full_name" value="<?= e($old['full_name']) ?>" required></div>
        <div><label>Username</label><input type="text" name="username" value="<?= e($old['username']) ?>" required></div>
        <div><label>Email</label><input type="email" name="email" value="<?= e($old['email']) ?>" required></div>
        <div>
            <label>Role</label>
            <select name="role">
                <?php foreach ($allowedRoles as $r): ?>
                    <option value="<?= $r ?>" <?= $old['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>Department</label><input type="text" name="department" value="<?= e($old['department']) ?>"></div>
        <div><label>Semester</label><input type="text" name="semester" value="<?= e($old['semester']) ?>"></div>
        <div><label>Password</label><input type="password" name="password" required></div>
        <div><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
        <div class="full-width"><button type="submit">Create Account</button></div>
    </form>
</div>
<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>
