<?php
// Serves an uploaded study resource, but only to logged-in users.
// Files in uploads/ are never linked directly (uploads/.htaccess denies direct access).
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';      // redirects to login when not logged in
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT title, file_path, resource_type FROM digital_resources WHERE id = ?");
$stmt->execute([$id]);
$resource = $stmt->fetch();

// Resolve the path and make sure it stays inside uploads/resources/
$baseDir = realpath(__DIR__ . '/uploads/resources');
$file = $resource ? realpath(__DIR__ . '/' . $resource['file_path']) : false;

if (!$resource || !$baseDir || !$file || strpos($file, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
    http_response_code(404);
    exit('File not found.');
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mime = ($ext === 'pdf') ? 'application/pdf' : 'application/octet-stream';
$downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file));

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
// PDFs open in the browser; everything else is downloaded, never rendered by the site
header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"');
readfile($file);
exit;
