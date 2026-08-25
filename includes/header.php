<?php

$pageTitle = $pageTitle ?? 'Library Management System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($pageTitle) ?> | Library Management System</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= BASE_URL ?>/index.php">Library Management System</a>
        <?php if (!empty($_SESSION['staff_id'])): ?>
        <nav class="navlinks">
            <a href="<?= BASE_URL ?>/index.php">Dashboard</a>
            <a href="<?= BASE_URL ?>/books/list.php">Books</a>
            <a href="<?= BASE_URL ?>/members/list.php">Members</a>
            <a href="<?= BASE_URL ?>/loans/list.php">Loans</a>
            <span class="staff-info">Hi, <?= sanitize(currentStaffName()) ?> (<?= sanitize(currentStaffRole()) ?>)</span>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-link">Logout</a>
        </nav>
        <?php endif; ?>
    </div>
</header>
<main class="container">
    <?php foreach (getFlashMessages() as $flash): ?>
        <div class="alert alert-<?= sanitize($flash['type']) ?>"><?= sanitize($flash['message']) ?></div>
    <?php endforeach; ?>
