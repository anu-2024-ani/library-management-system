<?php
// Include database configuration
require_once __DIR__ . '/config/database.php';
// Include authentication functions
require_once __DIR__ . '/includes/auth.php';
// Include utility functions
require_once __DIR__ . '/includes/functions.php';

// Get current user data
$user = current_user();
// Initialize success message
$success = '';

// Fetch user preferences from database
$stmt = $pdo->prepare("SELECT * FROM user_preferences WHERE user_id = ? LIMIT 1");
$stmt->execute([$user['id']]);
$prefs = $stmt->fetch();

// If no preferences exist, insert default row
if (!$prefs) {
    $insert = $pdo->prepare("
        INSERT INTO user_preferences (user_id)
        VALUES (?)
    ");
    $insert->execute([$user['id']]);

    // Re-fetch preferences
    $stmt->execute([$user['id']]);
    $prefs = $stmt->fetch();
}

// Handle POST request for preference updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form inputs
    $preferred_dashboard = $_POST['preferred_dashboard'] ?? 'default';
    $theme_preference = $_POST['theme_preference'] ?? 'system';
    $compact_mode = isset($_POST['compact_mode']) ? 1 : 0;
    $large_text = isset($_POST['large_text']) ? 1 : 0;

    // Update preferences in database
    $update = $pdo->prepare("
        UPDATE user_preferences
        SET preferred_dashboard = ?, theme_preference = ?, compact_mode = ?, large_text = ?
        WHERE user_id = ?
    ");
    $update->execute([
        $preferred_dashboard,
        $theme_preference,
        $compact_mode,
        $large_text,
        $user['id']
    ]);

    // Set success message and re-fetch preferences
    $success = 'Preferences updated successfully.';
    $stmt->execute([$user['id']]);
    $prefs = $stmt->fetch();
}

// Include header template
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page title and description -->
    <h1>Personalize</h1>
    <p class="muted">Adjust your dashboard and reading experience.</p>

    <!-- Display success message if set -->
    <?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>

    <!-- Preferences form -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <!-- Preferred dashboard dropdown -->
        <div class="full-width">
            <label for="preferred_dashboard">Preferred landing page</label>
            <select id="preferred_dashboard" name="preferred_dashboard">
                <option value="default" <?= $prefs['preferred_dashboard'] === 'default' ? 'selected' : '' ?>>Default Dashboard</option>
                <option value="catalog" <?= $prefs['preferred_dashboard'] === 'catalog' ? 'selected' : '' ?>>Catalog</option>
                <option value="my-books" <?= $prefs['preferred_dashboard'] === 'my-books' ? 'selected' : '' ?>>My Books</option>
                <option value="notifications" <?= $prefs['preferred_dashboard'] === 'notifications' ? 'selected' : '' ?>>Notifications</option>
            </select>
        </div>

        <!-- Theme preference dropdown -->
        <div class="full-width">
            <label for="theme_preference">Theme preference</label>
            <select id="theme_preference" name="theme_preference">
                <option value="system" <?= $prefs['theme_preference'] === 'system' ? 'selected' : '' ?>>Use system setting</option>
                <option value="light" <?= $prefs['theme_preference'] === 'light' ? 'selected' : '' ?>>Light</option>
                <option value="dark" <?= $prefs['theme_preference'] === 'dark' ? 'selected' : '' ?>>Dark</option>
            </select>
        </div>

        <!-- Compact mode checkbox -->
        <div class="full-width checkbox-row">
            <label>
                <input type="checkbox" name="compact_mode" value="1" <?= $prefs['compact_mode'] ? 'checked' : '' ?>>
                Use compact layout
            </label>
        </div>

        <!-- Large text checkbox -->
        <div class="full-width checkbox-row">
            <label>
                <input type="checkbox" name="large_text" value="1" <?= $prefs['large_text'] ? 'checked' : '' ?>>
                Use larger text
            </label>
        </div>

        <!-- Submit button -->
        <div class="full-width">
            <button type="submit">Save Preferences</button>
        </div>
    </form>
</div>

<?php
// Include footer template
include __DIR__ . '/includes/footer.php';
?>