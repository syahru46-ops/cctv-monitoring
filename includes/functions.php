<?php
/**
 * Kumpulan fungsi bantu (helper functions)
 */

function getAllSettings($db)
{
    $settings = [
        'system_name' => 'Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru',
        'refresh_interval' => 10,
        'timezone' => 'Asia/Jakarta',
        'default_language' => 'id',
        'default_theme' => 'light',
        'recording_enabled' => '1',
        'segment_minutes' => 420, // 7 jam
        'retention_days' => 30,
        'ffmpeg_path' => 'ffmpeg',
        'ffprobe_path' => 'ffprobe',
    ];
    try {
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Exception $e) {
        // Jika tabel belum ada, gunakan nilai default di atas
    }
    return $settings;
}

function updateSetting($db, $key, $value)
{
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
                           ON DUPLICATE KEY UPDATE setting_value = :v2");
    return $stmt->execute(['k' => $key, 'v' => $value, 'v2' => $value]);
}

function e($string)
{
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function isAdmin()
{
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function requireLogin()
{
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function requireAdmin()
{
    requireLogin();
    if (!isAdmin()) {
        redirect('index.php?error=akses_ditolak');
    }
}

function generateCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

function statusBadge($status)
{
    $map = [
        'online'      => ['success', 'bi-camera-video-fill'],
        'offline'     => ['danger', 'bi-camera-video-off-fill'],
        'maintenance' => ['warning', 'bi-tools'],
    ];
    [$color, $icon] = $map[$status] ?? ['secondary', 'bi-question-circle'];
    return "<span class=\"badge rounded-pill text-bg-{$color}\"><i class=\"bi {$icon} me-1\"></i>" . ucfirst($status) . "</span>";
}

function formatTanggal($datetime, $format = 'd M Y H:i')
{
    if (!$datetime) return '-';
    return date($format, strtotime($datetime));
}

function trans($key)
{
    return $GLOBALS['lang'][$key] ?? $key;
}