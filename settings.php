<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = trans('settings');
$csrfToken = generateCsrfToken();
$settings = $GLOBALS['app_settings'];
$currentLang = $_SESSION['lang'] ?? ($settings['default_language'] ?? 'id');
$extraScripts = ['assets/js/theme.js'];

$timezoneList = [
    'Asia/Jakarta' => 'WIB - Jakarta',
    'Asia/Makassar' => 'WITA - Makassar',
    'Asia/Jayapura' => 'WIT - Jayapura',
    'Asia/Kuala_Lumpur' => 'Malaysia - Kuala Lumpur',
    'Asia/Singapore' => 'Singapura',
];

include __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success" data-autohide><i class="bi bi-check-circle me-2"></i><?= trans('save_settings') ?> berhasil.</div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert alert-danger" data-autohide><i class="bi bi-exclamation-circle me-2"></i>Terjadi kesalahan.</div>
<?php endif; ?>

<h5 class="fw-bold mb-3"><?= trans('settings') ?></h5>

<div class="row g-3">
    <!-- Preferensi Pribadi: Bahasa & Tema -->
    <div class="col-lg-6">
        <div class="card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-person-gear me-2"></i><?= trans('my_account') ?></h6>
            <form method="POST" action="ajax/preference_action.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('language') ?></label>
                    <select name="language" class="form-select">
                        <option value="id" <?= $currentLang === 'id' ? 'selected' : '' ?>>Bahasa Indonesia</option>
                        <option value="en" <?= $currentLang === 'en' ? 'selected' : '' ?>>English</option>
                        <option value="zh" <?= $currentLang === 'zh' ? 'selected' : '' ?>>中文 (Chinese)</option>
                        <option value="ms" <?= $currentLang === 'ms' ? 'selected' : '' ?>>Bahasa Melayu</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('theme') ?></label>
                    <div class="btn-group w-100" role="group" aria-label="Pilihan tema">
                        <button type="button" class="btn theme-choice <?= $GLOBALS['active_theme'] === 'light' ? 'btn-pg-green active' : 'btn-outline-secondary' ?>" data-theme-choice="light" aria-pressed="<?= $GLOBALS['active_theme'] === 'light' ? 'true' : 'false' ?>">Mode terang</button>
                        <button type="button" class="btn theme-choice <?= $GLOBALS['active_theme'] === 'dark' ? 'btn-pg-green active' : 'btn-outline-secondary' ?>" data-theme-choice="dark" aria-pressed="<?= $GLOBALS['active_theme'] === 'dark' ? 'true' : 'false' ?>">Mode gelap</button>
                    </div>
                    <div class="form-text">Pilih tampilan yang nyaman untuk Anda. Perubahan diterapkan dan disimpan secara langsung.</div>
                </div>
                <button type="submit" class="btn btn-pg-green"><?= trans('save_settings') ?></button>
            </form>
        </div>
    </div>

    <!-- Pengaturan Sistem Global (Admin Saja) -->
    <div class="col-lg-6">
        <div class="card p-3 p-md-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-sliders me-2"></i><?= trans('system_settings') ?></h6>
            <?php if (isAdmin()): ?>
            <form method="POST" action="ajax/settings_action.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('system_name') ?></label>
                    <input type="text" name="system_name" class="form-control" value="<?= e($settings['system_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('auto_refresh_interval') ?></label>
                    <input type="number" name="refresh_interval" min="3" max="300" step="1" class="form-control"
                           value="<?= (int) $settings['refresh_interval'] ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('timezone') ?></label>
                    <select name="timezone" class="form-select">
                        <?php foreach ($timezoneList as $tz => $label): ?>
                            <option value="<?= e($tz) ?>" <?= $settings['timezone'] === $tz ? 'selected' : '' ?>><?= e($label) ?> (<?= e($tz) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <hr>
                <h6 class="fw-bold mb-3 small text-uppercase text-secondary"><i class="bi bi-record-circle me-2"></i>Perekaman Otomatis 24 Jam</h6>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="recording_enabled" id="recordingEnabled"
                        <?= (string) $settings['recording_enabled'] === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="recordingEnabled">Aktifkan perekaman otomatis (nonstop, setiap hari)</label>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Durasi per Segmen Rekaman (menit)</label>
                    <input type="number" name="segment_minutes" min="5" max="1440" step="5" class="form-control"
                           value="<?= (int) $settings['segment_minutes'] ?>" required>
                    <div class="form-text">Rekaman dipecah per segmen ini agar playback per jam lebih mudah dicari. Contoh: 60 menit = 24 file/kamera/hari, 420 menit (7 jam) = ~3-4 file/kamera/hari. Kamera tetap merekam nonstop tanpa jeda; kalau durasi tidak habis membagi 24 jam, titik potong antar file akan sedikit bergeser tiap hari (bukan berarti ada rekaman yang bolong).</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">Simpan Rekaman (hari)</label>
                    <input type="number" name="retention_days" min="1" max="365" step="1" class="form-control"
                           value="<?= (int) $settings['retention_days'] ?>" required>
                    <div class="form-text">Rekaman yang lebih tua dari jumlah hari ini akan otomatis dihapus setiap hari untuk menghemat penyimpanan.</div>
                </div>
                <button type="submit" class="btn btn-pg-green"><?= trans('save_settings') ?></button>
            </form>
            <?php else: ?>
                <div class="text-secondary small mb-3">
                    <i class="bi bi-lock me-1"></i> Hanya Administrator yang dapat mengubah pengaturan sistem global.
                </div>
                <ul class="list-unstyled small text-secondary">
                    <li class="mb-2"><strong><?= trans('system_name') ?>:</strong> <?= e($settings['system_name']) ?></li>
                    <li class="mb-2"><strong><?= trans('auto_refresh_interval') ?>:</strong> <?= (int) $settings['refresh_interval'] ?> detik</li>
                    <li class="mb-2"><strong><?= trans('timezone') ?>:</strong> <?= e($settings['timezone']) ?></li>
                    <li class="mb-2"><strong>Perekaman Otomatis:</strong> <?= (string) $settings['recording_enabled'] === '1' ? 'Aktif' : 'Nonaktif' ?> · segmen <?= (int) $settings['segment_minutes'] ?> menit · simpan <?= (int) $settings['retention_days'] ?> hari</li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>