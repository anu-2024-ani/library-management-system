<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();
require_post('student/my-books.php');
$issue_id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT issues.*, book_copies.book_id
    FROM issues
    JOIN book_copies ON book_copies.id = issues.copy_id
    WHERE issues.id = ? AND issues.user_id = ? AND issues.status = 'issued'
    LIMIT 1
");
$stmt->execute([$issue_id, $user['id']]);
$issue = $stmt->fetch();

if (!$issue) {
    redirect('student/my-books.php');
}

$today = new DateTime();
$due = new DateTime($issue['due_date']);

if ($today > $due) {
    redirect('student/my-books.php');
}

if ((int)$issue['renewal_count'] >= 2) {
    redirect('student/my-books.php');
}

$reservationCheck = $pdo->prepare("
    SELECT id FROM reservations
    WHERE book_id = ? AND user_id != ? AND status IN ('pending', 'approved')
    LIMIT 1
");
$reservationCheck->execute([$issue['book_id'], $user['id']]);

if ($reservationCheck->fetch()) {
    redirect('student/my-books.php');
}

$new_due_date = date('Y-m-d', strtotime($issue['due_date'] . ' +7 days'));

$update = $pdo->prepare("
    UPDATE issues
    SET due_date = ?, renewal_count = renewal_count + 1
    WHERE id = ?
");
$update->execute([$new_due_date, $issue_id]);

$notify = $pdo->prepare("
    INSERT INTO notifications (user_id, title, message)
    VALUES (?, ?, ?)
");
$notify->execute([
    $user['id'],
    'Book Renewed',
    'Your loan has been renewed successfully. New due date: ' . $new_due_date
]);

redirect('student/my-books.php');