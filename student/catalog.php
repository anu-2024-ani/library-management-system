<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$availability = trim($_GET['availability'] ?? '');
$format = trim($_GET['format'] ?? '');
$language = trim($_GET['language'] ?? '');
$year = trim($_GET['year'] ?? '');
$sort = trim($_GET['sort'] ?? 'title_asc');

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

$sql = "
    SELECT 
        books.*,
        categories.name AS category_name,
        COUNT(book_copies.id) AS total_copies,
        SUM(CASE WHEN book_copies.status = 'available' THEN 1 ELSE 0 END) AS available_copies
    FROM books
    LEFT JOIN categories ON categories.id = books.category_id
    LEFT JOIN book_copies ON book_copies.book_id = books.id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        books.title LIKE ? OR
        books.author LIKE ? OR
        books.isbn LIKE ? OR
        books.course_tag LIKE ? OR
        books.genre_tag LIKE ? OR
        books.publisher LIKE ?
    )";
    $like = "%{$search}%";
    array_push($params, $like, $like, $like, $like, $like, $like);
}

if ($category !== '') {
    $sql .= " AND books.category_id = ?";
    $params[] = $category;
}

if ($format !== '') {
    $sql .= " AND books.format = ?";
    $params[] = $format;
}

if ($language !== '') {
    $sql .= " AND books.language = ?";
    $params[] = $language;
}

if ($year !== '') {
    $sql .= " AND books.published_year = ?";
    $params[] = $year;
}

$sql .= " GROUP BY books.id ";

if ($availability === 'available') {
    $sql .= " HAVING available_copies > 0 ";
} elseif ($availability === 'unavailable') {
    $sql .= " HAVING available_copies < 1 ";
}

switch ($sort) {
    case 'newest':
        $sql .= " ORDER BY books.published_year DESC, books.title ASC";
        break;
    case 'author_asc':
        $sql .= " ORDER BY books.author ASC, books.title ASC";
        break;
    case 'popular':
        $sql .= " ORDER BY books.times_issued DESC, books.title ASC";
        break;
    default:
        $sql .= " ORDER BY books.title ASC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="page-card">
        <h1>Catalog</h1>
        <p class="muted">Search, filter, and explore library resources.</p>

        <form method="GET" class="filter-form">
            <input type="text" name="search" placeholder="Search by title, author, ISBN..." value="<?= e($search) ?>">

            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= ($category == $cat['id']) ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="availability">
                <option value="">All availability</option>
                <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available</option>
                <option value="unavailable" <?= $availability === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
            </select>

            <select name="format">
                <option value="">All formats</option>
                <option value="print" <?= $format === 'print' ? 'selected' : '' ?>>Print</option>
                <option value="pdf" <?= $format === 'pdf' ? 'selected' : '' ?>>PDF</option>
                <option value="audio" <?= $format === 'audio' ? 'selected' : '' ?>>Audio</option>
            </select>

            <select name="language">
                <option value="">All languages</option>
                <option value="english" <?= $language === 'english' ? 'selected' : '' ?>>English</option>
                <option value="hindi" <?= $language === 'hindi' ? 'selected' : '' ?>>Hindi</option>
            </select>

            <select name="sort">
                <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Title A-Z</option>
                <option value="author_asc" <?= $sort === 'author_asc' ? 'selected' : '' ?>>Author A-Z</option>
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
            </select>

            <button type="submit">Apply Filters</button>
        </form>

        <div class="book-grid">
            <?php if ($books): ?>
                <?php foreach ($books as $book): ?>
                    <?php
                        $available = (int)($book['available_copies'] ?? 0);
                        $total = (int)($book['total_copies'] ?? 0);
                    ?>
                    <div class="book-card">
                        <h3><?= e($book['title']) ?></h3>
                        <p><strong>Author:</strong> <?= e($book['author']) ?></p>
                        <p><strong>Category:</strong> <?= e($book['category_name'] ?? '—') ?></p>
                        <p><strong>Format:</strong> <?= e($book['format'] ?? '—') ?></p>
                        <p><strong>Published:</strong> <?= e($book['published_year'] ?? '—') ?></p>
                        <p><strong>Available:</strong> <?= $available ?> / <?= $total ?></p>

                        <div class="book-actions">
                            <a class="btn-small info" href="<?= BASE_URL ?>/student/book-details.php?id=<?= (int)$book['id'] ?>">Details</a>

                            <?php if ($available > 1): ?>
                                <span class="badge-available">Available</span>
                            <?php elseif ($available === 1): ?>
                                <span class="badge-low-stock">Low Stock</span>
                            <?php else: ?>
                                <span class="badge-out-stock">Out of Stock</span>
                                <?= post_action(BASE_URL . '/student/reserve.php', ['book_id' => (int)$book['id']], 'Reserve', 'btn-small reject') ?>
                            <?php endif; ?>

                            <a class="btn-link btn-small" style="margin-top:0;" href="<?= BASE_URL ?>/student/borrow-request.php?book_id=<?= (int)$book['id'] ?>">
                                Borrow Request
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="full-width empty-state-box">
                    <p>No books found matching your criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>