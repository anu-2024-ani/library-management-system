<?php
// Include necessary configuration and utility files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check if the user has admin or librarian role; redirect to student dashboard if not
if (!in_array(current_user()['role'], ['admin', 'librarian'])) {
    redirect('student/dashboard.php');
}

// Handle approval of registration request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    $id = (int) $_POST['approve'];

    // Fetch the pending registration request
    $stmt = $pdo->prepare("SELECT * FROM registration_requests WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $request = $stmt->fetch();

    // If request exists, proceed with approval
    if ($request) {
        // Get the student role ID
        $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE name = 'student' LIMIT 1");
        $roleStmt->execute();
        $studentRole = $roleStmt->fetch();

        // Insert the new user into the users table
        $insert = $pdo->prepare("
            INSERT INTO users (role_id, full_name, username, email, password_hash, department, semester)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $insert->execute([
            $studentRole['id'],
            $request['full_name'],
            $request['username'],
            $request['email'],
            $request['password_hash'],
            $request['department'],
            $request['semester']
        ]);

        // Update the registration request status
        $update = $pdo->prepare("
            UPDATE registration_requests
            SET status = 'approved', reviewed_by = ?, reviewed_at = NOW()
            WHERE id = ?
        ");
        $update->execute([current_user()['id'], $id]);
    }

    // Redirect back to the requests page
    redirect('admin/users/requests.php');
}

// Handle rejection of registration request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject'])) {
    $id = (int) $_POST['reject'];

    // Update the registration request status to rejected
    $update = $pdo->prepare("
        UPDATE registration_requests
        SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW()
        WHERE id = ?
    ");
    $update->execute([current_user()['id'], $id]);

    // Redirect back to the requests page
    redirect('admin/users/requests.php');
}

// Fetch all registration requests, ordered by creation date descending
$stmt = $pdo->query("SELECT * FROM registration_requests ORDER BY created_at DESC");
$requests = $stmt->fetchAll();

// Include the header template
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-card">
    <h1>Registration Requests</h1>
    <p class="muted">Approve or reject new student account requests.</p>

    <!-- Table displaying registration requests with details and actions -->
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Department</th>
                <th>Semester</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><?= e($request['full_name']) ?></td>
                    <td><?= e($request['username']) ?></td>
                    <td><?= e($request['email']) ?></td>
                    <td><?= e($request['department']) ?></td>
                    <td><?= e($request['semester']) ?></td>
                    <td><?= e($request['status']) ?></td>
                    <td>
                        <?php if ($request['status'] === 'pending'): ?>
                            <!-- Action buttons for pending requests -->
                            <?= post_action('', ['approve' => $request['id']], 'Approve', 'btn-small approve') ?>
                            <?= post_action('', ['reject' => $request['id']], 'Reject', 'btn-small reject', 'Reject this request?') ?>
                        <?php else: ?>
                            <span class="muted">Reviewed</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
// Include the footer template
include __DIR__ . '/../../includes/footer.php';
?>