<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin(); // Pengaturan sistem global hanya boleh diubah oleh admin

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirect('../settings.php?error=csrf');
}

$systemName = trim($_POST['system_name'] ?? '');
$refreshInterval = (int) ($_POST['refresh_interval'] ?? 10);
$timezone = trim($_POST['timezone'] ?? 'Asia/Jakarta');
$recordingEnabled = isset($_POST['recording_enabled']) ? '1' : '0';
$segmentMinutes = (int) ($_POST['segment_minutes'] ?? 420);
$retentionDays = (int) ($_POST['retention_days'] ?? 30);

if ($systemName === '') $systemName = 'Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru';
if ($refreshInterval < 3) $refreshInterval = 3;
if ($refreshInterval > 300) $refreshInterval = 300;
if ($segmentMinutes < 5) $segmentMinutes = 5;
if ($segmentMinutes > 1440) $segmentMinutes = 1440;
if ($retentionDays < 1) $retentionDays = 1;
if ($retentionDays > 365) $retentionDays = 365;

updateSetting($db, 'system_name', $systemName);
updateSetting($db, 'refresh_interval', $refreshInterval);
updateSetting($db, 'timezone', $timezone);
updateSetting($db, 'recording_enabled', $recordingEnabled);
updateSetting($db, 'segment_minutes', $segmentMinutes);
updateSetting($db, 'retention_days', $retentionDays);

redirect('../settings.php?success=sistem');