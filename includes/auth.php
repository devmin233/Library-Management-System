<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';


if (!defined('BASE_URL')) {
    define('BASE_URL', computeBaseUrl(__DIR__));
}

function requireLogin(): void
{
    if (empty($_SESSION['staff_id'])) {
        setFlash('error', 'Please log in to continue.');
        redirectTo(BASE_URL . '/auth/login.php');
    }
}

function currentStaffName(): string
{
    return $_SESSION['staff_name'] ?? 'Guest';
}

function currentStaffRole(): string
{
    return $_SESSION['staff_role'] ?? '';
}
