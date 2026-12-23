<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_role(['student']);

$user = current_user();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if ($title === '') {
        $error = 'Title is required.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO book_requests (user_id, title, author, reason, course) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user['id'], $title, $author, $reason, $course]);
        add_notification($pdo, $user['id'], 'Book request submitted', 'Your request has been submitted to the library.', 'info');
        $success = 'Book request submitted.';
        $_POST = [];
    }
}

$stmt = $pdo->prepare("SELECT * FROM book_requests WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$user['id']]);
$requests = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>Request a Book</h1>
    <p class="muted">Ask the library to acquire a title not currently available in the catalog.</p>

    <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <div class="full-width">
            <label>Title</label>
            <input type="text" name="title" value="<?= e($_POST['title'] ?? '') ?>" required>
        </div>
        <div>
            <label>Author</label>
            <input type="text" name="author" value="<?= e($_POST['author'] ?? '') ?>">
        </div>
        <div>
            <label>Course</label>
            <input type="text" name="course" value="<?= e($_POST['course'] ?? '') ?>">
        </div>
        <div class="full-width">
            <label>Reason</label>
            <textarea name="reason" rows="4"><?= e($_POST['reason'] ?? '') ?></textarea>
        </div>
        <div class="full-width">
            <button type="submit">Submit Request</button>
        </div>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>Course</th>
                <th>Status</th>
                <th>Admin Note</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?= e($r['title']) ?></td>
                    <td><?= e($r['author']) ?></td>
                    <td><?= e($r['course']) ?></td>
                    <td><?= e(ucfirst($r['status'])) ?></td>
                    <td><?= e($r['admin_note'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>