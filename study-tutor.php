<?php
// Include database configuration
require_once __DIR__ . '/config/database.php';
// Include AI configuration constants
require_once __DIR__ . '/config/ai.php';
// Include authentication functions
require_once __DIR__ . '/includes/auth.php';
// Include utility functions
require_once __DIR__ . '/includes/functions.php';
// Include AI-specific functions for replies
require_once __DIR__ . '/includes/ai_functions.php';

// Get current user data
$user = current_user();
// Get topic from POST data, trim whitespace
$topic = trim($_POST['topic'] ?? '');
// Initialize reply and mode used
$reply = '';
$modeUsed = 'offline';

// Handle POST request for topic submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $topic !== '') {
    // If online AI is ready, use it for study plan
    if (ai_is_online_ready()) {
        $prompt = "Create a short, practical study plan for this college topic: {$topic}.
Also suggest any matching library books or digital resources from the provided library context.
Keep it student-friendly and structured.";

        $reply = ai_online_reply($pdo, $user, $prompt);
        $modeUsed = 'online';
    } else {
        // Offline mode: search for relevant books
        $stmt = $pdo->prepare("
            SELECT title, author, course_tag, genre_tag
            FROM books
            WHERE title LIKE ? OR author LIKE ? OR course_tag LIKE ? OR genre_tag LIKE ?
            LIMIT 5
        ");
        $like = "%{$topic}%";
        $stmt->execute([$like, $like, $like, $like]);
        $books = $stmt->fetchAll();

        // Build offline study plan response
        $lines = [];
        $lines[] = "Study plan for {$topic}:";
        $lines[] = "1. Start with the syllabus definition and key terms.";
        $lines[] = "2. Read one core book chapter or library note.";
        $lines[] = "3. Make short revision points.";
        $lines[] = "4. Solve previous questions.";
        $lines[] = "5. Revise again in short sessions.";

        if ($books) {
            $lines[] = "";
            $lines[] = "Relevant books:";
            foreach ($books as $b) {
                $lines[] = "- {$b['title']} by {$b['author']}";
            }
        } else {
            $lines[] = "";
            $lines[] = "No closely matched books were found in the catalog.";
        }

        $reply = implode("\n", $lines);
        $modeUsed = 'offline';
    }
}

// Include header template
include __DIR__ . '/includes/header.php';
?>

<!-- Main page container -->
<div class="page-card">
    <!-- Page title and description -->
    <h1>AI Study Tutor</h1>
    <p class="muted">Get a study plan and related library suggestions for your topic.</p>

    <!-- Topic input form -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <!-- Topic input field -->
        <div class="full-width">
            <label>Topic</label>
            <input type="text" name="topic" value="<?= e($topic) ?>" placeholder="Example: DBMS normalization" required>
        </div>
        <!-- Submit button -->
        <div class="full-width">
            <button type="submit">Generate Study Help</button>
        </div>
    </form>

    <!-- Display reply if available -->
    <?php if ($reply): ?>
        <div class="info-box" style="margin-top:20px;">
            <h3>Study Help (<?= e(ucfirst($modeUsed)) ?> mode)</h3>
            <p><?= nl2br(e($reply)) ?></p>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer template
include __DIR__ . '/includes/footer.php';
?>