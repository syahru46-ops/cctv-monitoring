<?php
/**
 * Bootstrap untuk skrip CLI di folder recorder/.
 * Menghubungkan ke database & mengambil pengaturan TANPA memulai session
 * (skrip ini dijalankan lewat command line / Task Scheduler / cron, bukan browser).
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('Skrip ini hanya boleh dijalankan melalui command line (CLI), bukan lewat browser.');
}

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/includes/functions.php';

$database = new Database();
$db = $database->getConnection();
$appSettings = getAllSettings($db);

date_default_timezone_set($appSettings['timezone'] ?? 'Asia/Jakarta');

function recorderLog($message)
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    echo $line . PHP_EOL;
}

/**
 * Kamera dianggap "bisa direkam otomatis" hanya jika punya sumber video nyata
 * (RTSP asli, atau URL HLS .m3u8). Kamera demo yang stream_url-nya berupa
 * gambar placeholder (SVG/JPG statis) dilewati karena tidak ada video untuk direkam.
 */
function recordableSourceUrl(array $camera)
{
    $rtsp = trim($camera['rtsp_url'] ?? '');
    $stream = trim($camera['stream_url'] ?? '');

    if ($rtsp !== '') {
        return ['url' => $rtsp, 'type' => 'rtsp'];
    }
    if ($stream !== '' && preg_match('/\.m3u8(?:[?#].*)?$/i', $stream)) {
        return ['url' => $stream, 'type' => 'hls'];
    }
    return null;
}
