<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

$pdo = getDBConnection();
$errors = [];
$form = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $form = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'phone'     => trim($_POST['phone'] ?? ''),
        'address'   => trim($_POST['address'] ?? ''),
    ];

    if ($form['full_name'] === '') $errors[] = 'Full name is required.';
    if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($form['phone'] === '') $errors[] = 'Phone number is required.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM members WHERE email = :email');
        $check->execute(['email' => $form['email']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = 'A member with this email already exists.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO members (full_name, email, phone, address) VALUES (:full_name, :email, :phone, :address)'
        );
        $stmt->execute([
            'full_name' => $form['full_name'],
            'email'     => $form['email'],
            'phone'     => $form['phone'],
            'address'   => $form['address'] ?: null,
        ]);
        setFlash('success', 'Member "' . $form['full_name'] . '" was added successfully.');
        redirectTo(BASE_URL . '/members/list.php');
    }
}

$pageTitle = 'Add Member';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Add New Member</h1>

<div class="card" style="max-width:600px;">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endforeach; ?>

    <form class="stacked-form" method="post" action="<?= BASE_URL ?>/members/create.php">
        <?= csrfField() ?>

        <label for="full_name">Full Name *</label>
        <input type="text" id="full_name" name="full_name" required value="<?= sanitize($form['full_name']) ?>">

        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required value="<?= sanitize($form['email']) ?>">

        <label for="phone">Phone *</label>
        <input type="text" id="phone" name="phone" required value="<?= sanitize($form['phone']) ?>">

        <label for="address">Address</label>
        <textarea id="address" name="address"><?= sanitize($form['address']) ?></textarea>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Member</button>
            <a href="<?= BASE_URL ?>/members/list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

