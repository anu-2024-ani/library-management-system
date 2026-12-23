<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();

$stmt = $pdo->prepare("
    SELECT issues.*, books.title, books.author, book_copies.accession_no
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    WHERE issues.user_id = ?
    ORDER BY issues.id DESC
");
$stmt->execute([$user['id']]);
$history = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>Issue History</h1>
    <p class="muted">Your complete borrowing record.</p>

    <table class="table">
        <thead>
            <tr>
                <th>Book</th>
                <th>Author</th>
                <th>Accession No</th>
                <th>Issue Date</th>
                <th>Due Date</th>
                <th>Return Date</th>
                <th>Status</th>
                <th>Fine</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($history): ?>
                <?php foreach ($history as $item): ?>
                    <?php
                        $fine = ($item['status'] === 'returned')
                            ? $item['fine_amount']
                            : calculate_fine($item['due_date']);
                    ?>
                    <tr>
                        <td><?= e($item['title']) ?></td>
                        <td><?= e($item['author']) ?></td>
                        <td><?= e($item['accession_no']) ?></td>
                        <td><?= e($item['issue_date']) ?></td>
                        <td><?= e($item['due_date']) ?></td>
                        <td><?= e($item['return_date'] ?: '—') ?></td>
                        <td><?= e($item['status']) ?></td>
                        <td>₹<?= number_format($fine, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">No borrowing history found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>