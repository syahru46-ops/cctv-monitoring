<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = trans('cameras');
$cameras = $db->query("SELECT c.*, u.full_name AS added_by_name FROM cameras c LEFT JOIN users u ON u.id = c.added_by ORDER BY c.id DESC")->fetchAll();
$csrfToken = generateCsrfToken();

include __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success" data-autohide><i class="bi bi-check-circle me-2"></i>Data kamera berhasil diproses.</div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert alert-danger" data-autohide><i class="bi bi-exclamation-circle me-2"></i>Terjadi kesalahan, silakan periksa kembali data Anda.</div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h5 class="fw-bold mb-0"><?= trans('cameras') ?></h5>
    <button class="btn btn-pg-green" data-bs-toggle="modal" data-bs-target="#cameraModal" onclick="openAddModal()">
        <i class="bi bi-plus-lg me-1"></i><?= trans('add_camera') ?>
    </button>
</div>

<div class="card p-0">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3"><?= trans('camera_name') ?></th>
                    <th><?= trans('location') ?></th>
                    <th><?= trans('ip_address') ?></th>
                    <th><?= trans('status') ?></th>
                    <th>Ditambahkan Oleh</th>
                    <th class="text-end pe-3"><?= trans('action') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cameras as $cam): ?>
                <tr>
                    <td class="ps-3 fw-medium"><?= e($cam['name']) ?></td>
                    <td><?= e($cam['location']) ?></td>
                    <td><?= e($cam['ip_address']) ?>:<?= e($cam['port']) ?></td>
                    <td><?= statusBadge($cam['status']) ?></td>
                    <td class="text-secondary small"><?= e($cam['added_by_name'] ?? '-') ?></td>
                    <td class="text-end pe-3">
                        <button class="btn btn-sm btn-outline-secondary" title="<?= trans('edit') ?>"
                            onclick='openEditModal(<?= json_encode($cam) ?>)'>
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" action="ajax/camera_action.php" class="d-inline" data-confirm="<?= trans('confirm_delete') ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $cam['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= trans('delete') ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($cameras)): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4"><?= trans('no_data') ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah/Ubah Kamera -->
<div class="modal fade" id="cameraModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="ajax/camera_action.php" class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="cameraModalTitle"><?= trans('add_camera') ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="cameraId" value="">

                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('camera_name') ?></label>
                    <input type="text" name="name" id="cameraName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('location') ?></label>
                    <input type="text" name="location" id="cameraLocation" class="form-control">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <label class="form-label small fw-medium"><?= trans('ip_address') ?></label>
                        <input type="text" name="ip_address" id="cameraIp" class="form-control" placeholder="192.168.1.100">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-medium"><?= trans('port') ?></label>
                        <input type="text" name="port" id="cameraPort" class="form-control" placeholder="554" value="554">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('rtsp_url') ?></label>
                    <input type="text" name="rtsp_url" id="cameraRtsp" class="form-control" placeholder="rtsp://192.168.1.100:554/stream1">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium">URL Stream Browser (HLS/MJPEG)</label>
                    <input type="url" name="stream_url" id="cameraStream" class="form-control" placeholder="https://server.example/live/stream.m3u8">
                    <div class="form-text">Gunakan URL HLS (.m3u8) atau URL gambar/MJPEG. RTSP tidak dapat diputar langsung oleh browser.</div>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-medium"><?= trans('status') ?></label>
                    <select name="status" id="cameraStatus" class="form-select">
                        <option value="online">Online</option>
                        <option value="offline">Offline</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= trans('cancel') ?></button>
                <button type="submit" class="btn btn-pg-green"><?= trans('save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('cameraModalTitle').textContent = '<?= trans('add_camera') ?>';
    document.getElementById('formAction').value = 'add';
    document.getElementById('cameraId').value = '';
    document.getElementById('cameraName').value = '';
    document.getElementById('cameraLocation').value = '';
    document.getElementById('cameraIp').value = '';
    document.getElementById('cameraPort').value = '554';
    document.getElementById('cameraRtsp').value = '';
    document.getElementById('cameraStream').value = '';
    document.getElementById('cameraStatus').value = 'offline';
}

function openEditModal(cam) {
    document.getElementById('cameraModalTitle').textContent = '<?= trans('edit_camera') ?>';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('cameraId').value = cam.id;
    document.getElementById('cameraName').value = cam.name;
    document.getElementById('cameraLocation').value = cam.location || '';
    document.getElementById('cameraIp').value = cam.ip_address || '';
    document.getElementById('cameraPort').value = cam.port || '554';
    document.getElementById('cameraRtsp').value = cam.rtsp_url || '';
    document.getElementById('cameraStream').value = cam.stream_url || '';
    document.getElementById('cameraStatus').value = cam.status;
    new bootstrap.Modal(document.getElementById('cameraModal')).show();
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
