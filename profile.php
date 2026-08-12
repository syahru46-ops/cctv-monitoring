<?php
require_once __DIR__ . '/config/config.php';
requireLogin();

$pageTitle = trans('profile');
$csrfToken = generateCsrfToken();

$stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$me = $stmt->fetch();

include __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success" data-autohide><i class="bi bi-check-circle me-2"></i>Profil berhasil diperbarui.</div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert alert-danger" data-autohide><i class="bi bi-exclamation-circle me-2"></i>Terjadi kesalahan.</div>
<?php endif; ?>

<h5 class="fw-bold mb-3"><?= trans('profile') ?></h5>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card p-3 p-md-4">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="avatar-circle" style="width:60px;height:60px;font-size:1.5rem;">
                    <?= strtoupper(substr($me['full_name'], 0, 1)) ?>
                </span>
                <div>
                    <div class="fw-bold"><?= e($me['full_name']) ?></div>
                    <div class="text-secondary small">@<?= e($me['username']) ?> &middot; <?= trans($me['role']) ?></div>
                </div>
            </div>
            <form method="POST" action="ajax/profile_action.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('full_name') ?></label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($me['full_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('email') ?></label>
                    <input type="email" name="email" class="form-control" value="<?= e($me['email']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('new_password') ?></label>
                    <input type="password" name="new_password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah">
                </div>
                <button type="submit" class="btn btn-pg-green"><?= trans('save') ?></button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
