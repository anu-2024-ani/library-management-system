<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();

$stmt = $pdo->prepare("
    SELECT issues.*, books.title, books.author, book_copies.accession_no, book_copies.book_id
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    WHERE issues.user_id = ?
    ORDER BY issues.id DESC
");
$stmt->execute([$user['id']]);
$myBooks = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>My Books</h1>
    <p class="muted">Track your current and past loans.</p>

    <table class="table">
        <thead>
            <tr>
                <th>Book</th>
                <th>Author</th>
                <th>Accession No</th>
                <th>Issue Date</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Renewals</th>
                <th>Fine</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($myBooks): ?>
                <?php foreach ($myBooks as $book): ?>
                    <?php
                        $fine = ($book['status'] === 'returned')
                            ? $book['fine_amount']
                            : calculate_fine($book['due_date']);

                        $canRenew = false;
                        if ($book['status'] === 'issued') {
                            $today = new DateTime();
                            $due = new DateTime($book['due_date']);
                            $canRenew = $today <= $due && (int)$book['renewal_count'] < 2;
                        }
                    ?>
                    <tr>
                        <td><?= e($book['title']) ?></td>
                        <td><?= e($book['author']) ?></td>
                        <td><?= e($book['accession_no']) ?></td>
                        <td><?= e($book['issue_date']) ?></td>
                        <td><?= e($book['due_date']) ?></td>
                        <td>
                            <?php if ($book['status'] === 'issued' && $fine > 0): ?>
                                Overdue
                            <?php else: ?>
                                <?= e($book['status']) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($book['renewal_count']) ?>/2</td>
                        <td>₹<?= number_format($fine, 2) ?></td>
                        <td>
                            <?php if ($canRenew): ?>
                                <?= post_action(BASE_URL . '/student/renew.php', ['id' => $book['id']], 'Renew', 'btn-small approve') ?>
                            <?php else: ?>
                                <span class="muted">Not allowed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9">No books issued yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>