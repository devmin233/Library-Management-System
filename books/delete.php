<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo(BASE_URL . '/books/list.php');
}

verifyCsrf();
$pdo = getDBConnection();
$bookId = (int)($_POST['book_id'] ?? 0);

// Prevent deleting a book that currently has active loans, to keep loan
// history and stock counts consistent (referential/business-rule integrity).
$stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE book_id = :id AND status IN ('borrowed','overdue')");
$stmt->execute(['id' => $bookId]);

if ($stmt->fetchColumn() > 0) {
    setFlash('error', 'Cannot delete this book: it currently has active loans. Please wait until all copies are returned.');
} else {
    $del = $pdo->prepare('DELETE FROM books WHERE book_id = :id');
    $del->execute(['id' => $bookId]);
    setFlash('success', 'Book deleted successfully.');
}

redirectTo(BASE_URL . '/books/list.php');
