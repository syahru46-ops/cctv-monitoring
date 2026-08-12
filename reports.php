<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = 'Laporan Aktivitas Kamera';
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$cameraId = filter_input(INPUT_GET, 'camera_id', FILTER_VALIDATE_INT) ?: 0;
$eventType = $_GET['event_type'] ?? '';
$allowedTypes = ['online', 'offline', 'motion', 'error'];

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) $endDate = date('Y-m-d');
if ($startDate > $endDate) [$startDate, $endDate] = [$endDate, $startDate];
if (!in_array($eventType, $allowedTypes, true)) $eventType = '';

$cameras = $db->query('SELECT id, name FROM cameras ORDER BY name')->fetchAll();
$sql = 'SELECT ca.event_type, ca.description, ca.event_time, c.name AS camera_name, c.location
        FROM camera_activity ca JOIN cameras c ON c.id = ca.camera_id
        WHERE ca.event_time >= :start_date AND ca.event_time < DATE_ADD(:end_date, INTERVAL 1 DAY)';
$params = ['start_date' => $startDate, 'end_date' => $endDate];
if ($cameraId) { $sql .= ' AND ca.camera_id = :camera_id'; $params['camera_id'] = $cameraId; }
if ($eventType) { $sql .= ' AND ca.event_type = :event_type'; $params['event_type'] = $eventType; }
$sql .= ' ORDER BY ca.event_time DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$activities = $stmt->fetchAll();

$typeLabels = ['online' => 'Online', 'offline' => 'Offline', 'motion' => 'Deteksi Gerakan', 'error' => 'Gangguan'];
$reportRows = array_map(static function ($activity) use ($typeLabels) {
    return [
        'Waktu' => formatTanggal($activity['event_time'], 'd M Y H:i:s'),
        'Kamera' => $activity['camera_name'],
        'Lokasi' => $activity['location'] ?: '-',
        'Aktivitas' => $typeLabels[$activity['event_type']] ?? ucfirst($activity['event_type']),
        'Keterangan' => $activity['description'] ?: '-',
    ];
}, $activities);
$extraScripts = [
    'https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js',
    'https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js',
    'https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js',
    'assets/js/reports.js',
];
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Aktivitas Kamera</h4>
        <p class="text-secondary small mb-0">Buat dan unduh riwayat aktivitas kamera dalam format PDF, Excel, atau CSV.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-danger" type="button" data-export="pdf"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</button>
        <button class="btn btn-outline-success" type="button" data-export="excel"><i class="bi bi-file-earmark-excel me-1"></i>Excel</button>
        <button class="btn btn-outline-primary" type="button" data-export="csv"><i class="bi bi-filetype-csv me-1"></i>CSV</button>
    </div>
</div>

<div class="card p-3 p-md-4 mb-3">
    <form class="row g-3 align-items-end" method="GET">
        <div class="col-sm-6 col-lg-2">
            <label for="start_date" class="form-label small fw-medium">Tanggal mulai</label>
            <input id="start_date" type="date" name="start_date" class="form-control" value="<?= e($startDate) ?>">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="end_date" class="form-label small fw-medium">Tanggal akhir</label>
            <input id="end_date" type="date" name="end_date" class="form-control" value="<?= e($endDate) ?>">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="camera_id" class="form-label small fw-medium">Kamera</label>
            <select id="camera_id" name="camera_id" class="form-select">
                <option value="">Semua kamera</option>
                <?php foreach ($cameras as $camera): ?>
                    <option value="<?= (int) $camera['id'] ?>" <?= $cameraId === (int) $camera['id'] ? 'selected' : '' ?>><?= e($camera['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="event_type" class="form-label small fw-medium">Jenis aktivitas</label>
            <select id="event_type" name="event_type" class="form-select">
                <option value="">Semua aktivitas</option>
                <?php foreach ($typeLabels as $type => $label): ?>
                    <option value="<?= e($type) ?>" <?= $eventType === $type ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2 d-grid">
            <button class="btn btn-pg-green" type="submit"><i class="bi bi-funnel me-1"></i>Terapkan Filter</button>
        </div>
    </form>
</div>

<div class="card overflow-hidden">
    <div class="d-flex justify-content-between align-items-center px-3 px-md-4 py-3 border-bottom">
        <span class="fw-medium">Data aktivitas</span>
        <span class="badge text-bg-secondary"><?= count($activities) ?> aktivitas</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="reportTable">
            <thead><tr><th>Waktu</th><th>Kamera</th><th>Lokasi</th><th>Aktivitas</th><th>Keterangan</th></tr></thead>
            <tbody>
            <?php foreach ($activities as $activity): ?>
                <tr>
                    <td class="small text-nowrap"><?= e(formatTanggal($activity['event_time'], 'd M Y H:i:s')) ?></td>
                    <td class="fw-medium small"><?= e($activity['camera_name']) ?></td>
                    <td class="small"><?= e($activity['location'] ?: '-') ?></td>
                    <td><span class="badge text-bg-<?= $activity['event_type'] === 'online' ? 'success' : ($activity['event_type'] === 'motion' ? 'warning' : 'danger') ?>"><?= e($typeLabels[$activity['event_type']]) ?></span></td>
                    <td class="small"><?= e($activity['description'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$activities): ?><tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada aktivitas untuk filter yang dipilih.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
window.cameraReport = <?= json_encode([
    'rows' => $reportRows,
    'title' => 'Laporan Aktivitas Kamera',
    'period' => formatTanggal($startDate, 'd M Y') . ' - ' . formatTanggal($endDate, 'd M Y'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
