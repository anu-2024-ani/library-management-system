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

$statuses = ['pending', 'approved', 'ordered', 'rejected'];

// Update a request's status and leave a note for the student (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $note = trim($_POST['admin_note'] ?? '');

    $stmt = $pdo->prepare("SELECT user_id, title FROM book_requests WHERE id = ?");
    $stmt->execute([$id]);
    $request = $stmt->fetch();

    if (!$request || !in_array($status, $statuses, true)) {
        set_flash('error', 'Invalid request.');
    } else {
        $pdo->prepare("UPDATE book_requests SET status = ?, admin_note = ? WHERE id = ?")
            ->execute([$status, $note !== '' ? $note : null, $id]);
        add_notification(
            $pdo, $request['user_id'], 'Book request ' . $status,
            'Your request for "' . $request['title'] . '" is now ' . $status . ($note !== '' ? ': ' . $note : '.'),
            'info'
        );
        set_flash('success', 'Request updated and the student was notified.');
    }
    redirect('admin/book-requests/index.php');
}

// Fetch all requests, newest first, pending ones on top
$requests = $pdo->query("
    SELECT book_requests.*, users.full_name, users.username
    FROM book_requests
    JOIN users ON users.id = book_requests.user_id
    ORDER BY (book_requests.status = 'pending') DESC, book_requests.id DESC
    LIMIT 200
")->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Book Requests</h1>
            <p class="muted">Titles that students have asked the library to acquire.</p>
        </div>
    </div>

    <?php foreach (['error', 'success'] as $flashType): if ($flashMsg = get_flash($flashType)): ?>
        <div class="alert <?= $flashType ?>"><?= e($flashMsg) ?></div>
    <?php endif; endforeach; ?>

    <table class="table">
        <thead>
            <tr><th>Student</th><th>Title</th><th>Author</th><th>Course</th><th>Reason</th><th>Requested</th><th>Status / Note</th></tr>
        </thead>
        <tbody>
            <?php if ($requests): ?>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><?= e($r['full_name']) ?> <span class="muted">(<?= e($r['username']) ?>)</span></td>
                        <td><?= e($r['title']) ?></td>
                        <td><?= e($r['author'] ?: '—') ?></td>
                        <td><?= e($r['course'] ?: '—') ?></td>
                        <td><?= nl2br(e($r['reason'] ?: '—')) ?></td>
                        <td><?= e($r['created_at']) ?></td>
                        <td>
                            <form method="POST" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <select name="status">
                                    <?php foreach ($statuses as $st): ?>
                                        <option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="admin_note" value="<?= e($r['admin_note'] ?? '') ?>" placeholder="Note to student" maxlength="255">
                                <button type="submit" class="btn-small approve">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" class="muted">No book requests yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>
