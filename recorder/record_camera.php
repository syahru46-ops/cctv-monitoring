<?php
/**
 * record_camera.php <camera_id>
 * ------------------------------------------------------------
 * Merekam SATU kamera secara terus-menerus (24 jam nonstop, setiap hari)
 * menggunakan FFmpeg, dipecah menjadi segmen (default 60 menit) yang
 * selaras dengan jam bulat (00:00, 01:00, dst) sehingga setiap hari
 * menghasilkan rekaman yang menutupi 24 jam penuh.
 *
 * Skrip ini TIDAK berhenti sendiri: jika koneksi kamera putus atau
 * ffmpeg berhenti, skrip akan mencoba menyambung ulang otomatis.
 * Jalankan lewat recorder/run_all.php (direkomendasikan), atau langsung:
 *   php recorder/record_camera.php 1
 */

require_once __DIR__ . '/bootstrap.php';

$cameraId = (int) ($argv[1] ?? 0);
if ($cameraId <= 0) {
    fwrite(STDERR, "Penggunaan: php record_camera.php <camera_id>\n");
    exit(1);
}

$recordingsDir = APP_ROOT . '/uploads/recordings';
if (!is_dir($recordingsDir)) {
    mkdir($recordingsDir, 0775, true);
}

recorderLog("Recorder kamera #{$cameraId} dimulai (PID " . getmypid() . ").");

while (true) {
    // Muat ulang data kamera & pengaturan setiap siklus, supaya perubahan lewat
    // halaman Pengaturan / Kelola Kamera langsung berpengaruh saat reconnect berikutnya.
    $stmt = $db->prepare("SELECT * FROM cameras WHERE id = :id");
    $stmt->execute(['id' => $cameraId]);
    $camera = $stmt->fetch();
    $settings = getAllSettings($db);

    if (!$camera) {
        recorderLog("Kamera #{$cameraId} tidak ditemukan (mungkin sudah dihapus). Recorder berhenti.");
        exit(0);
    }
    if ((string) ($settings['recording_enabled'] ?? '1') === '0') {
        recorderLog("Perekaman otomatis dinonaktifkan lewat Pengaturan. Menunggu...");
        sleep(30);
        continue;
    }
    if ($camera['status'] === 'maintenance') {
        recorderLog("Kamera '{$camera['name']}' berstatus maintenance, dilewati sementara.");
        sleep(30);
        continue;
    }

    $source = recordableSourceUrl($camera);
    if (!$source) {
        recorderLog("Kamera '{$camera['name']}' belum punya RTSP/HLS asli (masih placeholder demo) — tidak ada video untuk direkam. Isi kolom RTSP URL / stream_url (.m3u8) di menu Kelola Kamera untuk mengaktifkan perekaman nyata.");
        sleep(60);
        continue;
    }

    $segmentSeconds = max(60, (int) ($settings['segment_minutes'] ?? 60) * 60);
    $ffmpeg = $settings['ffmpeg_path'] ?: 'ffmpeg';
    $outputPattern = $recordingsDir . '/cam' . $cameraId . '_%Y-%m-%d_%H-%M-%S.mp4';

    $inputArgs = $source['type'] === 'rtsp'
        ? ['-rtsp_transport', 'tcp', '-i', $source['url']]
        : ['-i', $source['url']];

    $cmd = array_merge(
        [$ffmpeg, '-y', '-nostdin', '-loglevel', 'warning'],
        $inputArgs,
        [
            '-c', 'copy',
            '-map', '0',
            '-f', 'segment',
            '-segment_time', (string) $segmentSeconds,
            '-segment_atclocktime', '1',
            '-reset_timestamps', '1',
            '-strftime', '1',
            $outputPattern,
        ]
    );

    recorderLog("Menyambung ke kamera '{$camera['name']}' ({$source['type']}) — segmen " . ($segmentSeconds / 60) . " menit...");

    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open($cmd, $descriptors, $pipes, APP_ROOT);

    if (!is_resource($process)) {
        recorderLog("Gagal menjalankan ffmpeg. Pastikan ffmpeg terpasang & path-nya benar di Pengaturan.");
        sleep(30);
        continue;
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[2], false);

    while (true) {
        $status = proc_get_status($process);
        $stderrChunk = stream_get_contents($pipes[2]);
        if ($stderrChunk) {
            foreach (explode("\n", trim($stderrChunk)) as $line) {
                if (trim($line) !== '') recorderLog("[ffmpeg cam{$cameraId}] " . trim($line));
            }
        }
        if (!$status['running']) {
            break;
        }
        // Berhenti lebih awal jika ada request nonaktifkan perekaman
        clearstatcache();
        sleep(2);
    }

    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);

    recorderLog("Koneksi kamera '{$camera['name']}' terputus, mencoba sambung ulang dalam 5 detik...");
    sleep(5);
}
