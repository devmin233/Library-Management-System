<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();

// Keep statuses fresh every time the list is viewed.
$pdo->exec("UPDATE loans SET status = 'overdue' WHERE status = 'borrowed' AND due_date < CURDATE()");

$statusFilter = $_GET['status'] ?? 'all';
$allowedStatus = ['all', 'borrowed', 'overdue', 'returned'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = 'all';
}

$sql = "SELECT l.*, b.title AS book_title, m.full_name AS member_name
        FROM loans l
        JOIN books b ON b.book_id = l.book_id
        JOIN members m ON m.member_id = l.member_id";
$params = [];
if ($statusFilter !== 'all') {
    $sql .= ' WHERE l.status = :status';
    $params['status'] = $statusFilter;
}
$sql .= ' ORDER BY l.loan_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$loans = $stmt->fetchAll();

$pageTitle = 'Loans';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <h1 style="margin:0;">Book Loans</h1>
    <div style="display:flex; gap:0.6rem; align-items:center;">
        <form method="get" action="<?= BASE_URL ?>/loans/list.php">
            <select name="status" onchange="this.form.submit()">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                <option value="borrowed" <?= $statusFilter === 'borrowed' ? 'selected' : '' ?>>Borrowed</option>
                <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                <option value="returned" <?= $statusFilter === 'returned' ? 'selected' : '' ?>>Returned</option>
            </select>
        </form>
        <a href="<?= BASE_URL ?>/loans/create.php" class="btn btn-success">+ Issue Book</a>
    </div>
</div>

<div class="card">
<?php if (count($loans) === 0): ?>
    <p class="empty-state">No loans found for this filter.</p>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr><th>#</th><th>Book</th><th>Member</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th><th>Fine (LKR)</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($loans as $loan): ?>
            <tr>
                <td>#<?= (int)$loan['loan_id'] ?></td>
                <td><?= sanitize($loan['book_title']) ?></td>
                <td><?= sanitize($loan['member_name']) ?></td>
                <td><?= formatDate($loan['issue_date']) ?></td>
                <td><?= formatDate($loan['due_date']) ?></td>
                <td><?= formatDate($loan['return_date']) ?></td>
                <td>
                    <?php if ($loan['status'] === 'returned'): ?>
                        <span class="badge badge-success">Returned</span>
                    <?php elseif ($loan['status'] === 'overdue'): ?>
                        <span class="badge badge-danger">Overdue</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Borrowed</span>
                    <?php endif; ?>
                </td>
                <td><?= number_format((float)$loan['fine_amount'], 2) ?></td>
                <td class="table-actions">
                    <?php if ($loan['status'] !== 'returned'): ?>
                        <a class="btn btn-success btn-sm" href="<?= BASE_URL ?>/loans/return.php?id=<?= (int)$loan['loan_id'] ?>">Return</a>
                    <?php endif; ?>
                    <form method="post" action="<?= BASE_URL ?>/loans/delete.php" onsubmit="return confirm('Delete this loan record? This cannot be undone.');" style="display:inline;">
                        <?= csrfField() ?>
                        <input type="hidden" name="loan_id" value="<?= (int)$loan['loan_id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>


