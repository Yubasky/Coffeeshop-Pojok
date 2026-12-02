<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<h1 style="font-size:24px; font-weight:800; margin:0 0 12px;">Pesanan saya</h1>

<?php
$tabs = [
    'semua'       => 'Semua',
    'belum_bayar' => 'Belum Bayar',
    'diproses'    => 'Diproses',
    'selesai'     => 'Selesai',
    'dibatalkan'  => 'Dibatalkan',
];
?>
<div class="pill-group pill-scroll" style="margin-bottom:14px;">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= site_url('pelanggan/status' . ($key === 'semua' ? '' : '?filter=' . $key)) ?>"
           class="pill <?= ($filter ?? 'semua') === $key ? 'active' : '' ?>" style="white-space:nowrap;">
            <?= esc($label) ?> (<?= esc($counts[$key] ?? 0) ?>)
        </a>
    <?php endforeach; ?>
</div>

<?php if (empty($orders)): ?>
    <div class="card" style="text-align:center; padding:28px;">
        <p style="color:var(--text-muted); margin:0 0 12px;">
            <?= ($filter ?? 'semua') === 'semua' ? 'Belum ada pesanan.' : 'Tidak ada pesanan pada kategori ini.' ?>
        </p>
        <a href="<?= site_url('pelanggan/katalog') ?>" class="btn btn-primary">Pesan Menu</a>
    </div>
<?php else: ?>
    <div style="display:grid; gap:10px;">
        <?php foreach ($orders as $o): ?>
            <?php $meta = \App\Services\UiHelper::orderStatusMeta($o); ?>
            <a href="<?= site_url('pelanggan/status/' . $o['kode']) ?>" class="card order-list-card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                    <div>
                        <div style="font-weight:800; font-size:14.5px;"><?= esc($o['kode']) ?></div>
                        <div style="font-size:12px; color:var(--text-muted);"><?= esc($o['waktu']) ?> · <?= esc($o['layanan']) ?> · <?= esc($o['metode']) ?></div>
                    </div>
                    <span class="badge <?= esc($meta['badgeClass']) ?>"><?= esc($meta['label']) ?></span>
                </div>

                <div style="font-size:13px; color:var(--text); margin-top:8px;">
                    <?= esc(\App\Services\UiHelper::orderItemsSummary($o['items'] ?? [])) ?>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border); padding-top:8px; margin-top:10px;">
                    <span style="font-weight:800; font-size:14px;">Rp <?= number_format($o['total'], 0, ',', '.') ?></span>
                    <span style="font-size:12.5px; font-weight:700; color:var(--accent);">Lihat detail →</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
