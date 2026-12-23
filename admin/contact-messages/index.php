<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Query to fetch all contact messages, ordered by ID descending
$stmt = $pdo->query("
    SELECT contact_messages.*
    FROM contact_messages
    ORDER BY contact_messages.id DESC
");
$messages = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <h1>Contact Messages</h1>
    <p class="muted">Messages received from the contact form.</p>

    <!-- Table displaying contact messages with details and actions -->
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Subject</th>
                <th>Message</th>
                <th>Status</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($messages): ?>
                <?php foreach ($messages as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= e($item['email']) ?></td>
                        <td><?= e($item['subject']) ?></td>
                        <td><?= nl2br(e($item['message'])) ?></td>
                        <td><?= e(ucfirst($item['status'])) ?></td>
                        <td><?= e($item['created_at']) ?></td>
                        <td>
                            <?php if ($item['status'] !== 'resolved'): ?>
                                <!-- Action buttons for unresolved messages -->
                                <?= post_action(BASE_URL . '/admin/contact-messages/action.php', ['id' => $item['id'], 'status' => 'read'], 'Mark Read', 'btn-small info') ?>
                                <?= post_action(BASE_URL . '/admin/contact-messages/action.php', ['id' => $item['id'], 'status' => 'resolved'], 'Resolve', 'btn-small approve') ?>
                            <?php else: ?>
                                <span class="muted">Done</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No contact messages yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>