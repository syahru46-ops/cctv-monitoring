<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username !== '' && $password !== '') {
        $stmt = $db->prepare("SELECT * FROM users WHERE username = :username AND status = 'active' LIMIT 1");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            $upd = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
            $upd->execute(['id' => $user['id']]);

            redirect('index.php');
        } else {
            $errorMsg = trans('invalid_login');
        }
    } else {
        $errorMsg = trans('invalid_login');
    }
}

$pageTitle = trans('login_title');
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="<?= e($GLOBALS['active_theme']) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($GLOBALS['app_settings']['system_name']) ?> - <?= trans('login_title') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-layout">
            <section class="auth-intro">
                <span class="auth-eyebrow">PUSAT KENDALI KEAMANAN</span>
                <h1>Monitoring kamera, lebih cepat dan terarah.</h1>
                <p>Pantau status kamera, aktivitas, dan rekaman keamanan dari satu tempat.</p>
            </section>
            <section class="auth-card">
            <div class="mb-4">
                <span class="auth-eyebrow text-pg-green">SELAMAT DATANG</span>
                <h5 class="fw-bold mb-1 mt-2"><?= e($GLOBALS['app_settings']['system_name']) ?></h5>
                <p class="text-secondary small mb-0"><?= trans('login_title') ?></p>
            </div>

            <?php if ($errorMsg): ?>
                <div class="alert alert-danger py-2 small" data-autohide><?= e($errorMsg) ?></div>
            <?php endif; ?>

            <form method="POST" class="text-start">
                <div class="mb-3">
                    <label class="form-label small fw-medium"><?= trans('username') ?></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-medium"><?= trans('password') ?></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-pg-green w-100 py-2 fw-medium"><?= trans('login_button') ?></button>
            </form>
            <p class="text-secondary small mt-4 mb-0">&copy; <?= date('Y') ?> CCTV Monitoring</p>
            </section>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
