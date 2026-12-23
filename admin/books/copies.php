<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../../config/database.php';
// Include authentication and utility functions
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/flash.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

$book_id = (int)($_GET['book_id'] ?? $_POST['book_id'] ?? 0);

// Load the book
$bookStmt = $pdo->prepare("SELECT id, title, author FROM books WHERE id = ?");
$bookStmt->execute([$book_id]);
$book = $bookStmt->fetch();
if (!$book) {
    redirect('admin/books/index.php');
}

// Handle copy actions (all POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $copy_id = (int)($_POST['copy_id'] ?? 0);

    if ($action === 'add') {
        $count = (int)($_POST['count'] ?? 1);
        if ($count < 1 || $count > 50) {
            set_flash('error', 'Enter a number of copies between 1 and 50.');
        } else {
            $made = add_book_copies($pdo, $book_id, $count, trim($_POST['shelf_location'] ?? ''));
            set_flash('success', $made . ' cop' . ($made === 1 ? 'y' : 'ies') . ' added.');
        }
    } elseif ($action === 'status' && $copy_id > 0) {
        $newStatus = $_POST['status'] ?? '';
        if (!in_array($newStatus, ['available', 'lost', 'damaged'], true)) {
            set_flash('error', 'Invalid status.');
        } else {
            // A copy that is currently on loan must be returned first, never changed here
            $upd = $pdo->prepare("UPDATE book_copies SET status = ? WHERE id = ? AND book_id = ? AND status IN ('available', 'lost', 'damaged')");
            $upd->execute([$newStatus, $copy_id, $book_id]);
            set_flash($upd->rowCount() ? 'success' : 'error', $upd->rowCount() ? 'Copy updated.' : 'Copies that are on loan or reserved cannot be changed here.');
        }
    } elseif ($action === 'delete' && $copy_id > 0) {
        $has = $pdo->prepare("SELECT COUNT(*) FROM issues WHERE copy_id = ?");
        $has->execute([$copy_id]);
        if ((int)$has->fetchColumn() > 0) {
            set_flash('error', 'This copy has borrowing history. Mark it as lost or damaged instead of deleting it.');
        } else {
            $pdo->prepare("DELETE FROM book_copies WHERE id = ? AND book_id = ?")->execute([$copy_id, $book_id]);
            set_flash('success', 'Copy deleted.');
        }
    }
    redirect('admin/books/copies.php?book_id=' . $book_id);
}

// Fetch the copies together with their open loan (if any)
$stmt = $pdo->prepare("
    SELECT book_copies.*, users.full_name AS borrower, issues.due_date
    FROM book_copies
    LEFT JOIN issues ON issues.copy_id = book_copies.id AND issues.status = 'issued'
    LEFT JOIN users ON users.id = issues.user_id
    WHERE book_copies.book_id = ?
    ORDER BY book_copies.id ASC
");
$stmt->execute([$book_id]);
$copies = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Copies: <?= e($book['title']) ?></h1>
            <p class="muted"><?= e($book['author']) ?> · <?= count($copies) ?> cop<?= count($copies) === 1 ? 'y' : 'ies' ?> in inventory</p>
        </div>
        <a class="btn-link" href="<?= BASE_URL ?>/admin/books/index.php">← Back to books</a>
    </div>

    <?php foreach (['error', 'success'] as $flashType): if ($flashMsg = get_flash($flashType)): ?>
        <div class="alert <?= $flashType ?>"><?= e($flashMsg) ?></div>
    <?php endif; endforeach; ?>

    <!-- Add copies -->
    <form method="POST" class="grid-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="book_id" value="<?= $book_id ?>">
        <div>
            <label>Number of copies to add</label>
            <input type="number" name="count" value="1" min="1" max="50" required>
        </div>
        <div>
            <label>Shelf location (optional)</label>
            <input type="text" name="shelf_location" maxlength="60" placeholder="e.g. Shelf B2">
        </div>
        <div class="full-width">
            <button type="submit">Add Copies</button>
        </div>
    </form>

    <table class="table" style="margin-top:24px;">
        <thead>
            <tr><th>Accession No.</th><th>Shelf</th><th>Status</th><th>Borrower</th><th>Due</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php if ($copies): ?>
                <?php foreach ($copies as $copy): ?>
                    <tr>
                        <td><?= e($copy['accession_no']) ?></td>
                        <td><?= e($copy['shelf_location'] ?: '—') ?></td>
                        <td><?= e(ucfirst($copy['status'])) ?></td>
                        <td><?= e($copy['borrower'] ?: '—') ?></td>
                        <td><?= e($copy['due_date'] ?: '—') ?></td>
                        <td>
                            <?php if (in_array($copy['status'], ['available', 'lost', 'damaged'], true)): ?>
                                <form method="POST" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="book_id" value="<?= $book_id ?>">
                                    <input type="hidden" name="copy_id" value="<?= (int)$copy['id'] ?>">
                                    <select name="status">
                                        <?php foreach (['available', 'lost', 'damaged'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $copy['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-small info">Update</button>
                                </form>
                                <?= post_action('', ['action' => 'delete', 'book_id' => $book_id, 'copy_id' => $copy['id']], 'Delete', 'btn-small reject', 'Delete this copy?') ?>
                            <?php else: ?>
                                <span class="muted">On loan: return it first</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="muted">No copies yet. Add some above so this book can be issued.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>
