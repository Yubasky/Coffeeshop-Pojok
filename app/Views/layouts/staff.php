<?php
$staffTab   = $staffTab ?? 'pos';
$barCount   = \App\Services\MockDataService::getBarQueueCount();
$alertCount = count(\App\Services\MockDataService::getAlertBahan());
$userNama   = session()->get('user')['nama'] ?? 'Rina';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Workspace Staf — Pojok UKM Tanjung Gading') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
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

    <!-- 3 Tab Workspace Double Job (Tanpa Logout) -->
    <nav class="topbar-tabs" aria-label="Navigasi Workspace Staf">
        <a href="<?= site_url('kasir/pos') ?>" class="pill <?= $staffTab === 'pos' ? 'active' : '' ?>">POS &amp; Antrean</a>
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

<main class="staff-container">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>
</body>
</html>
