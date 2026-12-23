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
require_post('admin/dashboard.php');

// Query for books due tomorrow
$dueTomorrowStmt = $pdo->query("
    SELECT issues.id, issues.user_id, issues.due_date, books.title
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    WHERE issues.status = 'issued'
      AND issues.due_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
");

$dueTomorrowBooks = $dueTomorrowStmt->fetchAll();

// Loop through due tomorrow books and send notifications if not already sent
foreach ($dueTomorrowBooks as $row) {
    // Check if a similar notification already exists
    $check = $pdo->prepare("
        SELECT id FROM notifications
        WHERE user_id = ?
          AND title = 'Due Tomorrow Reminder'
          AND message LIKE ?
        LIMIT 1
    ");
    $check->execute([$row['user_id'], '%' . $row['title'] . '%']);

    // If no existing notification, insert a new one
    if (!$check->fetch()) {
        $insert = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message)
            VALUES (?, ?, ?)
        ");
        $insert->execute([
            $row['user_id'],
            'Due Tomorrow Reminder',
            'Your book "' . $row['title'] . '" is due tomorrow (' . $row['due_date'] . ').'
        ]);
    }
}

// Query for overdue books
$overdueStmt = $pdo->query("
    SELECT issues.id, issues.user_id, issues.due_date, books.title
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    JOIN books ON books.id = book_copies.book_id
    WHERE issues.status = 'issued'
      AND issues.due_date < CURDATE()
");

$overdueBooks = $overdueStmt->fetchAll();

// Loop through overdue books and send notifications if not already sent
foreach ($overdueBooks as $row) {
    // Calculate the fine for the overdue book
    $fine = calculate_fine($row['due_date']);

    // Check if a similar notification already exists
    $check = $pdo->prepare("
        SELECT id FROM notifications
        WHERE user_id = ?
          AND title = 'Overdue Alert'
          AND message LIKE ?
        LIMIT 1
    ");
    $check->execute([$row['user_id'], '%' . $row['title'] . '%']);

    // If no existing notification, insert a new one
    if (!$check->fetch()) {
        $insert = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message)
            VALUES (?, ?, ?)
        ");
        $insert->execute([
            $row['user_id'],
            'Overdue Alert',
            'Your book "' . $row['title'] . '" is overdue. Current fine: ₹' . number_format($fine, 2)
        ]);
    }
}

// Redirect back to the admin dashboard
redirect('admin/dashboard.php');