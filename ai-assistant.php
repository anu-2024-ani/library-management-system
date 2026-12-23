<?php
// Include database configuration
require_once __DIR__ . '/config/database.php';
// Include AI configuration constants
require_once __DIR__ . '/config/ai.php';
// Include authentication functions
require_once __DIR__ . '/includes/auth.php';
// Include utility functions
require_once __DIR__ . '/includes/functions.php';
// Include AI-specific functions for replies and chat saving
require_once __DIR__ . '/includes/ai_functions.php';

// Get current user data
$user = current_user();
// Get message from POST data, trim whitespace
$message = trim($_POST['message'] ?? '');
// Get preferred mode from POST, default to AI_MODE_DEFAULT
$preferredMode = $_POST['mode'] ?? AI_MODE_DEFAULT;
// Initialize reply and mode used
$reply = '';
$modeUsed = 'offline';

// Handle POST request for message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $message !== '') {
    // If online mode is preferred and available, use online AI
    if ($preferredMode === 'online' && ai_is_online_ready()) {
        $reply = ai_online_reply($pdo, $user, $message);
        $modeUsed = 'online';
    } else {
        // Otherwise, use offline FAQ reply
        $reply = ai_offline_faq_reply($pdo, $user, $message);
        $modeUsed = 'offline';
    }

    // Save the chat to history
    ai_save_chat($pdo, $user['id'] ?? null, $modeUsed, $message, $reply);
}

// Fetch recent chat history for logged-in user
$history = [];
if ($user) {
    $stmt = $pdo->prepare("SELECT * FROM chatbot_history WHERE user_id = ? ORDER BY id DESC LIMIT 10");
    $stmt->execute([$user['id']]);
    $history = $stmt->fetchAll();
}

// Include header template
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page header with title and description -->
    <div class="page-head">
        <div>
            <h1>Library Assistant</h1>
            <p class="muted">Use offline FAQ mode for fast local answers, or online AI mode for richer help.</p>
        </div>
    </div>

    <!-- Form for submitting questions -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <!-- Message input field -->
        <div class="full-width">
            <label>Your Question</label>
            <input type="text" name="message" value="<?= e($message) ?>" placeholder="Try: search dbms, my books, fine policy, show pdf resources" required>
        </div>

        <!-- Mode selection dropdown -->
        <div>
            <label>Assistant Mode</label>
            <select name="mode">
                <option value="offline" <?= $preferredMode === 'offline' ? 'selected' : '' ?>>Offline FAQ (fast/local)</option>
                <option value="online" <?= $preferredMode === 'online' ? 'selected' : '' ?>>Online AI (API)</option>
            </select>
        </div>

        <!-- Status display for online availability -->
        <div>
            <label>Status</label>
            <input type="text" value="<?= ai_is_online_ready() ? 'Online API ready' : 'Offline only' ?>" disabled>
        </div>

        <!-- Submit button -->
        <div class="full-width">
            <button type="submit">Ask Assistant</button>
        </div>
    </form>

    <!-- Display reply if available -->
    <?php if ($reply): ?>
        <div class="info-box" style="margin-top:20px;">
            <h3>Reply (<?= e(ucfirst($modeUsed)) ?> mode)</h3>
            <p><?= nl2br(e($reply)) ?></p>
        </div>
    <?php endif; ?>

    <!-- Display chat history if available -->
    <?php if ($history): ?>
        <div class="page-card" style="margin-top:20px;">
            <h3>Recent Conversations</h3>
            <div class="notification-list">
                <?php foreach ($history as $chat): ?>
                    <!-- Individual chat item -->
                    <div class="notification-item">
                        <p><strong>You:</strong> <?= e($chat['user_message']) ?></p>
                        <p><strong>Assistant:</strong> <?= e($chat['bot_reply']) ?></p>
                        <small><?= e($chat['created_at']) ?> · <?= e($chat['mode_used']) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer template
include __DIR__ . '/includes/footer.php';
?>