<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../../config/database.php';
// Include authentication and utility functions
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Filter: active (default), overdue, returned or all
$filter = $_GET['status'] ?? 'active';
if (!in_array($filter, ['active', 'overdue', 'returned', 'all'], true)) {
    $filter = 'active';
}

$where = [
    'active'   => "WHERE issues.status = 'issued'",
    'overdue'  => "WHERE issues.status = 'issued' AND issues.due_date < CURDATE()",
    'returned' => "WHERE issues.status = 'returned'",
    'all'      => '',
][$filter];

// Optional search by student name/username or book title / accession number
$q = trim($_GET['q'] ?? '');
$params = [];
if ($q !== '') {
    $where .= ($where ? ' AND ' : 'WHERE ') . "(users.full_name LIKE ? OR users.username LIKE ? OR books.title LIKE ? OR book_copies.accession_no LIKE ?)";
    $params = array_fill(0, 4, '%' . $q . '%');
}

$stmt = $pdo->prepare("
    SELECT issues.*, users.full_name, users.username, books.title, book_copies.accession_no
    FROM issues
    JOIN users ON users.id = issues.user_id
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    $where
    ORDER BY issues.id DESC
    LIMIT 200
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Manage Issues</h1>
            <p class="muted">Issue books, record returns and track overdue loans. Fines use the rate set in Settings.</p>
        </div>
        <a class="btn-link" href="<?= BASE_URL ?>/admin/issues/issue.php">+ Issue Book</a>
    </div>

    <!-- Filters -->
    <form method="GET" class="filter-form">
        <select name="status">
            <?php foreach (['active' => 'Currently issued', 'overdue' => 'Overdue', 'returned' => 'Returned', 'all' => 'All'] as $value => $label): ?>
                <option value="<?= $value ?>" <?= $filter === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search student, book or accession no.">
        <button type="submit">Filter</button>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Student</th>
                <th>Book</th>
                <th>Accession</th>
                <th>Issued</th>
                <th>Due</th>
                <th>Returned</th>
                <th>Fine</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows): ?>
                <?php foreach ($rows as $row): ?>
                    <?php
                        $isOpen = $row['status'] === 'issued';
                        $fine = $isOpen ? calculate_fine($row['due_date']) : (float)$row['fine_amount'];
                        $overdue = $isOpen && $fine > 0;
                    ?>
                    <tr>
                        <td><?= e($row['full_name']) ?> <span class="muted">(<?= e($row['username']) ?>)</span></td>
                        <td><?= e($row['title']) ?></td>
                        <td><?= e($row['accession_no']) ?></td>
                        <td><?= e($row['issue_date']) ?></td>
                        <td><?= e($row['due_date']) ?></td>
                        <td><?= e($row['return_date'] ?: '—') ?></td>
                        <td>₹<?= number_format($fine, 2) ?></td>
                        <td><?= $overdue ? '<span class="badge-out-stock">Overdue</span>' : ($isOpen ? '<span class="badge-available">Issued</span>' : '<span class="muted">Returned</span>') ?></td>
                        <td>
                            <?php if ($isOpen): ?>
                                <?= post_action(BASE_URL . '/admin/issues/return.php', ['id' => $row['id']], 'Mark Returned', 'btn-small approve', $fine > 0 ? 'Return this book? A fine of ₹' . number_format($fine, 2) . ' will be recorded.' : 'Mark this book as returned?') ?>
                            <?php else: ?>
                                <span class="muted">Done</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="9" class="muted">No loans found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>
