<?php
require_once __DIR__ . '/../config/config.php';
requireLogin(); // Preferensi bahasa & tema boleh diubah oleh semua pengguna login

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirect('../settings.php?error=csrf');
}

$lang = $_POST['language'] ?? 'id';
$allowedLangs = ['id', 'en', 'zh', 'ms'];
if (!in_array($lang, $allowedLangs, true)) $lang = 'id';

$_SESSION['lang'] = $lang;

redirect('../settings.php?success=preferensi');
