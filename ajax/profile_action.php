<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirect('../profile.php?error=csrf');
}

$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$newPassword = $_POST['new_password'] ?? '';

if ($fullName === '') {
    redirect('../profile.php?error=validasi');
}

if ($newPassword !== '') {
    $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmt = $db->prepare("UPDATE users SET full_name=:f, email=:e, password=:p WHERE id=:id");
    $stmt->execute(['f' => $fullName, 'e' => $email, 'p' => $hashed, 'id' => $_SESSION['user_id']]);
} else {
    $stmt = $db->prepare("UPDATE users SET full_name=:f, email=:e WHERE id=:id");
    $stmt->execute(['f' => $fullName, 'e' => $email, 'id' => $_SESSION['user_id']]);
}

$_SESSION['full_name'] = $fullName;
redirect('../profile.php?success=1');
