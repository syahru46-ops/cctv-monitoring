<?php
$systemName = $GLOBALS['app_settings']['system_name'] ?? 'Monitoring CCTV Pegadaian Kanwil 2 Pekanbaru';
$activeTheme = $GLOBALS['active_theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="<?= e($_SESSION['lang'] ?? 'id') ?>" data-bs-theme="<?= e($activeTheme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($systemName) ?><?= isset($pageTitle) ? ' - ' . e($pageTitle) : '' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-wrapper d-flex">
    <?php if (isLoggedIn()) include __DIR__ . '/sidebar.php'; ?>
    <div class="app-content flex-grow-1">
        <?php if (isLoggedIn()): ?>
        <nav class="topbar d-flex align-items-center justify-content-between px-3 px-md-4">
            <button class="btn btn-sm btn-icon d-md-none" id="sidebarToggle" title="Menu">
                <i class="bi bi-list fs-4"></i>
            </button>
            <h5 class="mb-0 topbar-title d-none d-md-block"><?= isset($pageTitle) ? e($pageTitle) : '' ?></h5>
            <div class="d-flex align-items-center">
                <div class="dropdown">
                    <button class="profile-brand-btn dropdown-toggle-no-caret" data-bs-toggle="dropdown" aria-label="Buka menu profil" title="Menu profil">
                        <img src="assets/img/pegadaian-logo.svg" class="topbar-logo" alt="Pegadaian">
                        <span class="avatar-circle"><?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><span class="dropdown-item-text small text-secondary"><?= ucfirst($_SESSION['role'] ?? '') ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i><?= trans('profile') ?></a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear me-2"></i><?= trans('settings') ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i><?= trans('logout') ?></a></li>
                    </ul>
                </div>
            </div>
        </nav>
        <?php endif; ?>
        <main class="p-3 p-md-4">
