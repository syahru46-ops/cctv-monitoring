<?php
/**
 * scan_new_segments.php
 * ------------------------------------------------------------
 * Memindai folder uploads/recordings/ untuk file hasil rekaman otomatis
 * (dibuat oleh record_camera.php) yang BELUM terdaftar di tabel `recordings`,
 * lalu mendaftarkannya supaya langsung muncul di halaman Playback.
 *
 * Jalankan berulang (mis. tiap 1-2 menit) lewat recorder/run_all.php,
 * atau manual: php recorder/scan_new_segments.php
 */

require_once __DIR__ . '/bootstrap.php';

$recordingsDir = APP_ROOT . '/uploads/recordings';
if (!is_dir($recordingsDir)) {
    exit(0);
}

$camerasStmt = $db->query("SELECT id, name FROM cameras");
$cameraNames = [];
foreach ($camerasStmt->fetchAll() as $cam) {
    $cameraNames[(int) $cam['id']] = $cam['name'];
}

$existingStmt = $db->query("SELECT file_path FROM recordings WHERE source = 'auto'");
$existing = array_flip(array_column($existingStmt->fetchAll(), 'file_path'));

$ffprobe = $appSettings['ffprobe_path'] ?: 'ffprobe';
$insertStmt = $db->prepare(
    "INSERT INTO recordings (camera_id, title, file_path, recorded_at, duration_seconds, file_size_kb, source)
     VALUES (:camera_id, :title, :file_path, :recorded_at, :duration, :size_kb, 'auto')"
);

$files = glob($recordingsDir . '/cam*_*-*-*_*-*-*.mp4');
$added = 0;

foreach ($files as $filePath) {
    $relativePath = 'uploads/recordings/' . basename($filePath);
    if (isset($existing[$relativePath])) {
        continue; // sudah terdaftar
    }

    // Jangan daftarkan file yang masih aktif ditulis ffmpeg (baru diubah < 90 detik lalu)
    if ((time() - filemtime($filePath)) < 90) {
        continue;
    }
    if (filesize($filePath) <= 0) {
        continue; // segmen gagal / kosong
    }

    if (!preg_match('/^cam(\d+)_(\d{4}-\d{2}-\d{2})_(\d{2})-(\d{2})-(\d{2})\.mp4$/', basename($filePath), $m)) {
        continue;
    }
    [$full, $camId, $date, $h, $i, $s] = $m;
    $camId = (int) $camId;
    $recordedAt = "{$date} {$h}:{$i}:{$s}";

    $duration = 0;
    $probeCmd = escapeshellarg($ffprobe) . ' -v error -show_entries format=duration -of csv=p=0 ' . escapeshellarg($filePath);
    $probeOut = shell_exec($probeCmd);
    if ($probeOut !== null && is_numeric(trim($probeOut))) {
        $duration = (int) round((float) trim($probeOut));
    }

    $sizeKb = (int) round(filesize($filePath) / 1024);
    $cameraName = $cameraNames[$camId] ?? ('Kamera #' . $camId);
    $title = $cameraName . ' - ' . date('d M Y H:i', strtotime($recordedAt));

    try {
        $insertStmt->execute([
            'camera_id' => $camId,
            'title' => $title,
            'file_path' => $relativePath,
            'recorded_at' => $recordedAt,
            'duration' => $duration,
            'size_kb' => $sizeKb,
        ]);
        $added++;
        recorderLog("Terdaftar: {$relativePath} ({$cameraName}, " . gmdate('H:i:s', $duration) . ")");
    } catch (Exception $e) {
        recorderLog("Gagal mendaftarkan {$relativePath}: " . $e->getMessage());
    }
}

recorderLog("Pemindaian selesai. {$added} rekaman baru ditambahkan.");
