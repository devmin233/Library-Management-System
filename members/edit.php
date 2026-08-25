<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();
$memberId = (int)($_GET['id'] ?? $_POST['member_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM members WHERE member_id = :id');
$stmt->execute(['id' => $memberId]);
$member = $stmt->fetch();

if (!$member) {
    setFlash('error', 'Member not found.');
    redirectTo(BASE_URL . '/members/list.php');
}

$errors = [];
$form = $member;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $form['full_name'] = trim($_POST['full_name'] ?? '');
    $form['email']     = trim($_POST['email'] ?? '');
    $form['phone']     = trim($_POST['phone'] ?? '');
    $form['address']   = trim($_POST['address'] ?? '');
    $form['status']    = $_POST['status'] ?? 'active';

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($form['phone'] === '') $errors[] = 'Phone number is required.';
    if (!in_array($form['status'], ['active', 'inactive'], true)) $form['status'] = 'active';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM members WHERE email = :email AND member_id != :id');
        $check->execute(['email' => $form['email'], 'id' => $memberId]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'Another member already uses this email.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'UPDATE members SET full_name = :full_name, email = :email, phone = :phone, address = :address, status = :status
             WHERE member_id = :id'
        );
        $stmt->execute([
            'full_name' => $form['full_name'],
            'email'     => $form['email'],
            'phone'     => $form['phone'],
            'address'   => $form['address'] ?: null,
            'status'    => $form['status'],
            'id'        => $memberId,
        ]);
        setFlash('success', 'Member "' . $form['full_name'] . '" was updated successfully.');
        redirectTo(BASE_URL . '/members/list.php');
    }
}

$pageTitle = 'Edit Member';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Edit Member</h1>

<div class="card" style="max-width:600px;">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endforeach; ?>

    <form class="stacked-form" method="post" action="<?= BASE_URL ?>/members/edit.php?id=<?= (int)$memberId ?>">
        <?= csrfField() ?>
        <input type="hidden" name="member_id" value="<?= (int)$memberId ?>">

        <label for="full_name">Full Name *</label>
        <input type="text" id="full_name" name="full_name" required value="<?= sanitize($form['full_name']) ?>">

        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required value="<?= sanitize($form['email']) ?>">

        <label for="phone">Phone *</label>
        <input type="text" id="phone" name="phone" required value="<?= sanitize($form['phone']) ?>">

        <label for="address">Address</label>
        <textarea id="address" name="address"><?= sanitize((string)($form['address'] ?? '')) ?></textarea>

        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $form['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Member</button>
            <a href="<?= BASE_URL ?>/members/list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

