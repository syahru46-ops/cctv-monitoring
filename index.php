<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = trans('dashboard');

// --- Statistik ringkas ---
$totalCameras = $db->query("SELECT COUNT(*) c FROM cameras")->fetch()['c'];
$onlineCameras = $db->query("SELECT COUNT(*) c FROM cameras WHERE status='online'")->fetch()['c'];
$offlineCameras = $db->query("SELECT COUNT(*) c FROM cameras WHERE status IN ('offline','maintenance')")->fetch()['c'];
$totalUsers = $db->query("SELECT COUNT(*) c FROM users")->fetch()['c'];

// --- Data grafik aktivitas kamera (7 hari terakhir) ---
$chartLabels = [];
$chartOnline = [];
$chartMotion = [];
$chartOffline = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i day"));
    $chartLabels[] = date('d M', strtotime($date));

    $stmt = $db->prepare("SELECT event_type, COUNT(*) c FROM camera_activity WHERE DATE(event_time) = :d GROUP BY event_type");
    $stmt->execute(['d' => $date]);
    $counts = ['online' => 0, 'motion' => 0, 'offline' => 0, 'error' => 0];
    while ($row = $stmt->fetch()) {
        $counts[$row['event_type']] = (int) $row['c'];
    }
    $chartOnline[] = $counts['online'];
    $chartMotion[] = $counts['motion'];
    $chartOffline[] = $counts['offline'] + $counts['error'];
}

// --- Aktivitas terbaru ---
$recentActivity = $db->query("
    SELECT ca.*, c.name AS camera_name
    FROM camera_activity ca
    JOIN cameras c ON c.id = ca.camera_id
    ORDER BY ca.event_time DESC
    LIMIT 8
")->fetchAll();

$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js', 'assets/js/dashboard.js'];

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-0">Selamat Datang di CCTV Monitoring Kanwil 2 Pegadaian Pekanbaru</h4>
        <p class="text-secondary mb-0 small">Pusat kendali keamanan dan pemantauan CCTV</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-pg-green"><i class="bi bi-camera-video-fill"></i></div>
            <div>
                <div class="stat-value"><?= $totalCameras ?></div>
                <div class="stat-label"><?= trans('total_cameras') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#198754;"><i class="bi bi-check-circle-fill"></i></div>
            <div>
                <div class="stat-value"><?= $onlineCameras ?></div>
                <div class="stat-label"><?= trans('cameras_online') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dc3545;"><i class="bi bi-x-circle-fill"></i></div>
            <div>
                <div class="stat-value"><?= $offlineCameras ?></div>
                <div class="stat-label"><?= trans('cameras_offline') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#f7941d;"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="stat-value"><?= $totalUsers ?></div>
                <div class="stat-label"><?= trans('total_users') ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3"><?= trans('camera_activity_chart') ?></h6>
            <div style="height:320px;">
                <canvas id="activityChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3"><?= trans('recent_activity') ?></h6>
            <ul class="list-unstyled mb-0" style="max-height:320px; overflow-y:auto;">
                <?php foreach ($recentActivity as $act): ?>
                    <?php
                    $iconMap = ['online' => 'bi-check-circle text-success', 'motion' => 'bi-person-walking text-warning',
                                'offline' => 'bi-x-circle text-danger', 'error' => 'bi-exclamation-triangle text-danger'];
                    $icon = $iconMap[$act['event_type']] ?? 'bi-info-circle';
                    ?>
                    <li class="d-flex gap-2 mb-3">
                        <i class="bi <?= $icon ?> fs-5"></i>
                        <div>
                            <div class="small fw-medium"><?= e($act['camera_name']) ?></div>
                            <div class="small text-secondary"><?= e($act['description']) ?></div>
                            <div class="small text-secondary"><?= formatTanggal($act['event_time']) ?></div>
                        </div>
                    </li>
                <?php endforeach; ?>
                <?php if (empty($recentActivity)): ?>
                    <li class="text-secondary small"><?= trans('no_data') ?></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<script>
    window.chartLabels = <?= json_encode($chartLabels) ?>;
    window.chartOnline = <?= json_encode($chartOnline) ?>;
    window.chartMotion = <?= json_encode($chartMotion) ?>;
    window.chartOffline = <?= json_encode($chartOffline) ?>;
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
