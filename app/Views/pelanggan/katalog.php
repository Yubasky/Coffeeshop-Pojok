<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
    <div>
        <h1 style="font-size:24px; font-weight:800; margin:0 0 2px;">Mau ngopi apa?</h1>
        <div style="font-size:12.5px; color:var(--text-muted);"><?= date('d M Y') ?> · 08.00–22.00 WIB</div>
    </div>
    <span class="badge badge-green">● Buka</span>
</div>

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
    <?php
    $cartQtyMap = [];
    foreach (($cart ?? []) as $cItem) {
        $cartQtyMap[$cItem['menu_id']] = ($cartQtyMap[$cItem['menu_id']] ?? 0) + (int) $cItem['qty'];
    }
    ?>
    <div class="menu-grid">
        <?php foreach ($menus as $menu): ?>
            <?php
            $inCart      = $cartQtyMap[$menu['id']] ?? 0;
            $isSignature = strtolower($menu['nama']) === 'kopi susu gading';
            ?>
            <div class="menu-card">
                <div class="menu-thumb">
                    <?= \App\Services\UiHelper::drinkSvg($menu['nama'], $menu['kategori']) ?>
                </div>
                <div style="font-weight:700; font-size:14px; line-height:1.3;"><?= esc($menu['nama']) ?></div>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:6px; font-size:12.5px;">
                    <span style="font-weight:700;">Rp <?= number_format($menu['harga'], 0, ',', '.') ?></span>
                    <?php if ($inCart > 0): ?>
                        <span class="badge badge-orange"><?= $inCart ?> di keranjang</span>
                    <?php elseif ($isSignature): ?>
                        <span class="badge badge-orange">Signature</span>
                    <?php else: ?>
                        <span class="badge badge-green">Aktif</span>
                    <?php endif; ?>
                </div>
                <form action="<?= site_url('pelanggan/keranjang/tambah') ?>" method="post" style="margin-top:auto;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="menu_id" value="<?= esc($menu['id']) ?>">
                    <button type="submit" class="btn btn-sm btn-block <?= $inCart > 0 ? 'btn-accent' : '' ?>">
                        <?= $inCart > 0 ? '✓ Ditambah (' . $inCart . ')' : '+ Pesan' ?>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p style="font-size:12px; color:var(--text-muted); margin-top:14px;">
    Diseduh segar setelah pembayaran terkonfirmasi · Ketersediaan menu diperbarui real-time oleh petugas kedai.
</p>
<?= $this->endSection() ?>

<?= $this->section('stickyBar') ?>
<?php if (($totalQty ?? 0) > 0): ?>
    <a href="<?= site_url('pelanggan/checkout') ?>" class="sticky-cart-bar">
        <div style="display:flex; align-items:center; gap:10px;">
            <?= \App\Services\UiHelper::iconSvg('cart') ?>
            <div>
                <div style="font-weight:700; font-size:14px;"><?= esc($totalQty) ?> item · Rp <?= number_format($totalRp, 0, ',', '.') ?></div>
                <div style="font-size:12px; opacity:.85;"><?= esc($cart[0]['nama'] ?? '') ?></div>
            </div>
        </div>
        <div style="font-weight:700; font-size:13px; color:var(--accent);">Lihat keranjang →</div>
    </a>
<?php endif; ?>
<?= $this->endSection() ?>
