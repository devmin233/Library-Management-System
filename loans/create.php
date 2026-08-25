<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();
$errors = [];

$defaultDue = date('Y-m-d', strtotime('+14 days'));
$form = ['book_id' => '', 'member_id' => '', 'due_date' => $defaultDue];

$books   = $pdo->query("SELECT * FROM books WHERE available_copies > 0 ORDER BY title ASC")->fetchAll();
$members = $pdo->query("SELECT * FROM members WHERE status = 'active' ORDER BY full_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $form = [
        'book_id'   => (int)($_POST['book_id'] ?? 0),
        'member_id' => (int)($_POST['member_id'] ?? 0),
        'due_date'  => trim($_POST['due_date'] ?? ''),
    ];

    if ($form['book_id'] <= 0)   $errors[] = 'Please select a book.';
    if ($form['member_id'] <= 0) $errors[] = 'Please select a member.';
    if ($form['due_date'] === '' || strtotime($form['due_date']) === false) {
        $errors[] = 'Please provide a valid due date.';
    } elseif (strtotime($form['due_date']) < strtotime(date('Y-m-d'))) {
        $errors[] = 'Due date cannot be in the past.';
    }

    if (empty($errors)) {
        // Re-check availability right before committing (avoids race conditions
        // between page load and submission).
        $pdo->beginTransaction();
        try {
            $check = $pdo->prepare('SELECT available_copies, title FROM books WHERE book_id = :id FOR UPDATE');
            $check->execute(['id' => $form['book_id']]);
            $bookRow = $check->fetch();

            if (!$bookRow || (int)$bookRow['available_copies'] < 1) {
                throw new RuntimeException('This book is no longer available.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO loans (book_id, member_id, staff_id, issue_date, due_date, status)
                 VALUES (:book_id, :member_id, :staff_id, CURDATE(), :due_date, "borrowed")'
            );
            $insert->execute([
                'book_id'   => $form['book_id'],
                'member_id' => $form['member_id'],
                'staff_id'  => $_SESSION['staff_id'],
                'due_date'  => $form['due_date'],
            ]);

            $update = $pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE book_id = :id');
            $update->execute(['id' => $form['book_id']]);

            $pdo->commit();
            setFlash('success', 'Book "' . $bookRow['title'] . '" issued successfully.');
            redirectTo(BASE_URL . '/loans/list.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'Issue Book';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Issue a Book</h1>

<div class="card" style="max-width:600px;">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endforeach; ?>

    <?php if (count($books) === 0): ?>
        <p class="empty-state">No books are currently available to issue.</p>
    <?php elseif (count($members) === 0): ?>
        <p class="empty-state">No active members found. Please add a member first.</p>
    <?php else: ?>
    <form class="stacked-form" method="post" action="<?= BASE_URL ?>/loans/create.php">
        <?= csrfField() ?>

        <label for="book_id">Book *</label>
        <select id="book_id" name="book_id" required>
            <option value="">-- Select a book --</option>
            <?php foreach ($books as $book): ?>
                <option value="<?= (int)$book['book_id'] ?>" <?= (int)$form['book_id'] === (int)$book['book_id'] ? 'selected' : '' ?>>
                    <?= sanitize($book['title']) ?> by <?= sanitize($book['author']) ?> (<?= (int)$book['available_copies'] ?> available)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="member_id">Member *</label>
        <select id="member_id" name="member_id" required>
            <option value="">-- Select a member --</option>
            <?php foreach ($members as $member): ?>
                <option value="<?= (int)$member['member_id'] ?>" <?= (int)$form['member_id'] === (int)$member['member_id'] ? 'selected' : '' ?>>
                    <?= sanitize($member['full_name']) ?> (<?= sanitize($member['email']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="due_date">Due Date *</label>
        <input type="date" id="due_date" name="due_date" required value="<?= sanitize($form['due_date']) ?>">
        <p class="help-text">Default loan period is 14 days.</p>

        <div class="form-actions">
            <button type="submit" class="btn btn-success">Issue Book</button>
            <a href="<?= BASE_URL ?>/loans/list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    <?php endif; ?>
</div>

