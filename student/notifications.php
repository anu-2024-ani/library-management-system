<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role(['student']);

$user = current_user();

$mark = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$mark->execute([$user['id']]);

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>Notifications</h1>
    <p class="muted">Updates about due dates, reservations, and announcements.</p>

    <div class="notification-list">
        <?php foreach ($notifications as $n): ?>
            <div class="notification-item">
                <h3><?= e($n['title']) ?></h3>
                <p><?= e($n['message']) ?></p>
                <small><?= e($n['created_at']) ?></small>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!$notifications): ?>
        <div class="empty-state-box">No notifications yet.</div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>