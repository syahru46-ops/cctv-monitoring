<?php
require_once __DIR__ . '/config/config.php';
requireAdmin();

$pageTitle = trans('users');
$users = $db->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();
$csrfToken = generateCsrfToken();

include __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success" data-autohide><i class="bi bi-check-circle me-2"></i>Data pengguna berhasil diproses.</div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert alert-danger" data-autohide>
        <i class="bi bi-exclamation-circle me-2"></i>
        <?php if ($_GET['error'] === 'duplikat'): ?>Nama pengguna sudah digunakan.
        <?php elseif ($_GET['error'] === 'diri_sendiri'): ?>Anda tidak dapat menghapus akun Anda sendiri.
        <?php else: ?>Terjadi kesalahan, silakan periksa kembali data Anda.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h5 class="fw-bold mb-0"><?= trans('users') ?></h5>
    <button class="btn btn-pg-green" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openAddUserModal()">
        <i class="bi bi-plus-lg me-1"></i><?= trans('add_user') ?>
    </button>
</div>

<div class="card p-0">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-3"><?= trans('username') ?></th>
                    <th><?= trans('full_name') ?></th>
                    <th><?= trans('role') ?></th>
                    <th><?= trans('status') ?></th>
                    <th><?= trans('last_login') ?></th>
                    <th class="text-end pe-3"><?= trans('action') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td class="ps-3 fw-medium"><?= e($u['username']) ?></td>
                    <td><?= e($u['full_name']) ?></td>
                    <td>
                        <span class="badge rounded-pill text-bg-<?= $u['role'] === 'admin' ? 'dark' : 'secondary' ?>">
                            <?= trans($u['role']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill text-bg-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>">
                            <?= trans($u['status']) ?>
                        </span>
                    </td>
                    <td class="small text-secondary"><?= formatTanggal($u['last_login']) ?></td>
                    <td class="text-end pe-3">
                        <button class="btn btn-sm btn-outline-secondary" title="<?= trans('edit') ?>"
                            onclick='openEditUserModal(<?= json_encode($u) ?>)'>
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                        <form method="POST" action="ajax/user_action.php" class="d-inline" data-confirm="<?= trans('confirm_delete') ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= trans('delete') ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah/Ubah Pengguna -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="ajax/user_action.php" class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="userModalTitle"><?= trans('add_user') ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" id="userFormAction" value="add">
                <input type="hidden" name="id" id="userId" value="">

                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('username') ?></label>
                    <input type="text" name="username" id="userUsername" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('full_name') ?></label>
                    <input type="text" name="full_name" id="userFullName" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('email') ?></label>
                    <input type="email" name="email" id="userEmail" class="form-control">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-medium"><?= trans('role') ?></label>
                        <select name="role" id="userRole" class="form-select">
                            <option value="user"><?= trans('user') ?></option>
                            <option value="admin"><?= trans('admin') ?></option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium"><?= trans('status') ?></label>
                        <select name="status" id="userStatus" class="form-select">
                            <option value="active"><?= trans('active') ?></option>
                            <option value="inactive"><?= trans('inactive') ?></option>
                        </select>
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-medium"><?= trans('password') ?>
                        <span class="text-secondary" id="passwordHint">(kosongkan jika tidak ingin mengubah)</span>
                    </label>
                    <input type="password" name="password" id="userPassword" class="form-control">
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
function openAddUserModal() {
    document.getElementById('userModalTitle').textContent = '<?= trans('add_user') ?>';
    document.getElementById('userFormAction').value = 'add';
    document.getElementById('userId').value = '';
    document.getElementById('userUsername').removeAttribute('readonly');
    document.getElementById('userUsername').value = '';
    document.getElementById('userFullName').value = '';
    document.getElementById('userEmail').value = '';
    document.getElementById('userRole').value = 'user';
    document.getElementById('userStatus').value = 'active';
    document.getElementById('userPassword').value = '';
    document.getElementById('userPassword').required = true;
    document.getElementById('passwordHint').style.display = 'none';
}

function openEditUserModal(user) {
    document.getElementById('userModalTitle').textContent = '<?= trans('edit') ?> Pengguna';
    document.getElementById('userFormAction').value = 'edit';
    document.getElementById('userId').value = user.id;
    document.getElementById('userUsername').value = user.username;
    document.getElementById('userUsername').setAttribute('readonly', true);
    document.getElementById('userFullName').value = user.full_name;
    document.getElementById('userEmail').value = user.email || '';
    document.getElementById('userRole').value = user.role;
    document.getElementById('userStatus').value = user.status;
    document.getElementById('userPassword').value = '';
    document.getElementById('userPassword').required = false;
    document.getElementById('passwordHint').style.display = 'inline';
    new bootstrap.Modal(document.getElementById('userModal')).show();
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
