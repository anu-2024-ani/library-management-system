<?php

// Function to escape HTML for security
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// Function to redirect to a path
if (!function_exists('redirect')) {
    function redirect($path) {
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
        exit;
    }
}

// Function to get current user from session
if (!function_exists('current_user')) {
    function current_user() {
        return $_SESSION['user'] ?? null;
    }
}

// Function to check if user is logged in
if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user']);
    }
}

// Function to check if user has one of the specified roles
if (!function_exists('has_role')) {
    function has_role($roles) {
        $user = current_user();
        if (!$user) return false;
        $roles = (array)$roles;
        return in_array($user['role'], $roles, true);
    }
}

// Function to require login, redirect if not logged in
if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            redirect('auth/login.php');
        }
    }
}

// Function to require specific role, redirect if not
if (!function_exists('require_role')) {
    function require_role($roles) {
        require_login();
        if (!has_role($roles)) {
            redirect('index.php');
        }
    }
}

// Function to get library settings, insert defaults if not exist
if (!function_exists('get_settings')) {
    function get_settings($pdo) {
        $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        $settings = $stmt->fetch();
        if (!$settings) {
            $pdo->exec("INSERT INTO settings (id, fine_per_day, borrow_limit_student, borrow_limit_faculty, default_loan_days) VALUES (1,5,3,5,14)");
            $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
            $settings = $stmt->fetch();
        }
        return $settings;
    }
}

// Function to calculate fine based on due date
if (!function_exists('calculate_fine')) {
    function calculate_fine($due_date, $returned_date = null, $fine_per_day = null) {
        // Default to the fine rate configured by the admin in Settings
        if ($fine_per_day === null) {
            global $pdo;
            static $rate = null;
            if ($rate === null) {
                $rate = isset($pdo) ? (float)get_settings($pdo)['fine_per_day'] : 5.0;
            }
            $fine_per_day = $rate;
        }
        $today = $returned_date ? new DateTime($returned_date) : new DateTime();
        $due = new DateTime($due_date);
        if ($today <= $due) return 0.0;
        $days = $due->diff($today)->days;
        return $days * (float)$fine_per_day;
    }
}

// Function to ensure user preferences exist
if (!function_exists('ensure_user_preferences')) {
    function ensure_user_preferences($pdo, $user_id) {
        $stmt = $pdo->prepare("SELECT id FROM user_preferences WHERE user_id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        if (!$stmt->fetch()) {
            $insert = $pdo->prepare("INSERT INTO user_preferences (user_id) VALUES (?)");
            $insert->execute([$user_id]);
        }
    }
}

// Function to get user preferences
if (!function_exists('get_user_preferences')) {
    function get_user_preferences($pdo, $user_id) {
        ensure_user_preferences($pdo, $user_id);
        $stmt = $pdo->prepare("SELECT * FROM user_preferences WHERE user_id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    }
}

// Function to add a notification for user
if (!function_exists('add_notification')) {
    function add_notification($pdo, $user_id, $title, $message, $type = 'info') {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $title, $message, $type]);
    }
}

// Function to get available copies of a book
if (!function_exists('book_available_copies')) {
    function book_available_copies($pdo, $book_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'available'");
        $stmt->execute([$book_id]);
        return (int)$stmt->fetchColumn();
    }
}

// Function to get reservation queue position
if (!function_exists('reservation_queue_position')) {
    function reservation_queue_position($pdo, $book_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'pending'");
        $stmt->execute([$book_id]);
        return ((int)$stmt->fetchColumn()) + 1;
    }
}


// ---------------------------------------------------------------- CSRF protection
// Returns the per-session CSRF token, creating it on first use
if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

// Hidden input to place inside every POST form
if (!function_exists('csrf_field')) {
    function csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

// True when the request carries a valid token (form field or X-CSRF-Token header for AJAX)
if (!function_exists('csrf_valid')) {
    function csrf_valid() {
        $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
    }
}

// Stops the request with HTTP 419 when a POST arrives without a valid token
if (!function_exists('csrf_enforce')) {
    function csrf_enforce() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !csrf_valid()) {
            http_response_code(419);
            header('Content-Type: text/plain; charset=utf-8');
            die('Security check failed (invalid or missing CSRF token). Go back, refresh the page and try again.');
        }
    }
}

// Renders a one-button POST form, used instead of state-changing GET links
if (!function_exists('post_action')) {
    function post_action($url, array $params, $label, $class = 'btn-small', $confirm = null) {
        $html = '<form method="POST" action="' . e($url) . '" class="inline-form"'
              . ($confirm ? ' onsubmit="return confirm(\'' . e(addslashes($confirm)) . '\')"' : '') . '>';
        $html .= csrf_field();
        foreach ($params as $name => $value) {
            $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
        }
        return $html . '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
    }
}

// Rejects the request unless it is a POST (used by action endpoints)
if (!function_exists('require_post')) {
    function require_post($redirectTo) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect($redirectTo);
        }
    }
}


// ---------------------------------------------------------------- login throttling
if (!function_exists('login_is_locked')) {
    // Locked after 5 failures for this username+IP, or 20 failures from this IP, within 15 minutes
    function login_is_locked($pdo, $login, $ip) {
        $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");
        $byUser = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE username = ? AND ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)");
        $byUser->execute([$login, $ip]);
        if ((int)$byUser->fetchColumn() >= 5) return true;
        $byIp = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)");
        $byIp->execute([$ip]);
        return (int)$byIp->fetchColumn() >= 20;
    }
}
if (!function_exists('login_record_failure')) {
    function login_record_failure($pdo, $login, $ip) {
        $pdo->prepare("INSERT INTO login_attempts (username, ip) VALUES (?, ?)")->execute([mb_substr($login, 0, 150), $ip]);
    }
}
if (!function_exists('login_clear_failures')) {
    function login_clear_failures($pdo, $login, $ip) {
        $pdo->prepare("DELETE FROM login_attempts WHERE username = ? AND ip = ?")->execute([$login, $ip]);
    }
}


// ---------------------------------------------------------------- inventory
// Adds $count physical copies of a book and returns how many were created.
// Accession numbers look like ACC-007-3 (book id, running copy number) and are always unique.
if (!function_exists('add_book_copies')) {
    function add_book_copies($pdo, $book_id, $count, $shelf = null) {
        $book_id = (int)$book_id;
        $count = max(0, min(50, (int)$count));
        $existing = $pdo->prepare("SELECT COUNT(*) FROM book_copies WHERE book_id = ?");
        $existing->execute([$book_id]);
        $seq = (int)$existing->fetchColumn();

        $exists = $pdo->prepare("SELECT 1 FROM book_copies WHERE accession_no = ? LIMIT 1");
        $insert = $pdo->prepare("INSERT INTO book_copies (book_id, accession_no, shelf_location) VALUES (?, ?, ?)");
        $created = 0;
        while ($created < $count) {
            $seq++;
            $accession = sprintf('ACC-%03d-%d', $book_id, $seq);
            $exists->execute([$accession]);
            if ($exists->fetchColumn()) continue;   // number already taken, try the next one
            $insert->execute([$book_id, $accession, $shelf !== '' ? $shelf : null]);
            $created++;
        }
        return $created;
    }
}
