<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['staff_id'])) {
    redirectTo(BASE_URL . '/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Please enter both username and password.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT * FROM staff WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $staff = $stmt->fetch();

        if ($staff && password_verify($password, $staff['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['staff_id']   = $staff['staff_id'];
            $_SESSION['staff_name'] = $staff['full_name'];
            $_SESSION['staff_role'] = $staff['role'];
            setFlash('success', 'Welcome back, ' . $staff['full_name'] . '!');
            redirectTo(BASE_URL . '/index.php');
        } else {
            $errors[] = 'Invalid username or password.';
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="login-wrapper">
    <div class="card">
        <h2>Library Login</h2>
        <p class="text-muted">Sign in to manage books, members and loans.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= sanitize($error) ?></div>
        <?php endforeach; ?>

        <form class="stacked-form" method="post" action="<?= BASE_URL ?>/auth/login.php" style="text-align:left;">
            <?= csrfField() ?>
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus value="<?= sanitize($_POST['username'] ?? '') ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Log In</button>
            </div>
        </form>
        <p class="help-text" style="margin-top:1.2rem;">Default admin account: <strong>admin</strong> / <strong>Admin@123</strong></p>
    </div>
</div>
