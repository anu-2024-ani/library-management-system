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

// Handle POST request for contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and trim form inputs
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validate required fields
    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        $error = 'Please fill in all required fields.';
    // Validate email format
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Get user ID if logged in
        $user_id = $user['id'] ?? null;

        // Insert message into database
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (user_id, name, email, subject, message)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $name, $email, $subject, $message]);

        // Set success message and clear POST data
        $success = 'Your message has been submitted successfully.';
        $_POST = [];
    }
}

// Include header template
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page title and description -->
    <h1>Contact Us</h1>
    <p class="muted">You can reach the library team for help, information, or support.</p>

    <!-- Grid layout for contact info and form -->
    <div class="info-grid">
        <!-- Library contact details section -->
        <div class="info-box">
            <h3>Library Contact Details</h3>
            <p><strong>Email:</strong> libraryhub@smit.edu.in</p>
            <p><strong>Phone:</strong> +91 98765 43210</p>
            <p><strong>Address:</strong> Central Library,Smit, Majitar, Sikkim</p>
            <p><strong>Hours:</strong> Mon–Sat, 9:00 AM – 12:00PM</p>
        </div>

        <!-- Contact form section -->
        <div class="info-box">
            <h3>Send a Message</h3>

            <!-- Display success message if set -->
            <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
            <!-- Display error message if set -->
            <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

            <!-- Contact form -->
            <form method="POST" class="grid-form">
<?= csrf_field() ?>
                <!-- Name input, pre-filled if user logged in -->
                <div class="full-width">
                    <label for="name">Name</label>
                    <input id="name" type="text" name="name" value="<?= e($user['full_name'] ?? $_POST['name'] ?? '') ?>" required>
                </div>

                <!-- Email input, pre-filled if user logged in -->
                <div class="full-width">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="<?= e($user['email'] ?? $_POST['email'] ?? '') ?>" required>
                </div>

                <!-- Subject input -->
                <div class="full-width">
                    <label for="subject">Subject</label>
                    <input id="subject" type="text" name="subject" value="<?= e($_POST['subject'] ?? '') ?>" required>
                </div>

                <!-- Message textarea -->
                <div class="full-width">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="5" required><?= e($_POST['message'] ?? '') ?></textarea>
                </div>

                <!-- Submit button -->
                <div class="full-width">
                    <button type="submit">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Include footer template
include __DIR__ . '/includes/footer.php';
?>