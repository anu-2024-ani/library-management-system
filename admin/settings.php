<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
// Ensure the user has the required role (admin or librarian)
require_role(['admin','librarian']);

// Retrieve current library settings from the database
$settings = get_settings($pdo);
$success = '';

// Handle form submission to update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize form input values
    $fine_per_day = (float)($_POST['fine_per_day'] ?? 5);
    $borrow_limit_student = (int)($_POST['borrow_limit_student'] ?? 3);
    $borrow_limit_faculty = (int)($_POST['borrow_limit_faculty'] ?? 5);
    $default_loan_days = (int)($_POST['default_loan_days'] ?? 14);

    // Update the settings in the database
    $stmt = $pdo->prepare("
        UPDATE settings
        SET fine_per_day = ?, borrow_limit_student = ?, borrow_limit_faculty = ?, default_loan_days = ?
        WHERE id = 1
    ");
    $stmt->execute([$fine_per_day, $borrow_limit_student, $borrow_limit_faculty, $default_loan_days]);
    // Refresh settings after update
    $settings = get_settings($pdo);
    $success = 'Settings updated.';
}

// Include the header template
include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <h1>Library Settings</h1>
    <!-- Display success message if settings were updated -->
    <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>

    <!-- Form for updating library settings -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <div><label>Fine Per Day</label><input type="number" step="0.01" name="fine_per_day" value="<?= e($settings['fine_per_day']) ?>"></div>
        <div><label>Student Borrow Limit</label><input type="number" name="borrow_limit_student" value="<?= e($settings['borrow_limit_student']) ?>"></div>
        <div><label>Faculty Borrow Limit</label><input type="number" name="borrow_limit_faculty" value="<?= e($settings['borrow_limit_faculty']) ?>"></div>
        <div><label>Default Loan Days</label><input type="number" name="default_loan_days" value="<?= e($settings['default_loan_days']) ?>"></div>
        <div class="full-width"><button type="submit">Save Settings</button></div>
    </form>
</div>

<?php
// Include the footer template
include __DIR__ . '/../includes/footer.php';
?>