<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
// Ensure the user has the required role (admin or librarian)
require_role(['admin','librarian']);
require_post('admin/reservations/index.php');

// Retrieve the reservation ID and status from GET parameters
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

// If ID is valid and status is 'fulfilled' or 'cancelled', update the reservation
if ($id > 0 && in_array($status, ['fulfilled','cancelled'], true)) {
    $stmt = $pdo->prepare("UPDATE reservations SET status = ?, fulfilled_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $id]);

    // Fetch the user_id and book_id for notification
    $stmt2 = $pdo->prepare("SELECT user_id, book_id FROM reservations WHERE id = ?");
    $stmt2->execute([$id]);
    $res = $stmt2->fetch();

    // If reservation found, add a notification to the user
    if ($res) {
        add_notification($pdo, $res['user_id'], 'Reservation update', 'Your reservation has been marked as ' . $status . '.', 'reservation');
    }
}

// Redirect back to the reservations index page
redirect('admin/reservations/index.php');