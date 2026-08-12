<?php
/**
 * cleanup_old_recordings.php
 * ------------------------------------------------------------
 * Menghapus rekaman (file + baris database) yang lebih tua dari
 * pengaturan "Simpan Rekaman (hari)" di menu Pengaturan (retention_days).
 * Ini yang membuat sistem terasa "merekam ulang" tiap hari secara berputar:
 * rekaman baru terus ditambahkan tiap 24 jam, rekaman yang sudah lewat masa
 * simpannya otomatis dibuang supaya disk tidak penuh.
 *
 * Jalankan sekali sehari lewat Task Scheduler (Windows) / cron (Linux):
 *   php recorder/cleanup_old_recordings.php
 */

require_once __DIR__ . '/bootstrap.php';

$retentionDays = max(1, (int) ($appSettings['retention_days'] ?? 30));
$cutoff = date('Y-m-d H:i:s', strtotime("-{$retentionDays} days"));

$stmt = $db->prepare("SELECT id, file_path FROM recordings WHERE recorded_at < :cutoff AND source = 'auto'");
$stmt->execute(['cutoff' => $cutoff]);
$old = $stmt->fetchAll();

if (empty($old)) {
    recorderLog("Tidak ada rekaman auto yang lebih tua dari {$retentionDays} hari.");
    exit(0);
}

$deleteStmt = $db->prepare("DELETE FROM recordings WHERE id = :id");
$deletedCount = 0;

foreach ($old as $rec) {
    $fullPath = APP_ROOT . '/' . $rec['file_path'];
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
    $deleteStmt->execute(['id' => $rec['id']]);
    $deletedCount++;
}

recorderLog("Selesai. {$deletedCount} rekaman lebih tua dari {$retentionDays} hari telah dihapus (batas: {$cutoff}).");
