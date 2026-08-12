<?php
/**
 * run_all.php
 * ------------------------------------------------------------
 * INI SKRIP UTAMA yang harus dijalankan 24/7 (lihat recorder/README.md
 * untuk cara membuatnya berjalan otomatis lewat Task Scheduler/systemd).
 *
 * Tugasnya:
 *  1. Menjalankan satu proses record_camera.php untuk setiap kamera yang
 *     punya sumber video nyata (RTSP/HLS), dan menghidupkannya kembali
 *     otomatis kalau proses itu mati/koneksi putus.
 *  2. Secara berkala menjalankan scan_new_segments.php supaya rekaman baru
 *     langsung muncul di halaman Playback.
 *  3. Sekali sehari menjalankan cleanup_old_recordings.php supaya rekaman
 *     yang sudah melewati masa simpan otomatis dibuang.
 *
 * Jalankan: php recorder/run_all.php
 * Hentikan: Ctrl+C (atau hentikan lewat Task Scheduler/systemd)
 */

require_once __DIR__ . '/bootstrap.php';

$logsDir = APP_ROOT . '/uploads/recordings/logs';
if (!is_dir($logsDir)) {
    mkdir($logsDir, 0775, true);
}

$phpBinary = PHP_BINARY ?: 'php';
$recordScript = __DIR__ . '/record_camera.php';
$scanScript = __DIR__ . '/scan_new_segments.php';
$cleanupScript = __DIR__ . '/cleanup_old_recordings.php';

/** @var array<int, resource> $processes */
$processes = [];
$lastScan = 0;
$lastCleanupDate = null;

recorderLog("=== run_all.php dimulai — perekaman otomatis 24/7 aktif ===");

while (true) {
    $settings = getAllSettings($db);

    if ((string) ($settings['recording_enabled'] ?? '1') === '1') {
        $cameras = $db->query("SELECT * FROM cameras WHERE status <> 'maintenance'")->fetchAll();

        $activeIds = [];
        foreach ($cameras as $camera) {
            if (!recordableSourceUrl($camera)) {
                continue; // kamera demo/placeholder tanpa RTSP/HLS asli — lewati
            }
            $activeIds[] = (int) $camera['id'];

            $needsStart = !isset($processes[$camera['id']]);
            if (!$needsStart) {
                $status = proc_get_status($processes[$camera['id']]);
                $needsStart = !$status['running'];
            }

            if ($needsStart) {
                $logFile = $logsDir . '/cam' . $camera['id'] . '.log';
                $descriptors = [
                    0 => ['pipe', 'r'],
                    1 => ['file', $logFile, 'a'],
                    2 => ['file', $logFile, 'a'],
                ];
                $cmd = [$phpBinary, $recordScript, (string) $camera['id']];
                $proc = proc_open($cmd, $descriptors, $pipes, APP_ROOT);
                if (is_resource($proc)) {
                    fclose($pipes[0]);
                    $processes[$camera['id']] = $proc;
                    recorderLog("Recorder untuk '{$camera['name']}' (ID {$camera['id']}) dijalankan — log: {$logFile}");
                } else {
                    recorderLog("GAGAL menjalankan recorder untuk '{$camera['name']}'.");
                }
            }
        }

        // Hentikan recorder untuk kamera yang sudah dihapus/di-maintenance-kan
        foreach (array_keys($processes) as $camId) {
            if (!in_array($camId, $activeIds, true)) {
                $status = proc_get_status($processes[$camId]);
                if ($status['running']) {
                    proc_terminate($processes[$camId]);
                    recorderLog("Recorder kamera ID {$camId} dihentikan (nonaktif/maintenance/dihapus).");
                }
                unset($processes[$camId]);
            }
        }
    }

    // Indeks rekaman baru tiap ~60 detik supaya cepat muncul di Playback
    if (time() - $lastScan >= 60) {
        include $scanScript;
        $lastScan = time();
    }

    // Bersihkan rekaman kedaluwarsa sekali per hari
    $today = date('Y-m-d');
    if ($lastCleanupDate !== $today) {
        include $cleanupScript;
        $lastCleanupDate = $today;
    }

    sleep(15);
}
