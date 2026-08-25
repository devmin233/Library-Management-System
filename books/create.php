<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();
$errors = [];
$form = ['isbn' => '', 'title' => '', 'author' => '', 'category' => '', 'publisher' => '', 'publish_year' => '', 'shelf_location' => '', 'total_copies' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $form = [
        'isbn'           => trim($_POST['isbn'] ?? ''),
        'title'          => trim($_POST['title'] ?? ''),
        'author'         => trim($_POST['author'] ?? ''),
        'category'       => trim($_POST['category'] ?? ''),
        'publisher'      => trim($_POST['publisher'] ?? ''),
        'publish_year'   => trim($_POST['publish_year'] ?? ''),
        'shelf_location' => trim($_POST['shelf_location'] ?? ''),
        'total_copies'   => (int)($_POST['total_copies'] ?? 0),
    ];

    if ($form['isbn'] === '')        $errors[] = 'ISBN is required.';
    if ($form['title'] === '')       $errors[] = 'Title is required.';
    if ($form['author'] === '')      $errors[] = 'Author is required.';
    if ($form['category'] === '')    $errors[] = 'Category is required.';
    if ($form['total_copies'] < 1)   $errors[] = 'Total copies must be at least 1.';
    if ($form['publish_year'] !== '' && !preg_match('/^\d{4}$/', $form['publish_year'])) {
        $errors[] = 'Publish year must be a 4-digit year.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM books WHERE isbn = :isbn');
        $check->execute(['isbn' => $form['isbn']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'A book with this ISBN already exists.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO books (isbn, title, author, category, publisher, publish_year, shelf_location, total_copies, available_copies)
             VALUES (:isbn, :title, :author, :category, :publisher, :publish_year, :shelf_location, :total_copies, :available_copies)'
        );
        $stmt->execute([
            'isbn'             => $form['isbn'],
            'title'            => $form['title'],
            'author'           => $form['author'],
            'category'         => $form['category'],
            'publisher'        => $form['publisher'] ?: null,
            'publish_year'     => $form['publish_year'] ?: null,
            'shelf_location'   => $form['shelf_location'] ?: null,
            'total_copies'     => $form['total_copies'],
            'available_copies' => $form['total_copies'],
        ]);
        setFlash('success', 'Book "' . $form['title'] . '" was added successfully.');
        redirectTo(BASE_URL . '/books/list.php');
    }
}

$pageTitle = 'Add Book';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Add New Book</h1>

<div class="card" style="max-width:640px;">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endforeach; ?>

    <form class="stacked-form" method="post" action="<?= BASE_URL ?>/books/create.php">
        <?= csrfField() ?>

        <label for="title">Title *</label>
        <input type="text" id="title" name="title" required value="<?= sanitize($form['title']) ?>">

        <label for="author">Author *</label>
        <input type="text" id="author" name="author" required value="<?= sanitize($form['author']) ?>">

        <label for="isbn">ISBN *</label>
        <input type="text" id="isbn" name="isbn" required value="<?= sanitize($form['isbn']) ?>">

        <label for="category">Category *</label>
        <input type="text" id="category" name="category" required value="<?= sanitize($form['category']) ?>">

        <label for="publisher">Publisher</label>
        <input type="text" id="publisher" name="publisher" value="<?= sanitize($form['publisher']) ?>">

        <label for="publish_year">Publish Year</label>
        <input type="text" id="publish_year" name="publish_year" placeholder="e.g. 2020" value="<?= sanitize((string)$form['publish_year']) ?>">

        <label for="shelf_location">Shelf Location</label>
        <input type="text" id="shelf_location" name="shelf_location" placeholder="e.g. A1-01" value="<?= sanitize($form['shelf_location']) ?>">

        <label for="total_copies">Total Copies *</label>
        <input type="number" id="total_copies" name="total_copies" min="1" required value="<?= sanitize((string)$form['total_copies']) ?>">

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Book</button>
            <a href="<?= BASE_URL ?>/books/list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

