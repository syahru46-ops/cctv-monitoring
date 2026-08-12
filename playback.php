<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = trans('playback');
$cameras = $db->query("SELECT id, name FROM cameras ORDER BY name ASC")->fetchAll();

$selectedCamera = $_GET['camera_id'] ?? '';
// Playback tampil per tanggal — default ke HARI INI kalau belum dipilih,
// supaya rekaman 24 jam hari berjalan langsung terlihat saat halaman dibuka.
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$extraScripts = ['https://cdn.jsdelivr.net/npm/hls.js@1'];

$sql = "SELECT r.*, c.name AS camera_name FROM recordings r JOIN cameras c ON c.id = r.camera_id WHERE 1=1";
$params = [];
if ($selectedCamera !== '') {
    $sql .= " AND r.camera_id = :camera_id";
    $params['camera_id'] = (int) $selectedCamera;
}
if ($selectedDate !== '') {
    $sql .= " AND DATE(r.recorded_at) = :d";
    $params['d'] = $selectedDate;
}
// Urut naik (pagi -> malam) supaya alur pemutaran mengikuti jam 00:00-23:59 pada tanggal terpilih
$sql .= " ORDER BY r.recorded_at ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$recordings = $stmt->fetchAll();

// Total durasi rekaman yang tersedia pada tanggal terpilih, untuk indikator cakupan 24 jam
$coveredSeconds = array_sum(array_column($recordings, 'duration_seconds'));

// Data segmen untuk linimasa visual (persen posisi & lebar terhadap 24 jam)
$timelineSegments = [];
foreach ($recordings as $rec) {
    $ts = strtotime($rec['recorded_at']);
    $secondsSinceMidnight = $ts - strtotime(date('Y-m-d 00:00:00', $ts));
    $duration = max(1, (int) $rec['duration_seconds']);
    $timelineSegments[] = [
        'left' => round($secondsSinceMidnight / 86400 * 100, 3),
        'width' => round(min($duration, 86400 - $secondsSinceMidnight) / 86400 * 100, 3),
        'start' => date('H:i', $ts),
        'file' => $rec['file_path'],
        'title' => $rec['title'],
        'camera' => $rec['camera_name'],
        'secondsSinceMidnight' => $secondsSinceMidnight,
        'duration' => $duration,
    ];
}

include __DIR__ . '/includes/header.php';
?>

<div class="mb-3">
    <h5 class="fw-bold mb-0"><?= trans('playback') ?></h5>
</div>

<div class="card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-medium"><?= trans('select_camera') ?></label>
            <select name="camera_id" class="form-select">
                <option value="">-- Semua Kamera --</option>
                <?php foreach ($cameras as $cam): ?>
                    <option value="<?= (int) $cam['id'] ?>" <?= (string) $selectedCamera === (string) $cam['id'] ? 'selected' : '' ?>>
                        <?= e($cam['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-medium"><?= trans('select_date') ?></label>
            <input type="date" name="date" class="form-control" value="<?= e($selectedDate) ?>" max="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-pg-green w-100"><i class="bi bi-search me-1"></i><?= trans('search') ?></button>
        </div>
        <div class="col-md-3 text-md-end">
            <div class="small text-secondary">
                Cakupan rekaman tanggal ini:
                <strong><?= gmdate('H:i', $coveredSeconds) ?></strong> / 24:00 jam
            </div>
        </div>
    </form>
</div>

<?php if ($selectedDate !== ''): ?>
<div class="card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="fw-medium small"><i class="bi bi-clock-history me-1"></i>Linimasa 24 Jam — <?= e(formatTanggal($selectedDate, 'd F Y')) ?></div>
        <div class="small text-secondary">Klik pada linimasa untuk langsung memutar rekaman jam tersebut</div>
    </div>
    <div id="dayTimeline" class="day-timeline" role="button" tabindex="0">
        <?php for ($h = 0; $h <= 24; $h += 2): ?>
            <span class="day-timeline-tick" style="left:<?= round($h / 24 * 100, 3) ?>%"><?= str_pad((string) $h, 2, '0', STR_PAD_LEFT) ?></span>
        <?php endfor; ?>
        <?php foreach ($timelineSegments as $seg): ?>
            <div class="day-timeline-seg"
                 style="left:<?= $seg['left'] ?>%; width:<?= max($seg['width'], 0.3) ?>%;"
                 title="<?= e($seg['camera'] . ' · ' . $seg['start']) ?>"></div>
        <?php endforeach; ?>
    </div>
    <?php if (empty($timelineSegments)): ?>
        <div class="text-secondary small mt-2"><?= trans('no_data') ?> — belum ada rekaman otomatis untuk tanggal ini.</div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card p-0" style="overflow:hidden;">
            <video id="playbackPlayer" class="w-100" style="background:#000; aspect-ratio:16/9;" controls poster="assets/img/demo/cam-placeholder.svg">
                Browser Anda tidak mendukung pemutar video.
            </video>
            <div class="p-3 d-flex justify-content-between align-items-center">
                <div id="nowPlayingTitle" class="fw-medium">Pilih salah satu rekaman di daftar atau linimasa untuk memutar</div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="autoContinueToggle" checked>
                    <label class="form-check-label small" for="autoContinueToggle">Lanjut otomatis</label>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card p-0">
            <div class="table-responsive" style="max-height:480px; overflow-y:auto;">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Rekaman</th>
                            <th><?= trans('duration') ?></th>
                            <th class="text-end pe-3"><?= trans('action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recordings as $i => $rec): ?>
                        <tr id="recRow<?= (int) $i ?>">
                            <td class="ps-3">
                                <div class="fw-medium small"><?= e($rec['title']) ?></div>
                                <div class="text-secondary small"><?= e($rec['camera_name']) ?> &middot; <?= formatTanggal($rec['recorded_at']) ?></div>
                            </td>
                            <td class="small"><?= gmdate('i:s', (int) $rec['duration_seconds']) ?></td>
                            <td class="text-end pe-3">
                                <button class="btn btn-sm btn-pg-green"
                                    onclick="playRecordingAt(<?= (int) $i ?>)">
                                    <i class="bi bi-play-fill"></i>
                                </button>
                                <a href="<?= e($rec['file_path']) ?>" download class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-download"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recordings)): ?>
                            <tr><td colspan="3" class="text-center text-secondary py-4"><?= trans('no_data') ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Daftar rekaman tanggal terpilih, urut kronologis 00:00 -> 23:59, dipakai untuk
// linimasa 24 jam dan pemutaran berkelanjutan (segmen berikutnya main otomatis).
const playbackQueue = <?= json_encode(array_values(array_map(function ($rec, $i) {
    return [
        'index' => $i,
        'file' => $rec['file_path'],
        'title' => $rec['title'] . ' — ' . formatTanggal($rec['recorded_at'], 'H:i'),
    ];
}, $recordings, array_keys($recordings)))) ?>;

const player = document.getElementById('playbackPlayer');
const nowPlayingTitle = document.getElementById('nowPlayingTitle');
const autoContinueToggle = document.getElementById('autoContinueToggle');
let currentIndex = -1;

function highlightRow(index) {
    document.querySelectorAll('[id^="recRow"]').forEach(r => r.classList.remove('table-active'));
    const row = document.getElementById('recRow' + index);
    if (row) row.classList.add('table-active');
}

function loadSource(path) {
    if (window.playbackHls) {
        window.playbackHls.destroy();
        window.playbackHls = null;
    }
    if (/\.m3u8(?:[?#].*)?$/i.test(path) && window.Hls && window.Hls.isSupported()) {
        window.playbackHls = new window.Hls({ enableWorker: true, lowLatencyMode: true });
        window.playbackHls.loadSource(path);
        window.playbackHls.attachMedia(player);
        window.playbackHls.on(window.Hls.Events.MANIFEST_PARSED, () => player.play().catch(() => {}));
    } else {
        player.src = path;
        player.load();
        player.play().catch(() => {});
    }
}

function playRecordingAt(index) {
    const item = playbackQueue[index];
    if (!item) return;
    currentIndex = index;
    loadSource(item.file);
    nowPlayingTitle.textContent = item.title;
    highlightRow(index);
}
// Dipakai tombol lama (kompatibilitas), tetap arahkan ke fungsi baru bila dipanggil dengan path
function playRecording(path, title) {
    const idx = playbackQueue.findIndex(q => q.file === path);
    if (idx >= 0) { playRecordingAt(idx); return; }
    loadSource(path);
    nowPlayingTitle.textContent = title;
}

// Lanjut otomatis ke segmen berikutnya saat video selesai -> memutar seolah 24 jam nonstop
player.addEventListener('ended', () => {
    if (!autoContinueToggle.checked) return;
    if (currentIndex >= 0 && currentIndex < playbackQueue.length - 1) {
        playRecordingAt(currentIndex + 1);
    }
});

// Klik pada linimasa -> cari segmen yang mencakup jam tsb & mulai putar dari offset yang tepat
const timelineEl = document.getElementById('dayTimeline');
const segmentsData = <?= json_encode(array_values($timelineSegments)) ?>;
if (timelineEl) {
    timelineEl.addEventListener('click', (e) => {
        const rect = timelineEl.getBoundingClientRect();
        const ratio = Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width));
        const clickedSeconds = Math.round(ratio * 86400);

        let match = null;
        for (const seg of segmentsData) {
            if (clickedSeconds >= seg.secondsSinceMidnight && clickedSeconds <= seg.secondsSinceMidnight + seg.duration) {
                match = seg;
                break;
            }
        }
        if (!match) return;
        const qIndex = playbackQueue.findIndex(q => q.file === match.file);
        playRecordingAt(qIndex >= 0 ? qIndex : 0);
        const offset = clickedSeconds - match.secondsSinceMidnight;
        player.addEventListener('loadedmetadata', function seekOnce() {
            player.currentTime = Math.max(0, offset);
            player.removeEventListener('loadedmetadata', seekOnce);
        });
    });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
