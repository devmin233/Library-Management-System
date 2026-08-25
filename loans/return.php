<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

const FINE_PER_DAY = 10.00; // LKR per day overdue

$pdo = getDBConnection();
$loanId = (int)($_GET['id'] ?? $_POST['loan_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT l.*, b.title AS book_title, m.full_name AS member_name
     FROM loans l JOIN books b ON b.book_id = l.book_id JOIN members m ON m.member_id = l.member_id
     WHERE l.loan_id = :id"
);
$stmt->execute(['id' => $loanId]);
$loan = $stmt->fetch();

if (!$loan) {
    setFlash('error', 'Loan record not found.');
    redirectTo(BASE_URL . '/loans/list.php');
}

if ($loan['status'] === 'returned') {
    setFlash('info', 'This book has already been returned.');
    redirectTo(BASE_URL . '/loans/list.php');
}

$today = new DateTime();
$due = new DateTime($loan['due_date']);
$daysOverdue = max(0, (int)$today->diff($due)->format('%r%a') * -1);
$calculatedFine = $daysOverdue > 0 ? $daysOverdue * FINE_PER_DAY : 0.00;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare(
            "UPDATE loans SET status = 'returned', return_date = CURDATE(), fine_amount = :fine WHERE loan_id = :id"
        );
        $update->execute(['fine' => $calculatedFine, 'id' => $loanId]);

        $book = $pdo->prepare('UPDATE books SET available_copies = available_copies + 1 WHERE book_id = :id');
        $book->execute(['id' => $loan['book_id']]);

        $pdo->commit();
        $msg = 'Book "' . $loan['book_title'] . '" marked as returned.';
        if ($calculatedFine > 0) {
            $msg .= ' A fine of LKR ' . number_format($calculatedFine, 2) . ' was recorded (' . $daysOverdue . ' day(s) overdue).';
        }
        setFlash('success', $msg);
        redirectTo(BASE_URL . '/loans/list.php');
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Could not process the return: ' . $e->getMessage());
        redirectTo(BASE_URL . '/loans/list.php');
    }
}

$pageTitle = 'Return Book';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Return Book</h1>

<div class="card" style="max-width:560px;">
    <p><strong>Book:</strong> <?= sanitize($loan['book_title']) ?></p>
    <p><strong>Member:</strong> <?= sanitize($loan['member_name']) ?></p>
    <p><strong>Issued:</strong> <?= formatDate($loan['issue_date']) ?></p>
    <p><strong>Due:</strong> <?= formatDate($loan['due_date']) ?></p>

    <?php if ($daysOverdue > 0): ?>
        <div class="alert alert-error">
            This book is <?= $daysOverdue ?> day(s) overdue. A fine of <strong>LKR <?= number_format($calculatedFine, 2) ?></strong> (LKR <?= number_format(FINE_PER_DAY, 2) ?>/day) will be recorded.
        </div>
    <?php else: ?>
        <div class="alert alert-success">This book is being returned on time. No fine applies.</div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/loans/return.php?id=<?= (int)$loanId ?>">
        <?= csrfField() ?>
        <input type="hidden" name="loan_id" value="<?= (int)$loanId ?>">
        <div class="form-actions">
            <button type="submit" class="btn btn-success">Confirm Return</button>
            <a href="<?= BASE_URL ?>/loans/list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

