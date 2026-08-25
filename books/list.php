<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM books
         WHERE title LIKE :q1 OR author LIKE :q2 OR isbn LIKE :q3 OR category LIKE :q4
         ORDER BY title ASC"
    );
    $like = '%' . $search . '%';
    $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like]);
} else {
    $stmt = $pdo->query('SELECT * FROM books ORDER BY title ASC');
}
$books = $stmt->fetchAll();

$pageTitle = 'Books';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <h1 style="margin:0;">Books Catalogue</h1>
    <div style="display:flex; gap:0.6rem;">
        <form method="get" action="<?= BASE_URL ?>/books/list.php">
            <input type="search" name="q" placeholder="Search by title, author, ISBN, category" value="<?= sanitize($search) ?>">
            <button type="submit" class="btn btn-secondary">Search</button>
        </form>
        <a href="<?= BASE_URL ?>/books/create.php" class="btn btn-primary">+ Add Book</a>
    </div>
</div>

<div class="card">
<?php if (count($books) === 0): ?>
    <p class="empty-state">No books found<?= $search !== '' ? ' for "' . sanitize($search) . '"' : '' ?>.</p>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Title</th><th>Author</th><th>Category</th><th>ISBN</th>
                <th>Shelf</th><th>Available / Total</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($books as $book): ?>
            <tr>
                <td><?= sanitize($book['title']) ?></td>
                <td><?= sanitize($book['author']) ?></td>
                <td><?= sanitize($book['category']) ?></td>
                <td><?= sanitize($book['isbn']) ?></td>
                <td><?= sanitize($book['shelf_location'] ?? '-') ?></td>
                <td>
                    <?php if ((int)$book['available_copies'] === 0): ?>
                        <span class="badge badge-danger"><?= (int)$book['available_copies'] ?> / <?= (int)$book['total_copies'] ?></span>
                    <?php else: ?>
                        <span class="badge badge-success"><?= (int)$book['available_copies'] ?> / <?= (int)$book['total_copies'] ?></span>
                    <?php endif; ?>
                </td>
                <td class="table-actions">
                    <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/books/edit.php?id=<?= (int)$book['book_id'] ?>">Edit</a>
                    <form method="post" action="<?= BASE_URL ?>/books/delete.php" onsubmit="return confirm('Delete this book? This cannot be undone.');" style="display:inline;">
                        <?= csrfField() ?>
                        <input type="hidden" name="book_id" value="<?= (int)$book['book_id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>

