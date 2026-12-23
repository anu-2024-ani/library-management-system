<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Ensure the user has the required role (admin or librarian)
require_role(['admin','librarian']);

// Handle form submission for creating a new announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    // Validate that both title and message are provided
    if ($title !== '' && $message !== '') {
        // Insert the new announcement into the database
        $stmt = $pdo->prepare("INSERT INTO announcements (title, message, created_by) VALUES (?, ?, ?)");
        $stmt->execute([$title, $message, current_user()['id']]);
    }
    // Redirect back to the announcements page after submission
    redirect('admin/announcements/index.php');
}

// Fetch all announcements from the database, ordered by ID descending
$stmt = $pdo->query("SELECT * FROM announcements ORDER BY id DESC");
$rows = $stmt->fetchAll();

// Include the header template// Fetch all announcements from the database, ordered by ID descending
$stmt = $pdo->query("SELECT * FROM announcements ORDER BY id DESC");
$rows = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php'; // Include the header template
?>

<div class="page-card">
    <h1>Announcements</h1>

    <!-- Form for creating a new announcement -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <div class="full-width"><label>Title</label><input type="text" name="title" required></div>
        <div class="full-width"><label>Message</label><textarea name="message" rows="4" required></textarea></div>
        <div class="full-width"><button type="submit">Publish Announcement</button></div>
    </form>

    <!-- Table displaying all announcements -->
    <table class="table">
        <thead><tr><th>Title</th><th>Message</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
            <?php foreach ($rows as $a): ?>
                <tr>
                    <td><?= e($a['title']) ?></td>
                    <td><?= e($a['message']) ?></td>
                    <td><?= $a['is_active'] ? 'Active' : 'Inactive' ?></td>
                    <td><?= e($a['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>