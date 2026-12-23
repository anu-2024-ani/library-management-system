<?php
// Start the session to access user data
session_start();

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

// Try block to handle the main logic
try {
    // Get the current user from session, or null if not logged in
    $user = $_SESSION['user'] ?? null;

    // If no user is logged in, return empty history
    if (!$user) {
        ob_clean();
        echo json_encode([
            'ok' => true,
            'items' => []
        ]);
        exit;
    }

    // Prepare query to fetch chatbot history for the user
    $stmt = $pdo->prepare("
        SELECT id, user_message, bot_reply, mode_used, created_at
        FROM chatbot_history
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 20
    ");
    // Execute the query with user ID
    $stmt->execute([$user['id']]);

    // Fetch all rows as associative array
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Reverse the array to show oldest first
    $items = array_reverse($rows);

    // Clean output buffer
    ob_clean();
    // Return the history items as JSON
    echo json_encode([
        'ok' => true,
        'items' => $items
    ]);
    exit;
} catch (Throwable $e) {
    // Clean output buffer on error
    ob_clean();
    // Return JSON error response
    echo json_encode([
        'ok' => false,
        'items' => [],
        'error' => $e->getMessage()
    ]);
    exit;
}