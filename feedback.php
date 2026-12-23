<?php
// Include database configuration
require_once __DIR__ . '/config/database.php';
// Include authentication functions
require_once __DIR__ . '/includes/auth.php';
// Include utility functions
require_once __DIR__ . '/includes/functions.php';

// Get current user data
$user = current_user();
// Initialize success and error messages
$success = '';
$error = '';

// Handle POST request for feedback form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and trim form inputs
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $message = trim($_POST['message'] ?? '');
    // Check if anonymous checkbox is set
    $anonymous = isset($_POST['anonymous']) ? 1 : 0;

    // Validate required fields
    if ($category === '' || $message === '') {
        $error = 'Category and message are required.';
    } else {
        // Get user ID if logged in
        $user_id = $user['id'] ?? null;

        // Handle anonymous submission
        if ($anonymous) {
            $name = null;
            $email = null;
            $user_id = null;
        } else {
            // Validate name and email if not anonymous
            if ($name === '' || $email === '') {
                $error = 'Name and email are required unless you choose anonymous submission.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            }
        }

        // If no errors, insert feedback into database
        if (!$error) {
            $stmt = $pdo->prepare("
                INSERT INTO feedback_messages (user_id, name, email, category, message, is_anonymous)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $name, $email, $category, $message, $anonymous]);
            $success = 'Thank you. Your feedback has been submitted.';
            $_POST = [];
        }
    }
}

// Include header template
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page title and description -->
    <h1>Feedback</h1>
    <p class="muted">Share suggestions, report issues, or send comments about the library system.</p>

    <!-- Display success message if set -->
    <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
    <!-- Display error message if set -->
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <!-- Feedback form -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <!-- Name input, pre-filled if user logged in -->
        <div>
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="<?= e($user['full_name'] ?? $_POST['name'] ?? '') ?>">
        </div>

        <!-- Email input, pre-filled if user logged in -->
        <div>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= e($user['email'] ?? $_POST['email'] ?? '') ?>">
        </div>

        <!-- Category dropdown -->
        <div class="full-width">
            <label for="category">Category</label>
            <select id="category" name="category" required>
                <option value="">Select category</option>
                <option value="bug" <?= (($_POST['category'] ?? '') === 'bug') ? 'selected' : '' ?>>Bug Report</option>
                <option value="suggestion" <?= (($_POST['category'] ?? '') === 'suggestion') ? 'selected' : '' ?>>Suggestion</option>
                <option value="complaint" <?= (($_POST['category'] ?? '') === 'complaint') ? 'selected' : '' ?>>Complaint</option>
                <option value="compliment" <?= (($_POST['category'] ?? '') === 'compliment') ? 'selected' : '' ?>>Compliment</option>
            </select>
        </div>

        <!-- Message textarea -->
        <div class="full-width">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="5" required><?= e($_POST['message'] ?? '') ?></textarea>
        </div>

        <!-- Anonymous checkbox -->
        <div class="full-width checkbox-row">
            <label>
                <input type="checkbox" name="anonymous" value="1" <?= isset($_POST['anonymous']) ? 'checked' : '' ?>>
                Submit anonymously
            </label>
        </div>

        <!-- Submit button -->
        <div class="full-width">
            <button type="submit">Submit Feedback</button>
        </div>
    </form>
</div>

<?php
// Include footer template
include __DIR__ . '/includes/footer.php';
?>