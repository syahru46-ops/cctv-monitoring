<?php
/**
 * Konfigurasi Umum Aplikasi
 * Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

define('BASE_URL', '/monitoring-cctv-pegadaian/');
define('APP_VERSION', '1.0.0');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Ambil pengaturan sistem dari database (system_name, timezone, dll)
$database = new Database();
$db = $database->getConnection();
$GLOBALS['app_settings'] = getAllSettings($db);

// Terapkan timezone sesuai pengaturan
date_default_timezone_set($GLOBALS['app_settings']['timezone'] ?? 'Asia/Jakarta');

// Tentukan bahasa aktif (prioritas: session > pengaturan default)
$activeLang = $_SESSION['lang'] ?? ($GLOBALS['app_settings']['default_language'] ?? 'id');
require_once __DIR__ . '/../lang/' . $activeLang . '.php';
$GLOBALS['lang'] = $translations;

// Tentukan tema aktif (prioritas: cookie > pengaturan default)
$GLOBALS['active_theme'] = $_COOKIE['theme'] ?? ($GLOBALS['app_settings']['default_theme'] ?? 'light');
