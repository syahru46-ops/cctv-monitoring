<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM cameras WHERE id = :id");
$stmt->execute(['id' => $id]);
$cam = $stmt->fetch();

if (!$cam) {
    redirect('monitoring.php');
}

$pageTitle = $cam['name'];
$refreshInterval = (int) ($GLOBALS['app_settings']['refresh_interval'] ?? 10);
$extraScripts = ['https://cdn.jsdelivr.net/npm/hls.js@1', 'assets/js/monitoring.js'];

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="monitoring.php" class="btn btn-icon"><i class="bi bi-arrow-left fs-5"></i></a>
    <div>
        <h5 class="fw-bold mb-0"><?= e($cam['name']) ?></h5>
        <p class="text-secondary small mb-0"><i class="bi bi-geo-alt"></i> <?= e($cam['location']) ?></p>
    </div>
    <div class="ms-auto"><?= statusBadge($cam['status']) ?></div>
</div>

<div class="card p-3">
    <div class="cam-thumb" style="border-radius:.6rem; overflow:hidden;">
        <?php if (preg_match('/\.m3u8(?:[?#].*)?$/i', $cam['stream_url'] ?? '')): ?>
            <video class="cam-stream-video w-100" data-src="<?= e($cam['stream_url']) ?>" muted autoplay playsinline controls aria-label="<?= e($cam['name']) ?>"></video>
        <?php else: ?>
            <img src="<?= e($cam['stream_url']) ?>" data-src="<?= e($cam['stream_url']) ?>" class="cam-stream-img w-100" alt="<?= e($cam['name']) ?>">
        <?php endif; ?>
    </div>
    <div class="row g-3 mt-1 small text-secondary">
        <div class="col-md-4"><strong><?= trans('ip_address') ?>:</strong> <?= e($cam['ip_address']) ?>:<?= e($cam['port']) ?></div>
        <div class="col-md-4"><strong><?= trans('rtsp_url') ?>:</strong> <?= e($cam['rtsp_url']) ?></div>
        <div class="col-md-4">Terakhir diperbarui: <span id="lastUpdatedTime"><?= date('H:i:s') ?></span></div>
    </div>
</div>

<script>window.autoRefreshInterval = <?= $refreshInterval ?>;</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
