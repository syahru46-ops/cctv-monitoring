<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin(); // Hanya admin yang boleh mengelola pengguna

$action = $_POST['action'] ?? '';

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirect('../users.php?error=csrf');
}

if ($action === 'add') {
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['admin', 'user'], true) ? $_POST['role'] : 'user';
    $status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
    $password = $_POST['password'] ?? '';

    if ($username === '' || $fullName === '' || $password === '') {
        redirect('../users.php?error=validasi');
    }

    $check = $db->prepare("SELECT id FROM users WHERE username = :u");
    $check->execute(['u' => $username]);
    if ($check->fetch()) {
        redirect('../users.php?error=duplikat');
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (username, password, full_name, email, role, status)
                           VALUES (:u, :p, :f, :e, :r, :s)");
    $stmt->execute(['u' => $username, 'p' => $hashed, 'f' => $fullName, 'e' => $email, 'r' => $role, 's' => $status]);
    redirect('../users.php?success=tambah');

} elseif ($action === 'edit') {
    $id = (int) ($_POST['id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['admin', 'user'], true) ? $_POST['role'] : 'user';
    $status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
    $password = $_POST['password'] ?? '';

    if ($password !== '') {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("UPDATE users SET full_name=:f, email=:e, role=:r, status=:s, password=:p WHERE id=:id");
        $stmt->execute(['f' => $fullName, 'e' => $email, 'r' => $role, 's' => $status, 'p' => $hashed, 'id' => $id]);
    } else {
        $stmt = $db->prepare("UPDATE users SET full_name=:f, email=:e, role=:r, status=:s WHERE id=:id");
        $stmt->execute(['f' => $fullName, 'e' => $email, 'r' => $role, 's' => $status, 'id' => $id]);
    }
    redirect('../users.php?success=ubah');

} elseif ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === (int) $_SESSION['user_id']) {
        redirect('../users.php?error=diri_sendiri');
    }
    $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute(['id' => $id]);
    redirect('../users.php?success=hapus');
} else {
    redirect('../users.php');
}
