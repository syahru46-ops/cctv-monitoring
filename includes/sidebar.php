<?php $current = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand px-3 py-3">
        <div class="brand-text">
            <div class="fw-bold lh-sm">CCTV MONITORING</div>
            <div class="small text-secondary lh-sm">Kanwil 2 Pegadaian Pekanbaru</div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <a href="index.php" class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i><span><?= trans('dashboard') ?></span>
        </a>
        <a href="monitoring.php" class="nav-link <?= $current === 'monitoring.php' ? 'active' : '' ?>">
            <i class="bi bi-camera-video"></i><span><?= trans('monitoring') ?></span>
        </a>
        <a href="cameras.php" class="nav-link <?= $current === 'cameras.php' ? 'active' : '' ?>">
            <i class="bi bi-collection-play"></i><span><?= trans('cameras') ?></span>
        </a>
        <a href="playback.php" class="nav-link <?= $current === 'playback.php' ? 'active' : '' ?>">
            <i class="bi bi-play-btn"></i><span><?= trans('playback') ?></span>
        </a>
        <a href="reports.php" class="nav-link <?= $current === 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan</span>
        </a>
        <?php if (isAdmin()): ?>
        <a href="users.php" class="nav-link <?= $current === 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i><span><?= trans('users') ?></span>
        </a>
        <?php endif; ?>
        <a href="settings.php" class="nav-link <?= $current === 'settings.php' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i><span><?= trans('settings') ?></span>
        </a>
    </nav>
    <div class="sidebar-footer px-3 py-3 small text-secondary">
        &copy; <?= date('Y') ?> CCTV Monitoring
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
