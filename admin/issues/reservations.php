<?php
// Include database configuration for PDO connection
require_once __DIR__ . '/../../config/database.php';
// Include authentication functions
require_once __DIR__ . '/../../includes/auth.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Query to fetch all reservations with associated user and book details
$stmt = $pdo->query("
    SELECT reservations.*, users.full_name AS student_name, books.title AS book_title
    FROM reservations
    JOIN users ON users.id = reservations.user_id
    JOIN books ON books.id = reservations.book_id
    ORDER BY reservations.id DESC
");
$reservations = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <h1>Reservations</h1>
    <p class="muted">View reservation requests.</p>

    <!-- Table displaying reservation requests with details -->
    <table class="table">
        <thead>
            <tr>
                <th>Student</th>
                <th>Book</th>
                <th>Status</th>
                <th>Reserved At</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($reservations): ?>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><?= e($reservation['student_name']) ?></td>
                        <td><?= e($reservation['book_title']) ?></td>
                        <td><?= e($reservation['status']) ?></td>
                        <td><?= e($reservation['reserved_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4">No reservations found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>