<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// State-changing action: POST only (with CSRF token)
require_post('admin/feedback/index.php');

// Retrieve the feedback message ID and status from GET parameters
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

// Validate that ID is positive and status is 'resolved'; redirect if invalid
if ($id <= 0 || $status !== 'resolved') {
    redirect('admin/feedback/index.php');
}

// Update the feedback message to resolved status with timestamp and resolver
$stmt = $pdo->prepare("
    UPDATE feedback_messages
    SET status = 'resolved', resolved_at = NOW(), resolved_by = ?
    WHERE id = ?
");
$stmt->execute([current_user()['id'], $id]);

// Redirect back to the feedback index page
redirect('admin/feedback/index.php');