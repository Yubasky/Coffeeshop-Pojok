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
        <?= \App\Services\UiHelper::menuThumbHtml($menu) ?>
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

<?php
$maxCartQty     = (int) ($maxCartQty ?? 3);
$cartTotalQty   = (int) ($cartTotalQty ?? 0);
$sisaKeranjang  = max(0, $maxCartQty - $cartTotalQty);
$estimasiPorsi  = $menu['estimasi_porsi'] ?? null;
$maxSelectable  = $estimasiPorsi !== null ? min($maxCartQty, max(1, (int) $estimasiPorsi)) : $maxCartQty;
$jamOperasional = $jamOperasional ?? \App\Services\JamOperasionalService::getStatus();
$tokoBuka       = (bool) ($jamOperasional['buka'] ?? true);
?>
<?php if (! $tokoBuka): ?>
    <div class="alert alert-error" style="margin-bottom:14px;">
        <strong>Toko Sedang Tutup</strong> · Jam operasional <?= esc($jamOperasional['label_jam']) ?> (sekarang <?= esc($jamOperasional['waktu_sekarang']) ?>). Pemesanan dibuka kembali pukul <?= esc($jamOperasional['jam_buka_label']) ?>.
    </div>
<?php endif; ?>
<div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
    <div>
        <div style="font-weight:700; font-size:14px;">Jumlah <span style="font-weight:500; font-size:12px; color:var(--text-muted);">(Maks. <?= $maxCartQty ?>/pesanan)</span></div>
        <div id="detail-subtotal" style="font-size:12.5px; color:var(--text-muted);">
            Subtotal: Rp <?= number_format($menu['harga'], 0, ',', '.') ?>
        </div>
        <div id="detail-quota-hint" style="font-size:11.5px; margin-top:4px; color:<?= $sisaKeranjang === 0 ? 'var(--red-text)' : 'var(--text-muted)' ?>;">
            <?php if ($sisaKeranjang === 0): ?>
                Keranjang penuh (<?= $cartTotalQty ?>/<?= $maxCartQty ?> minuman). Checkout dulu atau gunakan Beli Sekarang.
            <?php else: ?>
                Keranjang saat ini: <?= $cartTotalQty ?>/<?= $maxCartQty ?> minuman (sisa kuota <?= $sisaKeranjang ?> cup).
            <?php endif; ?>
        </div>
    </div>
    <div class="qty-stepper">
        <button type="button" class="qty-btn" id="detail-qty-minus" onclick="ubahQty(-1)" aria-label="Kurangi jumlah">−</button>
        <span id="detail-qty-display" class="qty-value">1</span>
        <button type="button" class="qty-btn" id="detail-qty-plus" onclick="ubahQty(1)" aria-label="Tambah jumlah">+</button>
    </div>
</div>

<script>
const hargaSatuan = <?= (int) $menu['harga'] ?>;
const maxSelectable = <?= (int) $maxSelectable ?>;
const sisaKeranjang = <?= (int) $sisaKeranjang ?>;
const tokoBuka = <?= $tokoBuka ? 'true' : 'false' ?>;
function ubahQty(delta) {
    const input = document.getElementById('detail-qty-input');
    const display = document.getElementById('detail-qty-display');
    const subtotal = document.getElementById('detail-subtotal');
    const plusBtn = document.getElementById('detail-qty-plus');
    const cartBtn = document.getElementById('btn-add-cart');
    let nextQty = parseInt(input.value || '1', 10) + delta;
    if (nextQty < 1) nextQty = 1;
    if (nextQty > maxSelectable) nextQty = maxSelectable;
    input.value = String(nextQty);
    display.textContent = String(nextQty);
    subtotal.textContent = 'Subtotal: Rp ' + (nextQty * hargaSatuan).toLocaleString('id-ID');
    if (plusBtn) plusBtn.disabled = !tokoBuka || nextQty >= maxSelectable;
    if (cartBtn) {
        const exceedCart = !tokoBuka || nextQty > sisaKeranjang;
        cartBtn.disabled = exceedCart;
        cartBtn.title = !tokoBuka
            ? 'Toko sedang tutup'
            : (nextQty > sisaKeranjang ? 'Melebihi sisa kuota keranjang (' + sisaKeranjang + ' cup)' : '');
    }
}
document.addEventListener('DOMContentLoaded', () => ubahQty(0));
</script>
<?= $this->endSection() ?>

<?= $this->section('stickyBar') ?>
<form action="<?= site_url('pelanggan/keranjang/tambah') ?>" method="post" class="detail-action-bar">
    <?= csrf_field() ?>
    <input type="hidden" name="menu_id" value="<?= esc($menu['id']) ?>">
    <input type="hidden" name="qty" id="detail-qty-input" value="1">
    <button type="submit" id="btn-add-cart" name="action" value="cart" class="btn detail-btn-cart" <?= (! $tokoBuka || $sisaKeranjang === 0) ? 'disabled' : '' ?>>
        <?= \App\Services\UiHelper::iconSvg('cart') ?>
        <span><?= ! $tokoBuka ? 'Toko Tutup' : ($sisaKeranjang === 0 ? 'Keranjang Penuh (3/3)' : 'Masukkan Keranjang') ?></span>
    </button>
    <button type="submit" name="action" value="buy_now" class="btn btn-accent detail-btn-buy" <?= ! $tokoBuka ? 'disabled' : '' ?>>
        <?= ! $tokoBuka ? 'Buka ' . esc($jamOperasional['jam_buka_label']) : 'Beli Sekarang' ?>
    </button>
</form>
<?= $this->endSection() ?>
