<?php
require_once __DIR__ . '/../config/config.php';
requireLogin(); // Admin & user sama-sama boleh mengelola daftar kamera

$action = $_POST['action'] ?? '';

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirect('../cameras.php?error=csrf');
}

if ($action === 'add' || $action === 'edit') {
    $name = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $ip = trim($_POST['ip_address'] ?? '');
    $port = trim($_POST['port'] ?? '554');
    $rtsp = trim($_POST['rtsp_url'] ?? '');
    $stream = trim($_POST['stream_url'] ?? '');
    $status = $_POST['status'] ?? 'offline';
    $allowedStatus = ['online', 'offline', 'maintenance'];
    if (!in_array($status, $allowedStatus, true)) $status = 'offline';

    if ($name === '') {
        redirect('../cameras.php?error=validasi');
    }

    if ($action === 'add') {
        $stmt = $db->prepare("INSERT INTO cameras (name, location, ip_address, port, rtsp_url, stream_url, snapshot_url, status, added_by)
                               VALUES (:name, :location, :ip, :port, :rtsp, :stream, :snap, :status, :uid)");
        $stmt->execute([
            'name' => $name, 'location' => $location, 'ip' => $ip, 'port' => $port,
            'rtsp' => $rtsp, 'stream' => $stream ?: 'assets/img/demo/cam-placeholder.svg',
            'snap' => $stream ?: 'assets/img/demo/cam-placeholder.svg', 'status' => $status, 'uid' => $_SESSION['user_id'],
        ]);
        $newId = $db->lastInsertId();
        $log = $db->prepare("INSERT INTO camera_activity (camera_id, event_type, description) VALUES (:id, :type, :desc)");
        $log->execute(['id' => $newId, 'type' => $status === 'online' ? 'online' : 'offline', 'desc' => 'Kamera baru ditambahkan']);
        redirect('../cameras.php?success=tambah');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $db->prepare("UPDATE cameras SET name=:name, location=:location, ip_address=:ip, port=:port,
                               rtsp_url=:rtsp, stream_url=:stream, snapshot_url=:snap, status=:status WHERE id=:id");
        $stmt->execute([
            'name' => $name, 'location' => $location, 'ip' => $ip, 'port' => $port,
            'rtsp' => $rtsp, 'stream' => $stream ?: 'assets/img/demo/cam-placeholder.svg',
            'snap' => $stream ?: 'assets/img/demo/cam-placeholder.svg', 'status' => $status, 'id' => $id,
        ]);
        redirect('../cameras.php?success=ubah');
    }
} elseif ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM cameras WHERE id = :id");
    $stmt->execute(['id' => $id]);
    redirect('../cameras.php?success=hapus');
} else {
    redirect('../cameras.php');
}
