<?php
$staffTab    = $staffTab ?? 'pos';
$unpaidCount = \App\Services\NavStatsService::getUnpaidOrderCount();
$barCount    = \App\Services\NavStatsService::getBarQueueCount();
$alertCount  = \App\Services\NavStatsService::getAlertBahanCount();
$userNama    = session()->get('user')['nama'] ?? 'Staf';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Workspace Staf — Pojok UKM Tanjung Gading') ?></title>
    <link rel="icon" type="image/png" href="<?= \App\Services\UiHelper::assetUrl('assets/logo-pojok-ukm.png') ?>">
    <link rel="apple-touch-icon" href="<?= \App\Services\UiHelper::assetUrl('assets/logo-pojok-ukm.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= \App\Services\UiHelper::assetUrl('assets/css/app.css') ?>">
</head>
<body>
<header class="staff-topbar">
    <div class="brand-lockup">
        <img class="brand-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM">
        <div>
            <div class="brand-title">POJOK UKM TANJUNG GADING</div>
            <div style="font-size:12.5px; color:var(--text-muted);">
                <?= esc($staffSubtitle ?? ('Petugas Shift · ' . $userNama . ' (Kasir & Barista) · ' . date('H.i') . ' WIB')) ?>
            </div>
        </div>
    </div>

    <!-- Navigasi Workspace Double Job (Tanpa Logout): POS & Antrean Terpisah -->
    <nav class="topbar-tabs" aria-label="Navigasi Workspace Staf">
        <a href="<?= site_url('kasir/pos') ?>" class="pill <?= $staffTab === 'pos' ? 'active' : '' ?>">POS Kasir</a>
        <a href="<?= site_url('kasir/pos?view=antrean') ?>" class="pill <?= $staffTab === 'antrean' ? 'active' : '' ?>">
            Antrean Masuk<?= $unpaidCount > 0 ? ' (' . $unpaidCount . ')' : '' ?>
        </a>
        <a href="<?= site_url('barista/antrean') ?>" class="pill <?= $staffTab === 'bar' ? 'active' : '' ?>">Antrean Seduh (<?= $barCount ?>)</a>
        <a href="<?= site_url('stok') ?>" class="pill <?= $staffTab === 'stok' ? 'active' : '' ?>">
            Cek Stok Shift<?= $alertCount > 0 ? ' (' . $alertCount . '!)' : '' ?>
        </a>
    </nav>

    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <?= $this->renderSection('topbarActions') ?>
        <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-danger-soft">Keluar</a>
    </div>
</header>

<?= $this->include('partials/toast') ?>

<main class="staff-container">
    <?= $this->renderSection('content') ?>
</main>
</body>
</html>
