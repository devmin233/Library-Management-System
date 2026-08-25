<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();
$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM members WHERE full_name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3 ORDER BY full_name ASC"
    );
    $like = '%' . $search . '%';
    $stmt->execute(['q1' => $like, 'q2' => $like, 'q3' => $like]);
} else {
    $stmt = $pdo->query('SELECT * FROM members ORDER BY full_name ASC');
}
$members = $stmt->fetchAll();

$pageTitle = 'Members';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <h1 style="margin:0;">Members</h1>
    <div style="display:flex; gap:0.6rem;">
        <form method="get" action="<?= BASE_URL ?>/members/list.php">
            <input type="search" name="q" placeholder="Search by name, email, phone" value="<?= sanitize($search) ?>">
            <button type="submit" class="btn btn-secondary">Search</button>
        </form>
        <a href="<?= BASE_URL ?>/members/create.php" class="btn btn-primary">+ Add Member</a>
    </div>
</div>

<div class="card">
<?php if (count($members) === 0): ?>
    <p class="empty-state">No members found<?= $search !== '' ? ' for "' . sanitize($search) . '"' : '' ?>.</p>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($members as $member): ?>
            <tr>
                <td><?= sanitize($member['full_name']) ?></td>
                <td><?= sanitize($member['email']) ?></td>
                <td><?= sanitize($member['phone']) ?></td>
                <td><?= formatDate($member['membership_date']) ?></td>
                <td>
                    <?php if ($member['status'] === 'active'): ?>
                        <span class="badge badge-success">Active</span>
                    <?php else: ?>
                        <span class="badge badge-muted">Inactive</span>
                    <?php endif; ?>
                </td>
                <td class="table-actions">
                    <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/members/edit.php?id=<?= (int)$member['member_id'] ?>">Edit</a>
                    <form method="post" action="<?= BASE_URL ?>/members/delete.php" onsubmit="return confirm('Delete this member? This cannot be undone.');" style="display:inline;">
                        <?= csrfField() ?>
                        <input type="hidden" name="member_id" value="<?= (int)$member['member_id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>

