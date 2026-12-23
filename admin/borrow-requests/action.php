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
require_post('admin/borrow-requests/index.php');

// Retrieve the request ID and status from GET parameters
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

// Validate that ID is positive and status is either 'approved' or 'rejected'; redirect if invalid
if ($id <= 0 || !in_array($status, ['approved', 'rejected'])) {
    redirect('admin/borrow-requests/index.php');
}

// Fetch the borrow request details if it exists and is pending
$stmt = $pdo->prepare("
    SELECT borrow_requests.*, books.title AS book_title
    FROM borrow_requests
    JOIN books ON books.id = borrow_requests.book_id
    WHERE borrow_requests.id = ? AND borrow_requests.status = 'pending'
    LIMIT 1
");
$stmt->execute([$id]);
$request = $stmt->fetch();

// If no pending request found, redirect back
if (!$request) {
    redirect('admin/borrow-requests/index.php');
}

// Update the borrow request status, processed timestamp, and processor
$update = $pdo->prepare("
    UPDATE borrow_requests
    SET status = ?, processed_at = NOW(), processed_by = ?
    WHERE id = ?
");
$update->execute([$status, current_user()['id'], $id]);

// Prepare notification message based on approval or rejection
$message = $status === 'approved'
    ? 'Your borrow request for "' . $request['book_title'] . '" has been approved. Please contact the library or wait for issue processing.'
    : 'Your borrow request for "' . $request['book_title'] . '" has been rejected.';

// Insert a notification for the user
$notify = $pdo->prepare("
    INSERT INTO notifications (user_id, title, message)
    VALUES (?, ?, ?)
");
$notify->execute([
    $request['user_id'],
    'Borrow Request ' . ucfirst($status),
    $message
]);

// Redirect back to the borrow requests index page
redirect('admin/borrow-requests/index.php');