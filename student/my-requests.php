<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();

$stmt = $pdo->prepare("
    SELECT borrow_requests.*, books.title, books.author
    FROM borrow_requests
    JOIN books ON books.id = borrow_requests.book_id
    WHERE borrow_requests.user_id = ?
    ORDER BY borrow_requests.id DESC
");
$stmt->execute([$user['id']]);
$requests = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>My Borrow Requests</h1>
    <p class="muted">Requests you have submitted to the library.</p>

    <table class="table">
        <thead>
            <tr>
                <th>Book</th>
                <th>Message</th>
                <th>Status</th>
                <th>Requested At</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($requests): ?>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?= e($req['title']) ?> – <?= e($req['author']) ?></td>
                        <td><?= nl2br(e($req['message'] ?? '—')) ?></td>
                        <td><?= e($req['status']) ?></td>
                        <td><?= e($req['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4">You have not submitted any borrow requests yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>