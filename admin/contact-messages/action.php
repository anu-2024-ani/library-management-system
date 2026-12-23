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
require_post('admin/contact-messages/index.php');

// Retrieve the message ID and status from GET parameters
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

// Validate that ID is positive and status is either 'read' or 'resolved'; redirect if invalid
if ($id <= 0 || !in_array($status, ['read', 'resolved'])) {
    redirect('admin/contact-messages/index.php');
}

// If status is 'resolved', update with resolution details
if ($status === 'resolved') {
    $stmt = $pdo->prepare("
        UPDATE contact_messages
        SET status = 'resolved', resolved_at = NOW(), resolved_by = ?
        WHERE id = ?
    ");
    $stmt->execute([current_user()['id'], $id]);
} else {
    // Otherwise, just mark as read
    $stmt = $pdo->prepare("
        UPDATE contact_messages
        SET status = 'read'
        WHERE id = ?
    ");
    $stmt->execute([$id]);
}

// Redirect back to the contact messages index page
redirect('admin/contact-messages/index.php');