<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = trans('monitoring');
$cameras = $db->query("SELECT * FROM cameras ORDER BY name ASC")->fetchAll();
$refreshInterval = (int) ($GLOBALS['app_settings']['refresh_interval'] ?? 10);
$extraScripts = ['https://cdn.jsdelivr.net/npm/hls.js@1', 'assets/js/monitoring.js'];

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h5 class="fw-bold mb-0"><?= trans('monitoring') ?></h5>
        <p class="text-secondary small mb-0">
            Auto refresh setiap <?= $refreshInterval ?> detik &middot;
            Terakhir diperbarui: <span id="lastUpdatedTime"><?= date('H:i:s') ?></span>
        </p>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($cameras as $cam): ?>
        <div class="col-sm-6 col-lg-4">
            <div class="cam-card">
                <div class="cam-thumb">
                    <?php if (preg_match('/\.m3u8(?:[?#].*)?$/i', $cam['stream_url'] ?? '')): ?>
                        <video class="cam-stream-video" data-src="<?= e($cam['stream_url']) ?>" muted autoplay playsinline controls aria-label="<?= e($cam['name']) ?>"></video>
                    <?php else: ?>
                        <img src="<?= e($cam['stream_url']) ?>" data-src="<?= e($cam['stream_url']) ?>"
                             class="cam-stream-img" alt="<?= e($cam['name']) ?>">
                    <?php endif; ?>
                    <span class="cam-status-dot
                        <?= $cam['status'] === 'online' ? 'bg-success text-white' : ($cam['status'] === 'maintenance' ? 'bg-warning text-dark' : 'bg-danger text-white') ?>">
                        <i class="bi bi-circle-fill" style="font-size:.5rem;"></i>
                        <?= ucfirst($cam['status']) ?>
                    </span>
                </div>
                <div class="cam-card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="cam-card-title"><?= e($cam['name']) ?></div>
                        <div class="cam-card-loc"><i class="bi bi-geo-alt"></i> <?= e($cam['location']) ?></div>
                    </div>
                    <a href="camera_view.php?id=<?= (int) $cam['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Perbesar">
                        <i class="bi bi-arrows-fullscreen"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (empty($cameras)): ?>
        <div class="col-12"><div class="card p-4 text-center text-secondary"><?= trans('no_data') ?></div></div>
    <?php endif; ?>
</div>

<script>window.autoRefreshInterval = <?= $refreshInterval ?>;</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
