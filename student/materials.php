<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role(['student']);

$q = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? '');
$course = trim($_GET['course'] ?? '');

$sql = "SELECT * FROM digital_resources WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND (title LIKE ? OR subject_name LIKE ? OR description LIKE ?)";
    $like = "%{$q}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($type !== '') {
    $sql .= " AND resource_type = ?";
    $params[] = $type;
}

if ($course !== '') {
    $sql .= " AND course LIKE ?";
    $params[] = "%{$course}%";
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-card">
    <div class="page-head">
        <div>
            <h1>Study Materials</h1>
            <p class="muted">Browse library PDFs, notes, presentations, documents, and audio resources.</p>
        </div>
    </div>

    <form method="GET" class="filter-form">
        <input type="text" name="q" placeholder="Search by title, subject, or keyword" value="<?= e($q) ?>">
        <select name="type">
            <option value="">All Types</option>
            <option value="pdf" <?= $type === 'pdf' ? 'selected' : '' ?>>PDF</option>
            <option value="ppt" <?= $type === 'ppt' ? 'selected' : '' ?>>PPT</option>
            <option value="doc" <?= $type === 'doc' ? 'selected' : '' ?>>DOC</option>
            <option value="audio" <?= $type === 'audio' ? 'selected' : '' ?>>Audio</option>
            <option value="other" <?= $type === 'other' ? 'selected' : '' ?>>Other</option>
        </select>
        <input type="text" name="course" placeholder="Course or department" value="<?= e($course) ?>">
        <button type="submit">Filter</button>
    </form>

    <div class="book-grid">
        <?php foreach ($resources as $resource): ?>
            <div class="book-card">
                <h3><?= e($resource['title']) ?></h3>
                <p><strong>Type:</strong> <?= e(strtoupper($resource['resource_type'])) ?></p>
                <p><strong>Course:</strong> <?= e($resource['course'] ?: '—') ?></p>
                <p><strong>Subject:</strong> <?= e($resource['subject_name'] ?: '—') ?></p>
                <p><strong>Semester:</strong> <?= e($resource['semester'] ?: '—') ?></p>
                <p><strong>Size:</strong> <?= e($resource['file_size'] ?: '—') ?></p>
                <p><?= e($resource['description'] ?: 'No description provided.') ?></p>

                <div class="book-actions">
                    <a class="btn-link" href="<?= BASE_URL ?>/download.php?id=<?= (int)$resource['id'] ?>" target="_blank">Open</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!$resources): ?>
        <div class="empty-state-box">No study materials found. Try a different search or filter.</div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>