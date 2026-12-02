<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<?php
$maxCartQty     = (int) ($maxCartQty ?? 3);
$jamOperasional = $jamOperasional ?? \App\Services\JamOperasionalService::getStatus();
$tokoBuka       = (bool) ($jamOperasional['buka'] ?? true);
?>
<div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
    <div>
        <h1 style="font-size:24px; font-weight:800; margin:0 0 2px;">Mau ngopi apa?</h1>
        <div style="font-size:12.5px; color:var(--text-muted);"><?= date('d M Y') ?> · <?= esc($jamOperasional['label_jam']) ?> · Maks. <?= $maxCartQty ?> minuman/pesanan</div>
    </div>
    <?php if ($tokoBuka): ?>
        <span class="badge badge-green">● Buka</span>
    <?php else: ?>
        <span class="badge badge-red">● Tutup</span>
    <?php endif; ?>
</div>

<?php if (! $tokoBuka): ?>
    <div class="alert alert-error" style="margin-top:12px; margin-bottom:4px;">
        <strong>Toko Sedang Tutup</strong><br>
        Jam operasional Pojok UKM Tanjung Gading pukul <strong><?= esc($jamOperasional['label_jam']) ?></strong> (sekarang <?= esc($jamOperasional['waktu_sekarang']) ?>). Anda tetap dapat melihat daftar menu, namun pemesanan hanya tersedia pada jam operasional.
    </div>
<?php endif; ?>

<?php if (($totalQty ?? 0) > 0): ?>
    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-top:10px; padding:8px 12px; border-radius:10px; background:var(--surface-muted); font-size:12.5px;">
        <span>Keranjang Anda: <strong><?= (int) $totalQty ?> / <?= $maxCartQty ?> minuman</strong></span>
        <a href="<?= site_url('pelanggan/checkout') ?>" style="font-weight:700; color:var(--accent);">Lihat Keranjang →</a>
    </div>
<?php endif; ?>

<form action="<?= site_url('pelanggan/katalog') ?>" method="get" style="margin:14px 0 12px;">
    <input type="hidden" name="kategori" value="<?= esc($kategori) ?>">
    <div class="input-search-wrap">
        <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
        <input type="text" name="q" class="input" placeholder="Cari kopi atau minuman favorit…" value="<?= esc($search) ?>">
    </div>
</form>

<div class="pill-group" style="margin-bottom:16px;">
    <a href="<?= site_url('pelanggan/katalog?kategori=SEMUA&q=' . urlencode($search)) ?>" class="pill <?= $kategori === 'SEMUA' ? 'active' : '' ?>">Semua</a>
    <a href="<?= site_url('pelanggan/katalog?kategori=KOPI&q=' . urlencode($search)) ?>" class="pill <?= $kategori === 'KOPI' ? 'active' : '' ?>">Kopi</a>
    <a href="<?= site_url('pelanggan/katalog?kategori=NON_KOPI&q=' . urlencode($search)) ?>" class="pill <?= $kategori === 'NON_KOPI' ? 'active' : '' ?>">Non-Kopi</a>
</div>

<?php if (empty($menus)): ?>
    <div class="card" style="text-align:center; color:var(--text-muted); padding:28px;">
        Menu tidak ditemukan untuk pencarian "<strong><?= esc($search) ?></strong>".
    </div>
<?php else: ?>
    <div class="menu-grid">
        <?php foreach ($menus as $menu): ?>
            <?php $tersedia = (bool) ($menu['tersedia'] ?? true); ?>
            <?php if ($tersedia): ?>
                <a href="<?= site_url('pelanggan/menu/' . $menu['id']) ?>" class="menu-card menu-card-link">
                    <div class="menu-thumb">
                        <?= \App\Services\UiHelper::menuThumbHtml($menu) ?>
                    </div>
                    <div style="font-weight:700; font-size:14px; line-height:1.3;"><?= esc($menu['nama']) ?></div>
                    <div style="font-size:12.5px; font-weight:700; margin-top:auto;">
                        Rp <?= number_format($menu['harga'], 0, ',', '.') ?>
                    </div>
                </a>
            <?php else: ?>
                <div class="menu-card" style="opacity:0.58; filter:grayscale(0.55); cursor:not-allowed; position:relative;" aria-disabled="true">
                    <div class="menu-thumb">
                        <?= \App\Services\UiHelper::menuThumbHtml($menu) ?>
                    </div>
                    <div style="font-weight:700; font-size:14px; line-height:1.3;"><?= esc($menu['nama']) ?></div>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; flex-wrap:wrap; margin-top:auto;">
                        <span style="font-size:12px; color:var(--text-muted); text-decoration:line-through;">
                            Rp <?= number_format($menu['harga'], 0, ',', '.') ?>
                        </span>
                        <span class="badge badge-red" style="font-size:10.5px; padding:2px 7px;">Sedang Tidak Tersedia</span>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p style="font-size:12px; color:var(--text-muted); margin-top:14px;">
    Ketuk menu untuk melihat deskripsi &amp; memesan (maks. <?= $maxCartQty ?> minuman per pesanan) · Diseduh segar setelah pembayaran terkonfirmasi.
</p>
<?= $this->endSection() ?>
