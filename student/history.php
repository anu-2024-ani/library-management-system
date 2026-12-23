<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['student']);

$user = current_user();

$stmt = $pdo->prepare("
    SELECT
        issues.*,
        books.title,
        books.author,
        book_copies.accession_no
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    WHERE issues.user_id = ?
    ORDER BY issues.issue_date DESC, issues.id DESC
");
$stmt->execute([$user['id']]);
$history = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Issue History</h1>
            <p class="muted">All your current and past borrowing records.</p>
        </div>
    </div>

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
                <?php foreach ($history as $row): ?>
                    <?php
                    $fine = 0;
                    if ($row['status'] === 'returned') {
                        $fine = (float)($row['fine_amount'] ?? 0);
                    } else {
                        $fine = calculate_fine($row['due_date']);
                    }
                    ?>
                    <tr>
                        <td><?= e($row['title']) ?></td>
                        <td><?= e($row['author']) ?></td>
                        <td><?= e($row['accession_no']) ?></td>
                        <td><?= e($row['issue_date']) ?></td>
                        <td><?= e($row['due_date']) ?></td>
                        <td><?= e($row['return_date'] ?: '—') ?></td>
                        <td>
                            <?php if ($row['status'] === 'issued' && strtotime($row['due_date']) < time()): ?>
                                <span class="badge-overdue">Overdue</span>
                            <?php elseif ($row['status'] === 'issued'): ?>
                                <span class="badge-issued">Issued</span>
                            <?php else: ?>
                                <span class="badge-returned">Returned</span>
                            <?php endif; ?>
                        </td>
                        <td>₹<?= number_format($fine, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">No issue history found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>