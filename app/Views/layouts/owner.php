<?php
$alertCount = count(\App\Services\MockDataService::getAlertBahan());
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Workspace Owner — Pojok UKM Tanjung Gading') ?></title>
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
            <div style="font-size:12.5px; color:var(--text-muted);">Workspace Owner (Pantau Jarak Jauh) · 19 Nov 2026 · 09.41 WIB</div>
        </div>
    </div>
    <div style="display:flex; align-items:center; gap:8px;">
        <span class="badge badge-green">● Toko buka</span>
        <span class="badge badge-gray">Owner · <?= esc(session()->get('user')['nama'] ?? 'Maya') ?></span>
        <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-danger-soft">Keluar</a>
    </div>
</header>

<div class="owner-shell">
    <aside class="owner-sidebar">
        <div>
            <div style="font-size:18px; font-weight:800;">Kelola usaha</div>
            <div style="font-size:12.5px; color:var(--text-muted);">Akses khusus Owner</div>

            <?php $activeNav = $activeNav ?? 'dashboard'; ?>
            <nav class="owner-nav">
                <a href="<?= site_url('owner/dashboard') ?>" class="owner-nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard Pemasukan</a>
                <a href="<?= site_url('owner/menu') ?>" class="owner-nav-link <?= $activeNav === 'menu' ? 'active' : '' ?>">Katalog Menu &amp; Bahan</a>
                <a href="<?= site_url('stok') ?>" class="owner-nav-link <?= $activeNav === 'stok' ? 'active' : '' ?>">
                    Stok Bahan Baku<?= $alertCount > 0 ? ' (' . $alertCount . '!)' : '' ?>
                </a>
                <a href="<?= site_url('owner/pengguna') ?>" class="owner-nav-link <?= $activeNav === 'pengguna' ? 'active' : '' ?>">Staf &amp; Riwayat Shift</a>
                <a href="<?= site_url('owner/audit') ?>" class="owner-nav-link <?= $activeNav === 'audit' ? 'active' : '' ?>">Audit Log</a>
            </nav>
        </div>

        <div style="margin-top:24px;">
            <?php
            if (\App\Services\DbHelper::isReady()) {
                $activeShift = (new \App\Models\ShiftModel())->getActiveShift();
                $shift       = [
                    'jenis'   => $activeShift['jenis_shift'] ?? 'Tutup',
                    'jam'     => $activeShift ? (($activeShift['jenis_shift'] === 'PAGI') ? '08.00–15.00 WIB' : '15.00–22.00 WIB') : 'Belum ada shift aktif',
                    'kasir'   => $activeShift['nama_kasir_pembuka'] ?? '-',
                ];
            } else {
                $shift = \App\Services\MockDataService::getShift();
            }
            ?>
            <div class="card" style="background:var(--surface-muted); padding:12px 14px; margin-bottom:12px; box-shadow:none;">
                <div style="font-weight:700; font-size:13px;">Shift <?= esc(ucfirst(strtolower($shift['jenis'] ?? 'Pagi'))) ?> (Staf Tunggal)</div>
                <div style="font-size:12px; color:var(--text-muted); margin-top:4px;">
                    <?= esc($shift['jam'] ?? '08.00–15.00 WIB') ?><br>
                    Petugas: <?= esc($shift['kasir'] ?? 'Rina') ?><br>
                    Mode: Kasir &amp; Barista
                </div>
            </div>
            <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-danger-soft btn-block">Keluar akun</a>
        </div>
    </aside>

    <main class="owner-main">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>
</div>
</body>
</html>
