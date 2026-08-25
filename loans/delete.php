<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo(BASE_URL . '/loans/list.php');
}

verifyCsrf();
$pdo = getDBConnection();
$loanId = (int)($_POST['loan_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM loans WHERE loan_id = :id');
$stmt->execute(['id' => $loanId]);
$loan = $stmt->fetch();

if (!$loan) {
    setFlash('error', 'Loan record not found.');
    redirectTo(BASE_URL . '/loans/list.php');
}

$pdo->beginTransaction();
try {
    // If the loan was never returned, give the book copy back to stock
    // before removing the record, so counts stay consistent.
    if ($loan['status'] !== 'returned') {
        $book = $pdo->prepare('UPDATE books SET available_copies = available_copies + 1 WHERE book_id = :id');
        $book->execute(['id' => $loan['book_id']]);
    }

    $del = $pdo->prepare('DELETE FROM loans WHERE loan_id = :id');
    $del->execute(['id' => $loanId]);

    $pdo->commit();
    setFlash('success', 'Loan record deleted successfully.');
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('error', 'Could not delete loan record: ' . $e->getMessage());
}

redirectTo(BASE_URL . '/loans/list.php');
