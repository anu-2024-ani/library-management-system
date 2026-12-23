<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Ensure the user has the required role (admin or librarian)
require_role(['admin', 'librarian']);

$success = '';
$error = '';

// Handle form submission for uploading a new digital resource
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize form input data
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $resource_type = trim($_POST['resource_type'] ?? 'pdf');

    // Validate required fields
    if ($title === '' || empty($_FILES['resource_file']['name'])) {
        $error = 'Title and file are required.';
    } else {
        // Define allowed MIME types for each resource type
        $allowed = [
            'pdf' => ['application/pdf'],
            'ppt' => [
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation'
            ],
            'doc' => [
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ],
            'audio' => [
                'audio/mpeg',
                'audio/mp3',
                'audio/wav',
                'audio/x-wav',
                'audio/ogg'
            ],
            'other' => []
        ];

        // Get file MIME type and extension
        $mime = mime_content_type($_FILES['resource_file']['tmp_name']);
        $ext = strtolower(pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION));

        // Never accept executable or browser-renderable files, whatever type was selected
        $blockedExt = ['php','phtml','phar','php3','php4','php5','php7','php8','pht','html','htm','xhtml','js','mjs','svg','exe','bat','cmd','sh','jar','msi','htaccess'];
        if (in_array($ext, $blockedExt, true)) {
            $error = 'This file type is not allowed.';
        }

        // Validate file type against selected resource type
        if ($error !== '') {
            // Blocked file type: keep the error message set above
        } elseif (!isset($allowed[$resource_type]) || ($resource_type !== 'other' && !in_array($mime, $allowed[$resource_type], true))) {
            $error = 'Uploaded file type does not match selected resource type.';
        } else {
            // Define upload directory and create if it doesn't exist
            $uploadDir = __DIR__ . '/../../uploads/resources/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Sanitize filename and add timestamp
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['resource_file']['name']));
            $fileName = time() . '_' . $safeName;
            $target = $uploadDir . $fileName;

            // Move uploaded file to target directory
            if (move_uploaded_file($_FILES['resource_file']['tmp_name'], $target)) {
                // Prepare file path and size for database
                $relativePath = 'uploads/resources/' . $fileName;
                $sizeKB = round($_FILES['resource_file']['size'] / 1024, 2);
                $fileSize = $sizeKB . ' KB';

                // Insert resource details into the database
                $stmt = $pdo->prepare("
                    INSERT INTO digital_resources
                    (title, description, course, subject_name, semester, resource_type, file_path, file_size, uploaded_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $title,
                    $description,
                    $course,
                    $subject_name,
                    $semester,
                    $resource_type,
                    $relativePath,
                    $fileSize,
                    current_user()['id']
                ]);

                $success = 'Resource uploaded successfully.';
            } else {
                $error = 'Upload failed. Please try again.';
            }
        }
    }
}

// Fetch all digital resources from the database, ordered by ID descending
$stmt = $pdo->query("SELECT * FROM digital_resources ORDER BY id DESC");
$resources = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Digital Resources</h1>
            <p class="muted">Upload PDFs, notes, PPTs, DOCs, and audio study materials.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Form for uploading a new digital resource -->
    <form method="POST" enctype="multipart/form-data" class="grid-form">
<?= csrf_field() ?>
        <div class="full-width">
            <label>Title</label>
            <input type="text" name="title" required>
        </div>

        <div>
            <label>Course</label>
            <input type="text" name="course" placeholder="e.g. BCA / MCA / DBMS">
        </div>

        <div>
            <label>Subject</label>
            <input type="text" name="subject_name" placeholder="e.g. Database Management Systems">
        </div>

        <div>
            <label>Semester</label>
            <input type="text" name="semester" placeholder="e.g. 4th Semester">
        </div>

        <div>
            <label>Resource Type</label>
            <select name="resource_type" required>
                <option value="pdf">PDF</option>
                <option value="ppt">PPT</option>
                <option value="doc">DOC</option>
                <option value="audio">Audio</option>
                <option value="other">Other</option>
            </select>
        </div>

        <div>
            <label>Choose File</label>
            <input type="file" name="resource_file" required>
        </div>

        <div class="full-width">
            <label>Description</label>
            <textarea name="description" rows="4" placeholder="Short description of the uploaded material"></textarea>
        </div>

        <div class="full-width">
            <button type="submit">Upload Resource</button>
        </div>
    </form>

    <!-- Table displaying uploaded digital resources -->
    <table class="table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Type</th>
                <th>Course</th>
                <th>Subject</th>
                <th>Semester</th>
                <th>Size</th>
                <th>Open</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($resources as $resource): ?>
                <tr>
                    <td><?= e($resource['title']) ?></td>
                    <td><?= e(strtoupper($resource['resource_type'])) ?></td>
                    <td><?= e($resource['course'] ?: '—') ?></td>
                    <td><?= e($resource['subject_name'] ?: '—') ?></td>
                    <td><?= e($resource['semester'] ?: '—') ?></td>
                    <td><?= e($resource['file_size'] ?: '—') ?></td>
                    <td>
                        <a class="btn-link" target="_blank" href="<?= BASE_URL ?>/download.php?id=<?= (int)$resource['id'] ?>">Open</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Display empty state if no resources are uploaded -->
    <?php if (!$resources): ?>
        <div class="empty-state-box">No resources uploaded yet.</div>
    <?php endif; ?>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>