<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
// Ensure the user has the required role (admin or librarian)
require_role(['admin','librarian']);

// Query to get the most issued books (trending)
$trending = $pdo->query("
    SELECT b.title, COUNT(*) AS total
    FROM issues ib
    JOIN book_copies bc ON bc.id = ib.copy_id
    JOIN books b ON b.id = bc.book_id
    GROUP BY b.id, b.title
    ORDER BY total DESC
    LIMIT 5
")->fetchAll();

// Query to get the most active users based on issued books
$activeUsers = $pdo->query("
    SELECT u.full_name, COUNT(*) AS total
    FROM issues ib
    JOIN users u ON u.id = ib.user_id
    GROUP BY u.id, u.full_name
    ORDER BY total DESC
    LIMIT 5
")->fetchAll();

// Query to get the busiest days based on issue dates
$busyDays = $pdo->query("
    SELECT DATE(issue_date) AS day, COUNT(*) AS total
    FROM issues
    GROUP BY DATE(issue_date)
    ORDER BY day DESC
    LIMIT 10
")->fetchAll();

// Include the header template
include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>Reports & Analytics</h1>

    <!-- Section for most issued books -->
    <h3>Most Issued Books</h3>
    <table class="table">
        <thead><tr><th>Book</th><th>Total Issues</th></tr></thead>
        <tbody><?php foreach ($trending as $t): ?><tr><td><?= e($t['title']) ?></td><td><?= e($t['total']) ?></td></tr><?php endforeach; ?></tbody>
    </table>

    <!-- Section for most active users -->
    <h3 style="margin-top:24px;">Most Active Users</h3>
    <table class="table">
        <thead><tr><th>User</th><th>Total Transactions</th></tr></thead>
        <tbody><?php foreach ($activeUsers as $u): ?><tr><td><?= e($u['full_name']) ?></td><td><?= e($u['total']) ?></td></tr><?php endforeach; ?></tbody>
    </table>

    <!-- Section for busiest periods -->
    <h3 style="margin-top:24px;">Busy Periods</h3>
    <table class="table">
        <thead><tr><th>Date</th><th>Issues</th></tr></thead>
        <tbody><?php foreach ($busyDays as $d): ?><tr><td><?= e($d['day']) ?></td><td><?= e($d['total']) ?></td></tr><?php endforeach; ?></tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../includes/footer.php';
?>