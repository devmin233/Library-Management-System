<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();
$bookId = (int)($_GET['id'] ?? $_POST['book_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM books WHERE book_id = :id');
$stmt->execute(['id' => $bookId]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('error', 'Book not found.');
    redirectTo(BASE_URL . '/books/list.php');
}

$errors = [];
$form = $book;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $form['isbn']           = trim($_POST['isbn'] ?? '');
    $form['title']          = trim($_POST['title'] ?? '');
    $form['author']         = trim($_POST['author'] ?? '');
    $form['category']       = trim($_POST['category'] ?? '');
    $form['publisher']      = trim($_POST['publisher'] ?? '');
    $form['publish_year']   = trim($_POST['publish_year'] ?? '');
    $form['shelf_location'] = trim($_POST['shelf_location'] ?? '');
    $newTotal                = (int)($_POST['total_copies'] ?? 0);

    $onLoan = (int)$book['total_copies'] - (int)$book['available_copies'];

    if ($form['isbn'] === '')     $errors[] = 'ISBN is required.';
    if ($form['title'] === '')    $errors[] = 'Title is required.';
    if ($form['author'] === '')   $errors[] = 'Author is required.';
    if ($form['category'] === '') $errors[] = 'Category is required.';
    if ($newTotal < 1)            $errors[] = 'Total copies must be at least 1.';
    if ($newTotal < $onLoan) {
        $errors[] = "Total copies cannot be less than the $onLoan copy(ies) currently on loan.";
    }
    if ($form['publish_year'] !== '' && !preg_match('/^\d{4}$/', $form['publish_year'])) {
        $errors[] = 'Publish year must be a 4-digit year.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM books WHERE isbn = :isbn AND book_id != :id');
        $check->execute(['isbn' => $form['isbn'], 'id' => $bookId]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'Another book already uses this ISBN.';
        }
    }

    if (empty($errors)) {
        $newAvailable = $newTotal - $onLoan;
        $stmt = $pdo->prepare(
            'UPDATE books SET isbn = :isbn, title = :title, author = :author, category = :category,
             publisher = :publisher, publish_year = :publish_year, shelf_location = :shelf_location,
             total_copies = :total_copies, available_copies = :available_copies
             WHERE book_id = :id'
        );
        $stmt->execute([
            'isbn'             => $form['isbn'],
            'title'            => $form['title'],
            'author'           => $form['author'],
            'category'         => $form['category'],
            'publisher'        => $form['publisher'] ?: null,
            'publish_year'     => $form['publish_year'] ?: null,
            'shelf_location'   => $form['shelf_location'] ?: null,
            'total_copies'     => $newTotal,
            'available_copies' => $newAvailable,
            'id'               => $bookId,
        ]);
        setFlash('success', 'Book "' . $form['title'] . '" was updated successfully.');
        redirectTo(BASE_URL . '/books/list.php');
    } else {
        $form['total_copies'] = $newTotal;
    }
}

$pageTitle = 'Edit Book';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Edit Book</h1>

<div class="card" style="max-width:640px;">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endforeach; ?>

    <form class="stacked-form" method="post" action="<?= BASE_URL ?>/books/edit.php?id=<?= (int)$bookId ?>">
        <?= csrfField() ?>
        <input type="hidden" name="book_id" value="<?= (int)$bookId ?>">

        <label for="title">Title *</label>
        <input type="text" id="title" name="title" required value="<?= sanitize($form['title']) ?>">

        <label for="author">Author *</label>
        <input type="text" id="author" name="author" required value="<?= sanitize($form['author']) ?>">

        <label for="isbn">ISBN *</label>
        <input type="text" id="isbn" name="isbn" required value="<?= sanitize($form['isbn']) ?>">

        <label for="category">Category *</label>
        <input type="text" id="category" name="category" required value="<?= sanitize($form['category']) ?>">

        <label for="publisher">Publisher</label>
        <input type="text" id="publisher" name="publisher" value="<?= sanitize((string)($form['publisher'] ?? '')) ?>">

        <label for="publish_year">Publish Year</label>
        <input type="text" id="publish_year" name="publish_year" value="<?= sanitize((string)($form['publish_year'] ?? '')) ?>">

        <label for="shelf_location">Shelf Location</label>
        <input type="text" id="shelf_location" name="shelf_location" value="<?= sanitize((string)($form['shelf_location'] ?? '')) ?>">

        <label for="total_copies">Total Copies *</label>
        <input type="number" id="total_copies" name="total_copies" min="1" required value="<?= sanitize((string)$form['total_copies']) ?>">
        <p class="help-text"><?= (int)$book['total_copies'] - (int)$book['available_copies'] ?> copy(ies) currently on loan.</p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Book</button>
            <a href="<?= BASE_URL ?>/books/list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

