<?php
$alertCount     = \App\Services\NavStatsService::getAlertBahanCount();
$shift          = \App\Services\NavStatsService::getActiveShiftSummary();
$jamOperasional   = \App\Services\JamOperasionalService::getStatus();
$tokoBuka         = (bool) ($jamOperasional['buka'] ?? true);
$isManualOverride = (bool) ($jamOperasional['manual_override'] ?? false);
$currentRelPath   = '/' . ltrim((string) uri_string(), '/');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Workspace Owner — Pojok UKM Tanjung Gading') ?></title>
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
            <div style="font-size:12.5px; color:var(--text-muted);">Workspace Owner (Pantau Jarak Jauh) · <?= date('d M Y · H.i') ?> WIB</div>
        </div>
    </div>
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <?php if (! $tokoBuka): ?>
            <span class="badge badge-red">● Toko Tutup<?= $isManualOverride ? ' (Manual)' : ' (' . esc($jamOperasional['label_jam']) . ')' ?></span>
            <button type="button" class="btn btn-sm btn-primary" onclick="openTokoStatusModal('BUKA')">Buka Toko</button>
        <?php elseif (! empty($shift['aktif'])): ?>
            <span class="badge badge-green">● Toko Buka<?= $isManualOverride ? ' (Manual)' : '' ?></span>
            <button type="button" class="btn btn-sm btn-danger-soft" onclick="openTokoStatusModal('TUTUP')">Tutup Toko</button>
        <?php else: ?>
            <span class="badge badge-amber">● Toko Buka · Shift belum aktif</span>
            <button type="button" class="btn btn-sm btn-danger-soft" onclick="openTokoStatusModal('TUTUP')">Tutup Toko</button>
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
<!-- Modal Konfirmasi Buka / Tutup Toko (Owner) -->
<div id="owner-toko-status-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="toko-status-modal-title" onclick="if (event.target === this) closeTokoStatusModal()">
    <div class="modal-dialog modal-dialog-minimal">
        <div class="modal-header" style="padding-bottom:12px;">
            <div class="modal-title-row" style="margin-bottom:0;">
                <div>
                    <h2 id="toko-status-modal-title" style="margin:0; font-size:17px; font-weight:800;">Atur Status Toko</h2>
                    <div id="toko-status-modal-sub" style="font-size:12.5px; color:var(--text-muted); margin-top:2px;">Kontrol langsung status operasional toko.</div>
                </div>
                <button type="button" class="modal-close" aria-label="Tutup modal" onclick="closeTokoStatusModal()">&times;</button>
            </div>
        </div>
        <div class="modal-body" style="display:grid; gap:12px;">
            <div id="toko-status-modal-alert" class="alert alert-amber" style="margin:0; font-size:13px; line-height:1.55;"></div>
            <?php if ($isManualOverride): ?>
                <form action="<?= site_url('owner/toko/status') ?>" method="post" style="margin:0; padding-top:4px; border-top:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" value="OTOMATIS">
                    <input type="hidden" name="redirect_to" value="<?= esc($currentRelPath) ?>">
                    <span style="font-size:12px; color:var(--text-muted);">Atau ikuti jam otomatis (<?= esc($jamOperasional['label_jam']) ?>)</span>
                    <button type="submit" class="btn btn-sm">Gunakan Jadwal Otomatis</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="modal-footer" style="justify-content:flex-end;">
            <button type="button" class="btn" onclick="closeTokoStatusModal()">Batal</button>
            <form id="owner-toko-status-form" action="<?= site_url('owner/toko/status') ?>" method="post" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" id="owner-toko-status-input" name="status" value="">
                <input type="hidden" name="redirect_to" value="<?= esc($currentRelPath) ?>">
                <button type="submit" id="owner-toko-status-submit" class="btn btn-primary">Konfirmasi</button>
            </form>
        </div>
    </div>
</div>

<script>
function openTokoStatusModal(targetStatus) {
    var modal = document.getElementById('owner-toko-status-modal');
    if (!modal) return;
    var isClosing = targetStatus === 'TUTUP';

    document.getElementById('toko-status-modal-title').textContent = isClosing ? 'Konfirmasi Tutup Toko' : 'Konfirmasi Buka Toko';
    document.getElementById('toko-status-modal-sub').textContent = isClosing
        ? 'Toko akan langsung ditandai tutup untuk seluruh pelanggan dan kasir.'
        : 'Toko akan langsung dibuka sehingga transaksi dapat dimulai.';

    var alertEl = document.getElementById('toko-status-modal-alert');
    alertEl.className = 'alert ' + (isClosing ? 'alert-error' : 'alert-success');
    alertEl.innerHTML = isClosing
        ? '<strong>Perhatian:</strong> Selama toko ditutup, pelanggan tidak dapat membuat pesanan baru dan petugas kasir tidak dapat mencatat pesanan atau membuka shift baru hingga Anda membukanya kembali.'
        : '<strong>Siap beroperasi:</strong> Pelanggan dapat mulai memesan melalui katalog dan petugas kasir dapat membuka shift serta memproses pesanan.';

    document.getElementById('owner-toko-status-input').value = isClosing ? 'TUTUP' : 'BUKA';
    var submitBtn = document.getElementById('owner-toko-status-submit');
    submitBtn.textContent = isClosing ? 'Ya, Tutup Toko' : 'Ya, Buka Toko';
    submitBtn.className = 'btn ' + (isClosing ? 'btn-danger' : 'btn-primary');

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeTokoStatusModal() {
    var modal = document.getElementById('owner-toko-status-modal');
    if (!modal) return;
    modal.classList.remove('open');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeTokoStatusModal();
});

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
