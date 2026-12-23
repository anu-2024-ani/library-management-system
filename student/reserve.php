<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();
require_post('student/catalog.php');
$book_id = (int)($_POST['book_id'] ?? 0);

if ($book_id > 0) {
    $check = $pdo->prepare("
        SELECT id FROM reservations
        WHERE book_id = ? AND user_id = ? AND status IN ('pending','approved')
        LIMIT 1
    ");
    $check->execute([$book_id, $user['id']]);

    if (!$check->fetch()) {
        $insert = $pdo->prepare("
            INSERT INTO reservations (book_id, user_id, status)
            VALUES (?, ?, 'pending')
        ");
        $insert->execute([$book_id, $user['id']]);

        $notify = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message)
            VALUES (?, ?, ?)
        ");
        $notify->execute([
            $user['id'],
            'Reservation Requested',
            'Your reservation request has been submitted.'
        ]);
    }
}

redirect('student/catalog.php');