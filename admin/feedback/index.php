<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Query to fetch all feedback messages, ordered by ID descending
$stmt = $pdo->query("
    SELECT feedback_messages.*
    FROM feedback_messages
    ORDER BY feedback_messages.id DESC
");
$feedbacks = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <h1>Feedback Inbox</h1>
    <p class="muted">Review user suggestions, complaints, bug reports, and compliments.</p>

    <!-- Table displaying feedback messages with details and actions -->
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Category</th>
                <th>Message</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($feedbacks): ?>
                <?php foreach ($feedbacks as $item): ?>
                    <tr>
                        <td><?= e($item['is_anonymous'] ? 'Anonymous' : ($item['name'] ?: '—')) ?></td>
                        <td><?= e($item['is_anonymous'] ? 'Hidden' : ($item['email'] ?: '—')) ?></td>
                        <td><?= e(ucfirst($item['category'])) ?></td>
                        <td><?= nl2br(e($item['message'])) ?></td>
                        <td><?= e(ucfirst($item['status'])) ?></td>
                        <td><?= e($item['created_at']) ?></td>
                        <td>
                            <?php if ($item['status'] === 'open'): ?>
                                <!-- Action button for resolving open feedback -->
                                <?= post_action(BASE_URL . '/admin/feedback/action.php', ['id' => $item['id'], 'status' => 'resolved'], 'Resolve', 'btn-small approve') ?>
                            <?php else: ?>
                                <span class="muted">Done</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No feedback submitted yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>