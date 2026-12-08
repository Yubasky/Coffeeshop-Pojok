<?php
$alertCount     = \App\Services\NavStatsService::getAlertBahanCount();
$shift          = \App\Services\NavStatsService::getActiveShiftSummary();
$jamOperasional = \App\Services\JamOperasionalService::getStatus();
$tokoBuka       = (bool) ($jamOperasional['buka'] ?? true);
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
    <link rel="stylesheet" href="<?= \App\Services\UiHelper::assetUrl('assets/css/app.css') ?>">
</head>
<body>
<header class="staff-topbar">
    <div class="brand-lockup">
        <img class="brand-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM">
        <div>
            <div class="brand-title">POJOK UKM TANJUNG GADING</div>
            <div style="font-size:12.5px; color:var(--text-muted);">Workspace Owner (Pantau Jarak Jauh) · <?= date('d M Y · H.i') ?> WIB</div>
        </div>
    </div>
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <?php if (! $tokoBuka): ?>
            <span class="badge badge-red">● Toko tutup (<?= esc($jamOperasional['label_jam']) ?>)</span>
        <?php elseif (! empty($shift['aktif'])): ?>
            <span class="badge badge-green">● Toko buka</span>
        <?php else: ?>
            <span class="badge badge-amber">● Jam buka · Shift belum aktif</span>
        <?php endif; ?>
        <span class="badge badge-gray">Owner · <?= esc(session()->get('user')['nama'] ?? 'Owner') ?></span>
        <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-danger-soft">Keluar</a>
    </div>
</header>

<?= $this->include('partials/toast') ?>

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
            <div class="card" style="background:var(--surface-muted); padding:12px 14px; margin-bottom:12px; box-shadow:none;">
                <div style="font-weight:700; font-size:13px;">
                    <?= ! empty($shift['aktif']) ? 'Shift ' . esc(ucfirst(strtolower($shift['jenis'] ?? 'Pagi'))) . ' (Aktif)' : 'Shift Belum Dibuka' ?>
                </div>
                <div style="font-size:12px; color:var(--text-muted); margin-top:4px;">
                    <?= esc($shift['jam'] ?? 'Belum ada shift aktif') ?><br>
                    Petugas: <?= esc($shift['kasir'] ?? '-') ?><br>
                    Mode: Kasir &amp; Barista
                </div>
            </div>
            <a href="<?= site_url('logout') ?>" class="btn btn-sm btn-danger-soft btn-block">Keluar akun</a>
        </div>
    </aside>

    <main class="owner-main">
        <?= $this->renderSection('content') ?>
    </main>
</div>
<script>
(function () {
    function syncTopbarHeight() {
        var topbar = document.querySelector('.staff-topbar');
        if (!topbar) return;
        document.documentElement.style.setProperty('--topbar-h', topbar.offsetHeight + 'px');
    }
    syncTopbarHeight();
    window.addEventListener('resize', syncTopbarHeight);
})();
</script>
</body>
</html>
