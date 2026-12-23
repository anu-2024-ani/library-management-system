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
require_post('admin/issues/index.php');

// Retrieve the issue ID from POST parameters
$id = (int)($_POST['id'] ?? 0);

// Fetch the issue details if it exists and is not already returned
$stmt = $pdo->prepare("
    SELECT issues.*, book_copies.id AS copy_id
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    WHERE issues.id = ? AND issues.status != 'returned'
    LIMIT 1
");
$stmt->execute([$id]);
$issue = $stmt->fetch();

// If no valid issue found, redirect back
if (!$issue) {
    redirect('admin/issues/index.php');
}

try {
    // Begin database transaction
    $pdo->beginTransaction();

    // Set return date and calculate fine
    $return_date = date('Y-m-d');
    $fine = calculate_fine($issue['due_date'], $return_date);

    // Update the issue record with return details
    $updateIssue = $pdo->prepare("
        UPDATE issues
        SET return_date = ?, fine_amount = ?, status = ?
        WHERE id = ?
    ");
    $updateIssue->execute([$return_date, $fine, 'returned', $id]);

    // Update the book copy status to available
    $updateCopy = $pdo->prepare("UPDATE book_copies SET status = 'available' WHERE id = ?");
    $updateCopy->execute([$issue['copy_id']]);

    // Send notification to the user about the return
    $notify = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message)
        VALUES (?, ?, ?)
    ");
    $notify->execute([
        $issue['user_id'],
        'Book Returned',
        'Your returned book has been processed. Fine charged: ₹' . number_format($fine, 2)
    ]);

    // Commit the transaction
    $pdo->commit();
} catch (Exception $e) {
    // Rollback on error
    $pdo->rollBack();
}

// Redirect back to the issues index page
redirect('admin/issues/index.php');