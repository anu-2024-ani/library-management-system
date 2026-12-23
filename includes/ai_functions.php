<?php

// Function to check whether the online (OpenRouter) mode can be used
if (!function_exists('ai_is_online_ready')) {
    function ai_is_online_ready() {
        return defined('OPENROUTER_API_KEY')
            && OPENROUTER_API_KEY !== ''
            && OPENROUTER_API_KEY !== 'PASTE_YOUR_OPENROUTER_KEY_HERE'
            && function_exists('curl_init');
    }
}

// Function to provide offline FAQ-based replies based on keywords in the message
function ai_offline_faq_reply($pdo, $user, $message) {
    // Convert message to lowercase and trim
    $text = strtolower(trim($message));

    // Greeting responses
    if ($text === '' || $text === 'hi' || $text === 'hello' || $text === 'hey') {
        return "Hello! I can help with catalog, books, materials, fines, policies, and navigation.";
    }

    // Catalog and search related
    if (strpos($text, 'catalog') !== false || strpos($text, 'search book') !== false) {
        return "Go to Catalog to browse or search available books.";
    }

    // Issued books related
    if (strpos($text, 'my book') !== false || strpos($text, 'issued') !== false || strpos($text, 'borrowed') !== false) {
        return "Open My Books to see your issued books, due dates, and return status.";
    }

    // History related
    if (strpos($text, 'history') !== false) {
        return "Open History to view your previous borrowing activity.";
    }

    // Materials related
    if (strpos($text, 'material') !== false || strpos($text, 'notes') !== false || strpos($text, 'pdf') !== false) {
        return "Open Materials to access study resources and uploaded learning content.";
    }

    // Fines and overdue related
    if (strpos($text, 'fine') !== false || strpos($text, 'overdue') !== false) {
        return "Check your dashboard and My Books page for overdue items and any fines.";
    }

    // Favourites related
    if (strpos($text, 'favourite') !== false || strpos($text, 'favorite') !== false) {
        return "Open Favourites to view your saved books.";
    }

    // Request book related
    if (strpos($text, 'request') !== false) {
        return "Use Request Book to submit a new book request.";
    }

    // Default response
    return "I can help with catalog, my books, history, materials, fines, favourites, and request book navigation.";
}

// Function to save chatbot interaction to database
function ai_save_chat($pdo, $user_id, $mode, $message, $reply) {
    try {
        // Prepare insert statement for chatbot history
        $stmt = $pdo->prepare("
            INSERT INTO chatbot_history (user_id, mode_used, user_message, bot_reply)
            VALUES (?, ?, ?, ?)
        ");
        // Execute the insert
        $stmt->execute([$user_id, $mode, $message, $reply]);
    } catch (Throwable $e) {
        // Silently handle errors to keep chat functional
    }
}

// Function to get online AI reply using OpenRouter API
function ai_online_reply($pdo, $user, $message) {
    // Check if API key is defined and not placeholder
    if (!defined('OPENROUTER_API_KEY') || !OPENROUTER_API_KEY || OPENROUTER_API_KEY === 'PASTE_YOUR_OPENROUTER_KEY_HERE') {
        return [
            'ok' => false,
            'reply' => 'OpenRouter key is missing or placeholder.',
            'mode' => 'offline',
            'error' => 'Missing OPENROUTER_API_KEY'
        ];
    }

    // Array of models to try in order
    $models = [
        defined('OPENROUTER_MODEL') ? OPENROUTER_MODEL : 'openai/gpt-oss-20b:free',
        'z-ai/glm-4.5-air:free',
        'openai/gpt-oss-120b:free'
    ];

    // Loop through models for fallback
    foreach ($models as $model) {
        // Prepare payload for API request
        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a helpful library assistant for a college Library Management System. Give short and practical answers.'
                ],
                [
                    'role' => 'user',
                    'content' => $message
                ]
            ]
        ];

        // Initialize cURL
        $ch = curl_init(OPENROUTER_API_URL);
        // Set cURL options
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . OPENROUTER_API_KEY,
                'Content-Type: application/json',
                'HTTP-Referer: ' . BASE_URL,
                'X-Title: LibraryMS'
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 45,
        ]);

        // Execute cURL request
        $response = curl_exec($ch);
        // Get HTTP code and error
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // Skip if cURL error
        if ($curlError) {
            continue;
        }

        // Decode JSON response
        $data = json_decode($response, true);

        // Check if successful and has content
        if ($httpCode < 400 && !empty($data['choices'][0]['message']['content'])) {
            return [
                'ok' => true,
                'reply' => $data['choices'][0]['message']['content'],
                'mode' => 'online',
                'error' => null
            ];
        }
    }

    // Fallback to offline if all models fail
    return [
        'ok' => false,
        'reply' => ai_offline_faq_reply($pdo, $user, $message),
        'mode' => 'offline',
        'error' => 'No working online model available.'
    ];
}