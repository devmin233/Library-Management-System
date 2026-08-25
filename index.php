<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
requireLogin();

$pdo = getDBConnection();

// Auto-flag overdue loans (due date passed, still marked as borrowed).
$pdo->exec("UPDATE loans SET status = 'overdue' WHERE status = 'borrowed' AND due_date < CURDATE()");

$totalBooks   = $pdo->query('SELECT COALESCE(SUM(total_copies),0) FROM books')->fetchColumn();
$totalTitles  = $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalMembers = $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
$activeLoans  = $pdo->query("SELECT COUNT(*) FROM loans WHERE status IN ('borrowed','overdue')")->fetchColumn();
$overdueLoans = $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'overdue'")->fetchColumn();

$recentLoans = $pdo->query(
    "SELECT l.loan_id, b.title, m.full_name AS member_name, l.issue_date, l.due_date, l.status
     FROM loans l
     JOIN books b ON b.book_id = l.book_id
     JOIN members m ON m.member_id = l.member_id
     ORDER BY l.loan_id DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Dashboard</h1>
<p class="text-muted">Overview of the library's current status.</p>

<div class="stats-grid">
    <div class="stat-tile">
        <div class="stat-value"><?= (int)$totalTitles ?></div>
        <div class="stat-label">Book Titles</div>
    </div>
    <div class="stat-tile">
        <div class="stat-value"><?= (int)$totalBooks ?></div>
        <div class="stat-label">Total Copies</div>
    </div>
    <div class="stat-tile">
        <div class="stat-value"><?= (int)$totalMembers ?></div>
        <div class="stat-label">Active Members</div>
    </div>
    <div class="stat-tile">
        <div class="stat-value"><?= (int)$activeLoans ?></div>
        <div class="stat-label">Active Loans</div>
    </div>
    <div class="stat-tile alert-tile">
        <div class="stat-value"><?= (int)$overdueLoans ?></div>
        <div class="stat-label">Overdue Loans</div>
    </div>
</div>

<div class="card">
    <h2>Quick Actions</h2>
    <div class="form-actions">
        <a href="<?= BASE_URL ?>/books/create.php" class="btn btn-primary">+ Add Book</a>
        <a href="<?= BASE_URL ?>/members/create.php" class="btn btn-primary">+ Add Member</a>
        <a href="<?= BASE_URL ?>/loans/create.php" class="btn btn-success">+ Issue Book</a>
    </div>
</div>

<div class="card">
    <h2>Recent Loan Activity</h2>
    <?php if (count($recentLoans) === 0): ?>
        <p class="empty-state">No loan activity yet. Issue a book to get started.</p>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr><th>#</th><th>Book</th><th>Member</th><th>Issued</th><th>Due</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($recentLoans as $loan): ?>
            <tr>
                <td>#<?= (int)$loan['loan_id'] ?></td>
                <td><?= sanitize($loan['title']) ?></td>
                <td><?= sanitize($loan['member_name']) ?></td>
                <td><?= formatDate($loan['issue_date']) ?></td>
                <td><?= formatDate($loan['due_date']) ?></td>
                <td>
                    <?php if ($loan['status'] === 'returned'): ?>
                        <span class="badge badge-success">Returned</span>
                    <?php elseif ($loan['status'] === 'overdue'): ?>
                        <span class="badge badge-danger">Overdue</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Borrowed</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p style="margin-top:0.8rem;"><a href="<?= BASE_URL ?>/loans/list.php">View all loans &rarr;</a></p>
    <?php endif; ?>
</div>


