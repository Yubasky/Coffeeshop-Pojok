<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<a href="<?= site_url('pelanggan/katalog') ?>" class="back-link">
    <?= \App\Services\UiHelper::iconSvg('back') ?>
    <span>Kembali ke Katalog</span>
</a>

<?php
$isSignature = strtolower($menu['nama']) === 'kopi susu gading';
$kategoriLabel = $menu['kategori'] === 'KOPI' ? 'Kopi' : 'Non-Kopi';
?>

<div class="card" style="padding:14px; margin-bottom:14px;">
    <div class="detail-thumb">
        <?= \App\Services\UiHelper::drinkSvg($menu['nama'], $menu['kategori']) ?>
    </div>

    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin-top:12px;">
        <span class="badge badge-gray"><?= esc($kategoriLabel) ?></span>
        <?php if ($isSignature): ?>
            <span class="badge badge-orange">Signature</span>
        <?php else: ?>
            <span class="badge badge-green">● Tersedia</span>
        <?php endif; ?>
        <?php if (($inCart ?? 0) > 0): ?>
            <span class="badge badge-orange"><?= esc($inCart) ?> di keranjang</span>
        <?php endif; ?>
    </div>

    <div class="detail-price">Rp <?= number_format($menu['harga'], 0, ',', '.') ?></div>
    <h1 class="detail-title"><?= esc($menu['nama']) ?></h1>
</div>

<div class="card" style="margin-bottom:14px;">
    <div style="font-weight:700; font-size:14px; margin-bottom:6px;">Deskripsi Menu</div>
    <p style="margin:0; font-size:13.5px; color:var(--text); line-height:1.55;">
        <?= esc($menu['deskripsi']) ?>
    </p>
    <div style="border-top:1px solid var(--border); margin-top:12px; padding-top:10px; font-size:12.5px; color:var(--text-muted);">
        <div><strong style="color:var(--text);">Komposisi utama:</strong> <?= esc($bahanUtama) ?></div>
        <div style="margin-top:4px;">Diseduh segar setelah pembayaran terkonfirmasi.</div>
    </div>
</div>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
    <div>
        <div style="font-weight:700; font-size:14px;">Jumlah</div>
        <div id="detail-subtotal" style="font-size:12.5px; color:var(--text-muted);">
            Subtotal: Rp <?= number_format($menu['harga'], 0, ',', '.') ?>
        </div>
    </div>
    <div class="qty-stepper">
        <button type="button" class="qty-btn" onclick="ubahQty(-1)" aria-label="Kurangi jumlah">−</button>
        <span id="detail-qty-display" class="qty-value">1</span>
        <button type="button" class="qty-btn" onclick="ubahQty(1)" aria-label="Tambah jumlah">+</button>
    </div>
</div>

<script>
const hargaSatuan = <?= (int) $menu['harga'] ?>;
function ubahQty(delta) {
    const input = document.getElementById('detail-qty-input');
    const display = document.getElementById('detail-qty-display');
    const subtotal = document.getElementById('detail-subtotal');
    let nextQty = parseInt(input.value || '1', 10) + delta;
    if (nextQty < 1) nextQty = 1;
    if (nextQty > 99) nextQty = 99;
    input.value = String(nextQty);
    display.textContent = String(nextQty);
    subtotal.textContent = 'Subtotal: Rp ' + (nextQty * hargaSatuan).toLocaleString('id-ID');
}
</script>
<?= $this->endSection() ?>

<?= $this->section('stickyBar') ?>
<form action="<?= site_url('pelanggan/keranjang/tambah') ?>" method="post" class="detail-action-bar">
    <?= csrf_field() ?>
    <input type="hidden" name="menu_id" value="<?= esc($menu['id']) ?>">
    <input type="hidden" name="qty" id="detail-qty-input" value="1">
    <button type="submit" name="action" value="cart" class="btn detail-btn-cart">
        <?= \App\Services\UiHelper::iconSvg('cart') ?>
        <span>Masukkan Keranjang</span>
    </button>
    <button type="submit" name="action" value="buy_now" class="btn btn-accent detail-btn-buy">
        Beli Sekarang
    </button>
</form>
<?= $this->endSection() ?>
