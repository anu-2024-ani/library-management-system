<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has the required role (admin or librarian); otherwise, redirect to student dashboard
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Fetch all categories from the database, ordered by name
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$error = '';

// Handle form submission for creating a new book
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize form input data
    $category_id    = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $title          = trim($_POST['title'] ?? '');
    $author         = trim($_POST['author'] ?? '');
    $isbn           = trim($_POST['isbn'] ?? '');
    $publisher      = trim($_POST['publisher'] ?? '');
    $published_year = !empty($_POST['published_year']) ? $_POST['published_year'] : null;
    $edition        = trim($_POST['edition'] ?? '');
    $language       = trim($_POST['language'] ?? 'English');
    $format         = trim($_POST['format'] ?? 'print');  // NEW
    $description    = trim($_POST['description'] ?? '');
    $course_tag     = trim($_POST['course_tag'] ?? '');
    $genre_tag      = trim($_POST['genre_tag'] ?? '');
    $copies         = max(0, min(50, (int)($_POST['copies'] ?? 1)));

    // Validate required fields
    if ($title === '' || $author === '') {
        $error = 'Title and author are required.';
    } else {
        try {
            // Prepare and execute the SQL insert statement for the new book
            $stmt = $pdo->prepare("
                INSERT INTO books
                    (category_id, title, author, isbn, publisher, published_year, edition,
                     language, format, description, course_tag, genre_tag)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $category_id,
                $title,
                $author,
                $isbn ?: null,
                $publisher ?: null,
                $published_year,
                $edition ?: null,
                $language,
                $format,             // NEW
                $description ?: null,
                $course_tag ?: null,
                $genre_tag ?: null
            ]);

            // Create the physical copies so the book can be issued straight away
            if ($copies > 0) {
                add_book_copies($pdo, (int)$pdo->lastInsertId(), $copies);
            }

            // Redirect to the books index page after successful creation
            redirect('admin/books/index.php');
        } catch (Exception $e) {
            // Handle database errors, such as duplicate ISBN
            $error = 'Failed to create book. ISBN may already exist.';
        }
    }
}

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <!-- Page header section with title and back link -->
    <div class="page-head">
        <div>
            <h1>Add Book</h1>
            <p class="muted">Create a new catalog entry.</p>
        </div>
        <a class="btn-link" href="<?= BASE_URL ?>/admin/books/index.php">Back to Books</a>
    </div>

    <!-- Display error message if validation fails -->
    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Form for entering book details -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <div>
            <label>Category</label>
            <select name="category_id">
                <option value="">Select category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>">
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Title</label>
            <input type="text" name="title" required>
        </div>

        <div>
            <label>Author</label>
            <input type="text" name="author" required>
        </div>

        <div>
            <label>ISBN</label>
            <input type="text" name="isbn">
        </div>

        <div>
            <label>Publisher</label>
            <input type="text" name="publisher">
        </div>

        <div>
            <label>Published Year</label>
            <input type="number" name="published_year" min="1900" max="2099">
        </div>

        <div>
            <label>Edition</label>
            <input type="text" name="edition">
        </div>

        <div>
            <label>Language</label>
            <input type="text" name="language" value="English">
        </div>

        <div>
            <label>Format</label>  <!-- NEW -->
            <select name="format">
                <option value="print">Print</option>
                <option value="pdf">PDF</option>
                <option value="audio">Audio</option>
            </select>
        </div>

        <div>
            <label>Course Tag</label>
            <input type="text" name="course_tag">
        </div>

        <div>
            <label>Genre Tag</label>
            <input type="text" name="genre_tag">
        </div>

        <div>
            <label>Number of copies</label>
            <input type="number" name="copies" value="1" min="0" max="50">
        </div>

        <div class="full-width">
            <label>Description</label>
            <textarea name="description" rows="4"></textarea>
        </div>

        <div class="full-width">
            <button type="submit">Save Book</button>
        </div>
    </form>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>