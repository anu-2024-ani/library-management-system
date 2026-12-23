<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();
$book_id = (int)($_GET['book_id'] ?? 0);

if ($book_id <= 0) {
    redirect('student/catalog.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Check if user has reached their borrowing limit (configured in admin Settings)
    $activeCountStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM issues 
        WHERE user_id = ? AND status = 'issued'
    ");
    $activeCountStmt->execute([$user['id']]);
    $activeBooks = (int) $activeCountStmt->fetchColumn();

    $settings = get_settings($pdo);
    $limit = (int)($user['role'] === 'faculty' ? $settings['borrow_limit_faculty'] : $settings['borrow_limit_student']);

    if ($activeBooks >= $limit) {
        $notify = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message)
            VALUES (?, ?, ?)
        ");
        $notify->execute([
            $user['id'],
            'Borrow Request Blocked',
            "You have reached the borrowing limit of {$limit} active books."
        ]);

        redirect('student/my-books.php');
        exit; // Ensure script stops execution after redirect
    }

    // 2. Proceed with request logic
    $message = trim($_POST['message'] ?? '');

    $check = $pdo->prepare("
        SELECT id FROM borrow_requests 
        WHERE user_id = ? AND book_id = ? AND status = 'pending'
        LIMIT 1
    ");
    $check->execute([$user['id'], $book_id]);

    if (!$check->fetch()) {
        $insert = $pdo->prepare("
            INSERT INTO borrow_requests (user_id, book_id, message)
            VALUES (?, ?, ?)
        ");
        $insert->execute([$user['id'], $book_id, $message ?: null]);
    }

    $notify = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message)
        VALUES (?, ?, ?)
    ");
    $notify->execute([
        $user['id'],
        'Borrow Request Submitted',
        'Your borrow request has been submitted. The librarian will review it soon.'
    ]);

    redirect('student/catalog.php');
    exit;
}

$stmt = $pdo->prepare("SELECT title, author FROM books WHERE id = ? LIMIT 1");
$stmt->execute([$book_id]);
$book = $stmt->fetch();

if (!$book) {
    redirect('student/my-requests.php');
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <a href="<?= BASE_URL ?>/student/catalog.php" class="back-link">← Back to Catalog</a>

    <h1>Borrow Request</h1>
    <p class="muted">Request to borrow: <strong><?= e($book['title']) ?></strong> by <?= e($book['author']) ?></p>

    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <div class="full-width">
            <label>Message to Librarian (optional)</label>
            <textarea name="message" rows="4" placeholder="Mention reason, course/subject, or any note for the librarian (optional)"></textarea>
        </div>

        <div class="full-width">
            <button type="submit">Submit Request</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>