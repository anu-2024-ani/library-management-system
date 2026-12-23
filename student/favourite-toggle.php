<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();
require_post('student/catalog.php');
$book_id = (int)($_POST['book_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($book_id > 0) {
    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT IGNORE INTO favourites (user_id, book_id) VALUES (?, ?)");
        $stmt->execute([$user['id'], $book_id]);
    } elseif ($action === 'remove') {
        $stmt = $pdo->prepare("DELETE FROM favourites WHERE user_id = ? AND book_id = ?");
        $stmt->execute([$user['id'], $book_id]);
    }
}

redirect('student/book-details.php?id=' . $book_id);