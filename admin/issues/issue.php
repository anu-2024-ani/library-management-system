<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Query to fetch active students
$students = $pdo->query("
    SELECT users.id, users.full_name, users.username
    FROM users
    JOIN roles ON roles.id = users.role_id
    WHERE roles.name IN ('student', 'faculty') AND users.is_active = 1
    ORDER BY users.full_name ASC
")->fetchAll();

// Query to fetch available book copies
$copies = $pdo->query("
    SELECT book_copies.id, book_copies.accession_no, book_copies.shelf_location, books.title
    FROM book_copies
    JOIN books ON books.id = book_copies.book_id
    WHERE book_copies.status = 'available'
    ORDER BY books.title ASC
")->fetchAll();

$error = '';

// Handle form submission for issuing a book
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize form input data
    $user_id = (int)($_POST['user_id'] ?? 0);
    $copy_id = (int)($_POST['copy_id'] ?? 0);
    $issue_date = $_POST['issue_date'] ?? date('Y-m-d');
    $loanDays = (int)get_settings($pdo)['default_loan_days'];
    $due_date = $_POST['due_date'] ?? date('Y-m-d', strtotime("+{$loanDays} days"));

    // Validate required fields
    if (!$user_id || !$copy_id || !$issue_date || !$due_date) {
        $error = 'All fields are required.';
    } else {
        try {
            // Begin database transaction
            $pdo->beginTransaction();

            // Check current borrowing count for the user
            $activeCountStmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM issues
                WHERE user_id = ? AND status = 'issued'
            ");
            $activeCountStmt->execute([$user_id]);
            $activeBooks = (int) $activeCountStmt->fetchColumn();

            // Enforce borrowing limit
            $roleStmt = $pdo->prepare("SELECT roles.name FROM users JOIN roles ON roles.id = users.role_id WHERE users.id = ? AND users.is_active = 1");
            $roleStmt->execute([$user_id]);
            $borrowerRole = $roleStmt->fetchColumn();
            if (!in_array($borrowerRole, ['student', 'faculty'], true)) {
                throw new Exception('Books can only be issued to active students or faculty.');
            }
            $settings = get_settings($pdo);
            $limit = (int)($borrowerRole === 'faculty' ? $settings['borrow_limit_faculty'] : $settings['borrow_limit_student']);
            if ($activeBooks >= $limit) {
                throw new Exception("This student has already reached the borrowing limit of {$limit} books.");
            }

            // Verify the selected copy is still available
            $checkCopy = $pdo->prepare("SELECT * FROM book_copies WHERE id = ? AND status = 'available' LIMIT 1");
            $checkCopy->execute([$copy_id]);
            $copy = $checkCopy->fetch();

            if (!$copy) {
                throw new Exception('Selected copy is not available.');
            }

            // Insert the issue record
            $insert = $pdo->prepare("
                INSERT INTO issues (copy_id, user_id, issued_by, issue_date, due_date, status)
                VALUES (?, ?, ?, ?, ?, 'issued')
            ");
            $insert->execute([$copy_id, $user_id, current_user()['id'], $issue_date, $due_date]);

            // Update the copy status to issued
            $updateCopy = $pdo->prepare("UPDATE book_copies SET status = 'issued' WHERE id = ?");
            $updateCopy->execute([$copy_id]);

            // Keep the popularity counter used by the catalogue "most issued" sort
            $pdo->prepare("UPDATE books SET times_issued = times_issued + 1 WHERE id = ?")->execute([$copy['book_id']]);

            // Send notification to the user
            $notify = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message)
                VALUES (?, ?, ?)
            ");
            $notify->execute([
                $user_id,
                'Book Issued',
                'A book has been issued to your account. Please check your My Books page for due date.'
            ]);

            // Commit the transaction
            $pdo->commit();
            // Redirect to issues index
            redirect('admin/issues/index.php');
        } catch (Exception $e) {
            // Rollback on error
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <h1>Issue Book</h1>
    <p class="muted">Assign an available copy to a student.</p>

    <!-- Display error message if validation fails -->
    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Form for issuing a book to a student -->
    <form method="POST" class="grid-form">
<?= csrf_field() ?>
        <div>
            <label>Student / Faculty</label>
            <select name="user_id" required>
                <option value="">Select student</option>
                <?php foreach ($students as $student): ?>
                    <option value="<?= $student['id'] ?>" <?= (isset($user_id) && $user_id == $student['id']) ? 'selected' : '' ?>>
                        <?= e($student['full_name']) ?> (<?= e($student['username']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Available Copy</label>
            <select name="copy_id" required>
                <option value="">Select copy</option>
                <?php foreach ($copies as $copy): ?>
                    <option value="<?= $copy['id'] ?>" <?= (isset($copy_id) && $copy_id == $copy['id']) ? 'selected' : '' ?>>
                        <?= e($copy['title']) ?> - <?= e($copy['accession_no']) ?><?= $copy['shelf_location'] ? ' [' . e($copy['shelf_location']) . ']' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Issue Date</label>
            <input type="date" name="issue_date" value="<?= e($issue_date ?? date('Y-m-d')) ?>" required>
        </div>

        <div>
            <label>Due Date</label>
            <input type="date" name="due_date" value="<?= e($due_date ?? date('Y-m-d', strtotime('+' . (int)get_settings($pdo)['default_loan_days'] . ' days'))) ?>" required>
        </div>

        <div class="full-width">
            <button type="submit">Issue Book</button>
        </div>
    </form>
</div>
<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>