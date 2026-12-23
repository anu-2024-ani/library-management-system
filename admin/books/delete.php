<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../../config/database.php';
// Include authentication functions
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// State-changing action: POST only (with CSRF token)
require_post('admin/books/index.php');

// Retrieve the book ID from the GET parameter and cast to integer
$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {
    // Refuse to delete a book that still has copies on loan or any borrowing history
    $check = $pdo->prepare("
        SELECT COUNT(*) FROM issues
        JOIN book_copies ON book_copies.id = issues.copy_id
        WHERE book_copies.book_id = ?
    ");
    $check->execute([$id]);

    if ((int)$check->fetchColumn() > 0) {
        set_flash('error', 'This book has borrowing history and cannot be deleted.');
    } else {
        $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$id]);
        set_flash('success', 'Book deleted.');
    }
}

// Redirect back to the books index page after deletion
redirect('admin/books/index.php');
