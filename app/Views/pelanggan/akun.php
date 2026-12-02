<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<h1 style="font-size:24px; font-weight:800; margin:0 0 14px;">Akun pelanggan</h1>

<?php
$nama     = (string) ($user['nama'] ?? 'Pelanggan');
$parts    = preg_split('/\s+/', trim($nama));
$initials = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? '', 0, 1));
?>

<div class="card" style="display:flex; align-items:center; gap:14px; margin-bottom:14px;">
    <div style="width:48px; height:48px; border-radius:999px; background:var(--accent-soft); color:var(--accent-text); display:flex; align-items:center; justify-content:center; font-weight:800; font-size:16px; flex-shrink:0;">
        <?= esc($initials) ?>
    </div>
    <div>
        <div style="font-weight:800; font-size:16px;"><?= esc($nama) ?></div>
        <div style="font-size:12.5px; color:var(--text-muted);">@<?= esc($user['username'] ?? 'pelanggan') ?> · Pelanggan</div>
    </div>
</div>

<div class="card" style="margin-bottom:14px;">
    <div style="font-weight:800; font-size:15px; margin-bottom:10px;">Riwayat pesanan Anda</div>
    <?php if (empty($orders)): ?>
        <div style="font-size:13px; color:var(--text-muted);">Belum ada riwayat pesanan.</div>
    <?php else: ?>
        <?php foreach ($orders as $o): ?>
            <a href="<?= site_url('pelanggan/status/' . $o['kode']) ?>" style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid var(--border);">
                <div>
                    <div style="font-weight:700; font-size:13.5px;"><?= esc($o['kode']) ?></div>
                    <div style="font-size:12px; color:var(--text-muted);">
                        <?= esc($o['layanan']) ?> · Rp <?= number_format($o['total'], 0, ',', '.') ?>
                    </div>
                </div>
                <span class="badge <?= $o['status_bar'] === 'Dibatalkan' ? 'badge-red' : ($o['status_bar'] === 'Selesai' ? 'badge-green' : ($o['status_bayar'] === 'Lunas' ? 'badge-orange' : 'badge-amber')) ?>">
                    <?= esc($o['status_bar'] === 'Dibatalkan' ? 'Dibatalkan' : ($o['status_bar'] === 'Selesai' ? 'Selesai' : $o['status_bayar'])) ?>
                </span>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card" style="margin-bottom:16px;">
    <div style="font-weight:800; font-size:15px; margin-bottom:4px;">Pojok UKM Tanjung Gading</div>
    <div style="font-size:12.5px; color:var(--text-muted);">
        Jam operasional: Senin–Minggu, 08.00–22.00 WIB<br>
        Layanan: Minum di Tempat &amp; Take Away (QRIS / Tunai)
    </div>
</div>

<a href="<?= site_url('logout') ?>" class="btn btn-danger-soft btn-block">Keluar dari Akun</a>
<?= $this->endSection() ?>

