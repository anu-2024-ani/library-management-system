<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();

$stmt = $pdo->prepare("
    SELECT books.*, categories.name AS category_name
    FROM favourites
    JOIN books ON books.id = favourites.book_id
    LEFT JOIN categories ON categories.id = books.category_id
    WHERE favourites.user_id = ?
    ORDER BY favourites.id DESC
");
$stmt->execute([$user['id']]);
$favourites = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>My Favourites</h1>
    <p class="muted">Books you saved for later.</p>

    <div class="book-grid">
        <?php if ($favourites): ?>
            <?php foreach ($favourites as $book): ?>
                <div class="book-card">
                    <h3><?= e($book['title']) ?></h3>
                    <p><strong>Author:</strong> <?= e($book['author']) ?></p>
                    <p><strong>Category:</strong> <?= e($book['category_name'] ?? '—') ?></p>
                    <a class="btn-small info" href="<?= BASE_URL ?>/student/book-details.php?id=<?= $book['id'] ?>">Details</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state-box">You have not saved any favourites yet.</div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>