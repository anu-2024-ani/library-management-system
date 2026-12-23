<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
// Ensure the user has the required role (admin or librarian)
require_role(['admin','librarian']);

// Query to fetch all reservations with associated user and book details
$stmt = $pdo->query("
    SELECT r.*, u.full_name, b.title
    FROM reservations r
    JOIN users u ON u.id = r.user_id
    JOIN books b ON b.id = r.book_id
    ORDER BY r.id DESC
");
$reservations = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <h1>Reservations</h1>
    <!-- Table displaying reservations with details and actions -->
    <table class="table">
        <thead>
            <tr>
                <th>User</th>
                <th>Book</th>
                <th>Status</th>
                <th>Queue</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e($r['title']) ?></td>
                    <td><?= e($r['status']) ?></td>
                    <td><?= e($r['queue_position']) ?></td>
                    <td><?= e($r['created_at']) ?></td>
                    <td>
                        <?php if ($r['status'] === 'pending'): ?>
                            <!-- Action buttons for pending reservations -->
                            <?= post_action(BASE_URL . '/admin/reservations/action.php', ['id' => $r['id'], 'status' => 'fulfilled'], 'Fulfill', 'btn-small approve') ?>
                            <?= post_action(BASE_URL . '/admin/reservations/action.php', ['id' => $r['id'], 'status' => 'cancelled'], 'Cancel', 'btn-small reject') ?>
                        <?php else: ?>Done<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>