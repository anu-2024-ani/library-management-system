<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../../config/database.php';
// Include authentication functions
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Query to fetch books along with category name, total copies, and available copies
$stmt = $pdo->query("
    SELECT books.*, categories.name AS category_name,
           COUNT(book_copies.id) AS total_copies,
           SUM(CASE WHEN book_copies.status = 'available' THEN 1 ELSE 0 END) AS available_copies
    FROM books
    LEFT JOIN categories ON categories.id = books.category_id
    LEFT JOIN book_copies ON book_copies.book_id = books.id
    GROUP BY books.id
    ORDER BY books.id DESC
");
$books = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <!-- Page header with title, description, and link to add new book -->
    <div class="page-head">
        <div>
            <h1>Manage Books</h1>
            <?php foreach (['error', 'success'] as $flashType): if ($flashMsg = get_flash($flashType)): ?>
                <div class="alert <?= $flashType ?>"><?= e($flashMsg) ?></div>
            <?php endif; endforeach; ?>
            <p class="muted">Add, edit, and manage library catalog records.</p>
        </div>
        <a class="btn-link" href="<?= BASE_URL ?>/admin/books/create.php">+ Add Book</a>
    </div>

    <!-- Table displaying list of books with details and actions -->
    <table class="table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>Category</th>
                <th>Total Copies</th>
                <th>Available</th>
                <th>ISBN</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($books): ?>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td><?= e($book['title']) ?></td>
                        <td><?= e($book['author']) ?></td>
                        <td><?= e($book['category_name'] ?? '—') ?></td>
                        <td><?= e($book['total_copies']) ?></td>
                        <td><?= e($book['available_copies'] ?? 0) ?></td>
                        <td><?= e($book['isbn']) ?></td>
                        <td>
                            <a class="btn-small" href="<?= BASE_URL ?>/admin/books/copies.php?book_id=<?= $book['id'] ?>">Copies</a>
                            <a class="btn-small info" href="<?= BASE_URL ?>/admin/books/edit.php?id=<?= $book['id'] ?>">Edit</a>
                            <?= post_action(BASE_URL . '/admin/books/delete.php', ['id' => $book['id']], 'Delete', 'btn-small reject', 'Delete this book?') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No books found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>