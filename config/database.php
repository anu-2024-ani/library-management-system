<?php
// Include the main configuration file
require_once __DIR__ . '/config.php';

// Database connection parameters (override via config/local.php or environment variables)
$host   = cfg('DB_HOST', 'localhost');
$dbname = cfg('DB_NAME', 'library_v2');
$user   = cfg('DB_USER', 'root');
$pass   = cfg('DB_PASS', '');

// Attempt to create a PDO connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    // Set error mode to exception for better error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Terminate script if connection fails
    die('Database connection failed: ' . $e->getMessage());
}
