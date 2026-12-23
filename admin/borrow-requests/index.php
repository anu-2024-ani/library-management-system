<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Query to fetch all borrow requests with associated user and book details
$stmt = $pdo->query("
    SELECT borrow_requests.*, 
           users.full_name AS student_name,
           users.username,
           books.title AS book_title,
           books.author AS book_author
    FROM borrow_requests
    JOIN users ON users.id = borrow_requests.user_id
    JOIN books ON books.id = borrow_requests.book_id
    ORDER BY borrow_requests.id DESC
");
$requests = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <h1>Borrow Requests</h1>
    <p class="muted">Review student borrow requests.</p>

    <!-- Table displaying borrow requests with details and actions -->
    <table class="table">
        <thead>
            <tr>
                <th>Student</th>
                <th>Book</th>
                <th>Message</th>
                <th>Status</th>
                <th>Requested At</th>
                <th>Processed At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($requests): ?>
                <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?= e($req['student_name']) ?> (<?= e($req['username']) ?>)</td>
                        <td><?= e($req['book_title']) ?> – <?= e($req['book_author']) ?></td>
                        <td><?= nl2br(e($req['message'] ?? '—')) ?></td>
                        <td>
                            <span class="status-<?= strtolower($req['status']) ?>">
                                <?= e(ucfirst($req['status'])) ?>
                            </span>
                        </td>
                        <td><?= e($req['created_at']) ?></td>
                        <td><?= e($req['processed_at'] ?: '—') ?></td>
                        <td>
                            <?php if ($req['status'] === 'pending'): ?>
                                <!-- Action buttons for pending requests -->
                                <?= post_action(BASE_URL . '/admin/borrow-requests/action.php', ['id' => $req['id'], 'status' => 'approved'], 'Approve', 'btn-small approve') ?>
                                <?= post_action(BASE_URL . '/admin/borrow-requests/action.php', ['id' => $req['id'], 'status' => 'rejected'], 'Reject', 'btn-small reject') ?>
                            <?php elseif ($req['status'] === 'approved'): ?>
                                <span class="badge-available">Approved</span>
                            <?php elseif ($req['status'] === 'issued'): ?>
                                <span class="badge-issued">Issued</span>
                            <?php else: ?>
                                <span class="muted">Processed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No borrow requests found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>