<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();

$activeStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM issues
    WHERE user_id = ? AND status = 'issued'
");
$activeStmt->execute([$user['id']]);
$activeLoans = (int) $activeStmt->fetchColumn();

$overdueStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM issues
    WHERE user_id = ?
      AND status = 'issued'
      AND due_date < CURDATE()
");
$overdueStmt->execute([$user['id']]);
$overdueBooks = (int) $overdueStmt->fetchColumn();

$historyStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM issues
    WHERE user_id = ?
");
$historyStmt->execute([$user['id']]);
$totalBorrowedHistory = (int) $historyStmt->fetchColumn();

$fineStmt = $pdo->prepare("
    SELECT due_date, return_date, status, fine_amount
    FROM issues
    WHERE user_id = ?
");
$fineStmt->execute([$user['id']]);
$fineRows = $fineStmt->fetchAll();

$totalFine = 0;
foreach ($fineRows as $row) {
    if ($row['status'] === 'returned') {
        $totalFine += (float)$row['fine_amount'];
    } else {
        $totalFine += calculate_fine($row['due_date']);
    }
}

$myBooksStmt = $pdo->prepare("
    SELECT issues.*, books.title, books.author, book_copies.accession_no
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    WHERE issues.user_id = ? AND issues.status = 'issued'
    ORDER BY issues.due_date ASC
    LIMIT 5
");
$myBooksStmt->execute([$user['id']]);
$currentBooks = $myBooksStmt->fetchAll();

$notifStmt = $pdo->prepare("
    SELECT *
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$notifStmt->execute([$user['id']]);
$notifications = $notifStmt->fetchAll();
$trendingStmt = $pdo->query("
    SELECT books.id, books.title, books.author, COUNT(issues.id) AS total_issues
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    GROUP BY books.id
    ORDER BY total_issues DESC, books.title ASC
    LIMIT 5
");
$trendingBooks = $trendingStmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrap">
    <div class="page-head">
        <div>
            <h1>Student Dashboard</h1>
            <p class="muted">Welcome back, <?= e($user['full_name']) ?>.</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stats-card">
            <h3>Borrow Limit</h3>
            <p><?= $activeLoans ?> / 3 books in use</p>
        </div>

        <div class="stats-card">
            <h3>Overdue Books</h3>
            <p><?= $overdueBooks ?></p>
        </div>

        <div class="stats-card">
            <h3>Total Fine</h3>
            <p>₹<?= number_format($totalFine, 2) ?></p>
        </div>

        <div class="stats-card">
            <h3>Borrow History</h3>
            <p><?= $totalBorrowedHistory ?> records</p>
        </div>
    </div>

    <div class="quick-links-grid">
        <a class="card-link" href="<?= BASE_URL ?>/student/catalog.php">Browse Catalog</a>
        <a class="card-link" href="<?= BASE_URL ?>/student/my-books.php">My Books</a>
        <a class="card-link" href="<?= BASE_URL ?>/student/favourites.php">My Favourites</a>
        <a class="card-link" href="<?= BASE_URL ?>/student/my-requests.php">My Borrow Requests</a>
        <a class="card-link" href="<?= BASE_URL ?>/student/issue-history.php">Issue History</a>
        <a class="card-link" href="<?= BASE_URL ?>/student/notifications.php">Notifications</a>
        <a href="<?= BASE_URL ?>/student/materials.php">Materials</a>
        <a href="<?= BASE_URL ?>/ai-assistant.php">Library Assistant</a>
    </div>
   <div class="page-card">
    <h2>Trending Books</h2>
    <p class="muted">Most borrowed books right now.</p>

    <div class="book-grid">
        <?php if ($trendingBooks): ?>
            <?php foreach ($trendingBooks as $book): ?>
                <div class="book-card">
                    <h3><?= e($book['title']) ?></h3>
                    <p><strong>Author:</strong> <?= e($book['author']) ?></p>
                    <p><strong>Issued:</strong> <?= e($book['total_issues']) ?> times</p>
                    <a class="btn-small info" href="<?= BASE_URL ?>/student/book-details.php?id=<?= $book['id'] ?>">Details</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state-box">No trending data yet.</div>
        <?php endif; ?>
    </div>
</div>
    <div class="dashboard-sections">
        <div class="page-card">
            <h2>Current Loans</h2>
            <p class="muted">Your active borrowed books.</p>

            <table class="table">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Author</th>
                        <th>Accession No</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Fine</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($currentBooks): ?>
                        <?php foreach ($currentBooks as $book): ?>
                            <?php
                                $liveFine = calculate_fine($book['due_date']);
                                $isOverdue = (strtotime($book['due_date']) < strtotime(date('Y-m-d')));
                            ?>
                            <tr>
                                <td><?= e($book['title']) ?></td>
                                <td><?= e($book['author']) ?></td>
                                <td><?= e($book['accession_no']) ?></td>
                                <td><?= e($book['due_date']) ?></td>
                                <td>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge-out-stock">Overdue</span>
                                    <?php else: ?>
                                        <span class="badge-available">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td>₹<?= number_format($liveFine, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">No active loans right now.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="page-card">
            <h2>Recent Notifications</h2>
            <p class="muted">Latest updates from the library.</p>

            <div class="notification-list">
                <?php if ($notifications): ?>
                    <?php foreach ($notifications as $note): ?>
                        <div class="notification-item">
                            <h4><?= e($note['title']) ?></h4>
                            <p><?= e($note['message']) ?></p>
                            <small><?= e($note['created_at']) ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state-box">No notifications yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>