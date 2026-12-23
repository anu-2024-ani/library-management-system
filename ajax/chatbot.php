<?php
// Set response headers for JSON output and UTF-8 encoding
header('Content-Type: application/json; charset=utf-8');

// Disable error display for production
ini_set('display_errors', 0);

// Enable all error reporting for debugging
error_reporting(E_ALL);

// Start output buffering to capture any unwanted output
ob_start();

// Include database configuration
require_once __DIR__ . '/../config/database.php';
// Include AI configuration
require_once __DIR__ . '/../config/ai.php';
// Include AI utility functions
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ai_functions.php';

// Try block to handle the main logic
try {
    // Get the current user from session, or null if not logged in
    $user = $_SESSION['user'] ?? null;
    // Reject cross-site requests: the page JavaScript sends the session's CSRF token
    if (!csrf_valid()) {
        http_response_code(419);
        echo json_encode(['ok' => false, 'reply' => 'Security check failed. Please refresh the page.', 'mode' => 'offline', 'error' => 'csrf']);
        exit;
    }
    // Get the message from POST data, trimmed
    $message = trim($_POST['message'] ?? '');
    // Get the mode from POST data, default to AI_MODE_DEFAULT
    $mode = trim($_POST['mode'] ?? AI_MODE_DEFAULT);

    // Check if the message is empty
    if ($message === '') {
        // Clean output buffer
        ob_clean();
        // Return JSON error response
        echo json_encode([
            'ok' => false,
            'reply' => 'Please type a message.',
            'mode' => 'offline',
            'error' => 'Empty message'
        ]);
        exit;
    }

    // If mode is online, get AI online reply
    if ($mode === 'online') {
        $result = ai_online_reply($pdo, $user, $message);
    } else {
        // Otherwise, get offline FAQ reply
        $result = [
            'ok' => true,
            'reply' => ai_offline_faq_reply($pdo, $user, $message),
            'mode' => 'offline',
            'error' => null
        ];
    }

    // Save the chat interaction to database
    ai_save_chat($pdo, $user['id'] ?? null, $result['mode'], $message, $result['reply']);

    // Clean output buffer
    ob_clean();
    // Return the result as JSON
    echo json_encode($result);
    exit;
} catch (Throwable $e) {
    // Clean output buffer on error
    ob_clean();
    // Return JSON error response
    echo json_encode([
        'ok' => false,
        'reply' => 'The assistant is currently unavailable.',
        'mode' => 'offline',
        'error' => $e->getMessage()
    ]);
    exit;
}