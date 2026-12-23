<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../../config/database.php';
// Include authentication and utility functions
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash.php';

// Only admins and librarians may manage users
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}
$me = current_user();

// Activate / deactivate an account (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target = (int)($_POST['user_id'] ?? 0);
    $active = (int)($_POST['active'] ?? 0) === 1 ? 1 : 0;

    $t = $pdo->prepare("SELECT users.id, roles.name AS role FROM users JOIN roles ON roles.id = users.role_id WHERE users.id = ?");
    $t->execute([$target]);
    $targetUser = $t->fetch();

    if (!$targetUser) {
        set_flash('error', 'User not found.');
    } elseif ($targetUser['id'] == $me['id']) {
        set_flash('error', 'You cannot deactivate your own account.');
    } elseif ($me['role'] !== 'admin' && in_array($targetUser['role'], ['admin', 'librarian'], true)) {
        set_flash('error', 'Only an administrator can change staff accounts.');
    } else {
        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$active, $target]);
        set_flash('success', $active ? 'Account activated.' : 'Account deactivated. The user can no longer log in.');
    }
    redirect('admin/users/index.php');
}

// Fetch all users with their role and number of active loans
$users = $pdo->query("
    SELECT users.*, roles.name AS role,
           (SELECT COUNT(*) FROM issues WHERE issues.user_id = users.id AND issues.status = 'issued') AS active_loans
    FROM users
    JOIN roles ON roles.id = users.role_id
    ORDER BY roles.id ASC, users.full_name ASC
")->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Manage Users</h1>
            <p class="muted">Create accounts and activate or deactivate access.</p>
        </div>
        <a class="btn-link" href="<?= BASE_URL ?>/admin/users/create.php">+ Add User</a>
    </div>

    <?php foreach (['error', 'success'] as $flashType): if ($flashMsg = get_flash($flashType)): ?>
        <div class="alert <?= $flashType ?>"><?= e($flashMsg) ?></div>
    <?php endif; endforeach; ?>

    <table class="table">
        <thead>
            <tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Department</th><th>Active loans</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e(ucfirst($u['role'])) ?></td>
                    <td><?= e($u['department'] ?: '—') ?></td>
                    <td><?= (int)$u['active_loans'] ?></td>
                    <td><?= $u['is_active'] ? '<span class="badge-available">Active</span>' : '<span class="badge-out-stock">Inactive</span>' ?></td>
                    <td>
                        <?php if ($u['id'] == $me['id']): ?>
                            <span class="muted">You</span>
                        <?php elseif ($u['is_active']): ?>
                            <?= post_action('', ['user_id' => $u['id'], 'active' => 0], 'Deactivate', 'btn-small reject', 'Deactivate this account?') ?>
                        <?php else: ?>
                            <?= post_action('', ['user_id' => $u['id'], 'active' => 1], 'Activate', 'btn-small approve') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>
