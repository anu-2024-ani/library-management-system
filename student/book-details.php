<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT books.*, categories.name AS category_name,
           COUNT(book_copies.id) AS total_copies,
           SUM(CASE WHEN book_copies.status = 'available' THEN 1 ELSE 0 END) AS available_copies,
           SUM(CASE WHEN book_copies.status = 'reserved' THEN 1 ELSE 0 END) AS reserved_copies
    FROM books
    LEFT JOIN categories ON categories.id = books.category_id
    LEFT JOIN book_copies ON book_copies.book_id = books.id
    WHERE books.id = ?
    GROUP BY books.id
");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    redirect('student/catalog.php');
}

$favStmt = $pdo->prepare("SELECT id FROM favourites WHERE user_id = ? AND book_id = ? LIMIT 1");
$favStmt->execute([$user['id'], $id]);
$isFavourite = (bool) $favStmt->fetch();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <a href="<?= BASE_URL ?>/student/catalog.php" class="back-link">← Back to Catalog</a>

    <div class="detail-layout">
        <div>
            <h1><?= e($book['title']) ?></h1>
            <p class="muted">by <?= e($book['author']) ?></p>

            <div class="detail-meta">
                <p><strong>Category:</strong> <?= e($book['category_name'] ?? '—') ?></p>
                <p><strong>ISBN:</strong> <?= e($book['isbn'] ?? '—') ?></p>
                <p><strong>Publisher:</strong> <?= e($book['publisher'] ?? '—') ?></p>
                <p><strong>Year:</strong> <?= e($book['published_year'] ?? '—') ?></p>
                <p><strong>Edition:</strong> <?= e($book['edition'] ?? '—') ?></p>
                <p><strong>Language:</strong> <?= e($book['language'] ?? '—') ?></p>
                <p><strong>Format:</strong> <?= e($book['format']) ?></p>
                <p><strong>Course Tag:</strong> <?= e($book['course_tag'] ?? '—') ?></p>
                <p><strong>Genre Tag:</strong> <?= e($book['genre_tag'] ?? '—') ?></p>
                <p><strong>Total Copies:</strong> <?= e($book['total_copies']) ?></p>
                <p><strong>Available Copies:</strong> <?= e($book['available_copies'] ?? 0) ?></p>
                <p><strong>Reserved Copies:</strong> <?= e($book['reserved_copies'] ?? 0) ?></p>
            </div>

            <div class="book-description">
                <h3>Description</h3>
                <p><?= nl2br(e($book['description'] ?: 'No description available.')) ?></p>
            </div>

            <div class="book-actions">
                <?php if (($book['available_copies'] ?? 0) < 1): ?>
                    <?= post_action(BASE_URL . '/student/reserve.php', ['book_id' => $book['id']], 'Reserve', 'btn-small reject') ?>
                <?php else: ?>
                    <span class="badge-available">Available for issue</span>
                <?php endif; ?>
                <a class="btn-small" href="<?= BASE_URL ?>/student/borrow-request.php?book_id=<?= $book['id'] ?>">Borrow Request</a>
                <?php if ($isFavourite): ?>
                    <?= post_action(BASE_URL . '/student/favourite-toggle.php', ['book_id' => $book['id'], 'action' => 'remove'], 'Remove Favourite', 'btn-small info') ?>
                <?php else: ?>
                    <?= post_action(BASE_URL . '/student/favourite-toggle.php', ['book_id' => $book['id'], 'action' => 'add'], 'Save Favourite', 'btn-small approve') ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>