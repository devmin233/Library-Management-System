<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo(BASE_URL . '/members/list.php');
}

verifyCsrf();
$pdo = getDBConnection();
$memberId = (int)($_POST['member_id'] ?? 0);

// Prevent deleting a member who currently has active loans.
$stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = :id AND status IN ('borrowed','overdue')");
$stmt->execute(['id' => $memberId]);

if ($stmt->fetchColumn() > 0) {
    setFlash('error', 'Cannot delete this member: they currently have active loans. Please return the books first.');
} else {
    $del = $pdo->prepare('DELETE FROM members WHERE member_id = :id');
    $del->execute(['id' => $memberId]);
    setFlash('success', 'Member deleted successfully.');
}

redirectTo(BASE_URL . '/members/list.php');
