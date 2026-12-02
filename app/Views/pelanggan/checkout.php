<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<?php
$isBuyNow       = ($checkoutMode ?? 'cart') === 'buy_now';
$maxCartQty     = (int) ($maxCartQty ?? 3);
$isAtMax        = ((int) ($totalQty ?? 0)) >= $maxCartQty;
$jamOperasional = $jamOperasional ?? \App\Services\JamOperasionalService::getStatus();
$tokoBuka       = (bool) ($jamOperasional['buka'] ?? true);
?>
<?php if ($isBuyNow): ?>
    <a href="<?= site_url('pelanggan/katalog') ?>" class="back-link">
        <?= \App\Services\UiHelper::iconSvg('back') ?>
        <span>Kembali ke Katalog</span>
    </a>
    <h1 style="font-size:24px; font-weight:800; margin:0 0 4px;">Beli Sekarang</h1>
    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:14px;">
        Checkout langsung untuk menu ini · Isi keranjang Anda tetap tersimpan.
    </div>
<?php else: ?>
    <h1 style="font-size:24px; font-weight:800; margin:0 0 14px;">Keranjang &amp; Checkout</h1>
<?php endif; ?>

<?php if (empty($cart)): ?>
    <div class="card" style="text-align:center; padding:28px;">
        <p style="color:var(--text-muted); margin:0 0 14px;">Keranjang Anda masih kosong.</p>
        <a href="<?= site_url('pelanggan/katalog') ?>" class="btn btn-primary">Pilih Menu</a>
    </div>
<?php else: ?>
    <form id="checkout-form" action="<?= site_url('pelanggan/checkout') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="mode" value="<?= esc($checkoutMode ?? 'cart') ?>">

        <!-- Cara menikmati: Hanya Minum di Tempat & Take Away (Tanpa Antar Driver/Ongkir/Alamat) -->
        <div style="font-weight:700; font-size:14px; margin-bottom:8px;">Cara menikmati</div>
        <input type="hidden" name="layanan" id="input-layanan" value="Minum di Tempat">
        <div class="pill-group" style="margin-bottom:14px;">
            <button type="button" class="pill layanan-pill active" data-val="Minum di Tempat" onclick="setLayanan(this)">Minum di Tempat</button>
            <button type="button" class="pill layanan-pill" data-val="Take Away" onclick="setLayanan(this)">Take Away</button>
        </div>

        <!-- Daftar Item Keranjang -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <span style="font-weight:700; font-size:14px;">Daftar Minuman</span>
            <span class="badge <?= $isAtMax ? 'badge-orange' : 'badge-gray' ?>"><?= (int) $totalQty ?> / <?= $maxCartQty ?> minuman (Maks. <?= $maxCartQty ?>)</span>
        </div>
        <?php foreach ($cart as $item): ?>
            <div class="card" style="margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
                    <div>
                        <div style="font-weight:700; font-size:15px;"><?= esc($item['nama']) ?></div>
                        <div style="color:var(--text-muted); font-size:13px;">Rp <?= number_format($item['harga'], 0, ',', '.') ?> / cup</div>
                        <div style="color:var(--text-muted); font-size:12px; margin-top:4px;">
                            Jumlah <?= esc($item['qty']) ?> · Subtotal Rp <?= number_format($item['qty'] * $item['harga'], 0, ',', '.') ?>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <div style="display:flex; align-items:center; gap:8px; background:var(--surface-muted); padding:4px 8px; border-radius:var(--radius-md);">
                            <button type="submit" formaction="<?= site_url('pelanggan/keranjang/update') ?>" name="delta" value="-1"
                                    onclick="document.getElementById('upd-menu-id').value='<?= esc($item['menu_id']) ?>'"
                                    style="border:none; background:none; font-weight:700; cursor:pointer; padding:4px 6px;">−</button>
                            <span style="font-weight:700; min-width:16px; text-align:center;"><?= esc($item['qty']) ?></span>
                            <button type="submit" formaction="<?= site_url('pelanggan/keranjang/update') ?>" name="delta" value="1"
                                    onclick="document.getElementById('upd-menu-id').value='<?= esc($item['menu_id']) ?>'"
                                    <?= $isAtMax ? 'disabled title="Maksimal ' . $maxCartQty . ' minuman per pesanan"' : '' ?>
                                    style="border:none; background:none; font-weight:700; cursor:<?= $isAtMax ? 'not-allowed' : 'pointer' ?>; opacity:<?= $isAtMax ? '0.35' : '1' ?>; padding:4px 6px;">+</button>
                        </div>
                        <button type="submit" formaction="<?= site_url('pelanggan/keranjang/update') ?>" name="remove" value="1"
                                onclick="document.getElementById('upd-menu-id').value='<?= esc($item['menu_id']) ?>'"
                                class="btn-icon-danger" title="Hapus item" aria-label="Hapus <?= esc($item['nama']) ?>">
                            <?= \App\Services\UiHelper::iconSvg('trash') ?>
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if ($isAtMax): ?>
            <div style="font-size:12px; color:var(--text-muted); margin:-4px 0 12px;">
                Batas maksimal <?= $maxCartQty ?> minuman per pesanan pelanggan tercapai. Untuk pesanan lebih dari <?= $maxCartQty ?> cup, silakan pesan langsung di kasir.
            </div>
        <?php endif; ?>
        <input type="hidden" name="menu_id" id="upd-menu-id" value="">

        <div class="form-group">
            <input type="text" name="catatan" maxlength="100" class="input" placeholder="Catatan racikan (maks. 100 karakter) · Less sugar, es sedikit" value="<?= esc($cart[0]['catatan'] ?? '') ?>">
        </div>

        <!-- Pilih Pembayaran -->
        <?php
        $paymentMethods = \App\Services\UiHelper::paymentMethods();
        $groupedMethods = [];
        foreach ($paymentMethods as $key => $info) {
            $groupedMethods[$info['group']][$key] = $info;
        }
        ?>
        <div class="form-group" style="margin:14px 0 12px;">
            <label for="input-metode" style="display:block; font-weight:700; font-size:14px; margin-bottom:8px;">Pilih pembayaran</label>
            <select name="metode" id="input-metode" class="input" onchange="updateMetodeGuide()">
                <?php foreach ($groupedMethods as $groupLabel => $items): ?>
                    <optgroup label="<?= esc($groupLabel) ?>">
                        <?php foreach ($items as $key => $info): ?>
                            <option value="<?= esc($key) ?>" <?= $key === 'QRIS' ? 'selected' : '' ?>>
                                <?= esc($info['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="card" style="display:flex; gap:12px; align-items:center; margin-bottom:14px;">
            <div style="width:58px; height:58px; background:var(--surface-muted); border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <?= \App\Services\UiHelper::iconSvg('qris') ?>
            </div>
            <div style="font-size:12.5px; color:var(--text-muted);">
                <div id="pay-guide-title" style="font-weight:700; color:var(--text); margin-bottom:2px;">Bayar via QRIS</div>
                <span id="pay-guide-desc">Kode QRIS untuk di-scan akan muncul setelah pesanan dibuat. Bayar sesuai total Rp <?= number_format($totalRp, 0, ',', '.') ?> &amp; diverifikasi kasir.</span>
            </div>
        </div>

        <div class="card" style="margin-bottom:14px; padding:14px;">
            <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--text-muted); margin-bottom:6px;">
                <span>Subtotal · <?= esc($totalQty) ?> cup</span>
                <span>Rp <?= number_format($totalRp, 0, ',', '.') ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:16px; font-weight:800;">
                <span>Total bayar</span>
                <span style="font-size:18px; color:var(--accent);">Rp <?= number_format($totalRp, 0, ',', '.') ?></span>
            </div>
        </div>

        <?php if (! $tokoBuka): ?>
            <div class="alert alert-error" style="margin-bottom:14px;">
                <strong>Toko Sedang Tutup</strong> · Jam operasional <?= esc($jamOperasional['label_jam']) ?> (sekarang <?= esc($jamOperasional['waktu_sekarang']) ?>). Pesanan tidak dapat dikirim di luar jam operasional.
            </div>
        <?php endif; ?>

        <button type="submit" id="btn-submit-bayar" class="btn btn-primary btn-block" <?= ! $tokoBuka ? 'disabled' : '' ?>>
            <?= $tokoBuka ? 'Bayar Rp ' . number_format($totalRp, 0, ',', '.') : 'Toko Sedang Tutup · Buka ' . esc($jamOperasional['jam_buka_label']) ?>
        </button>
    </form>

    <script>
    const paymentMethodsMap = <?= json_encode($paymentMethods, JSON_UNESCAPED_UNICODE) ?>;
    function setLayanan(btn) {
        document.querySelectorAll('.layanan-pill').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('input-layanan').value = btn.dataset.val;
    }
    function updateMetodeGuide() {
        const metode = document.getElementById('input-metode').value;
        const info = paymentMethodsMap[metode] || { label: metode, type: 'qris' };
        const totalTxt = 'Rp <?= number_format($totalRp, 0, ',', '.') ?>';
        const titleEl = document.getElementById('pay-guide-title');
        const descEl = document.getElementById('pay-guide-desc');
        const submitEl = document.getElementById('btn-submit-bayar');

        if (info.type === 'tunai') {
            titleEl.textContent = 'Bayar tunai di meja kasir';
            descEl.textContent = 'Tunjukkan kode pesanan Anda ke petugas kasir setelah menekan tombol pesan.';
            submitEl.textContent = 'Pesan & Bayar di Kasir (' + totalTxt + ')';
        } else if (info.type === 'ewallet') {
            titleEl.textContent = 'Bayar via ' + info.label;
            descEl.textContent = 'Nomor tujuan ' + info.label + ' akan muncul setelah pesanan dibuat. Transfer ' + totalTxt + ' & diverifikasi kasir.';
            submitEl.textContent = 'Pesan via ' + info.label + ' (' + totalTxt + ')';
        } else if (info.type === 'bank') {
            titleEl.textContent = info.label;
            descEl.textContent = 'Nomor rekening tujuan akan muncul setelah pesanan dibuat. Transfer ' + totalTxt + ' & diverifikasi kasir.';
            submitEl.textContent = 'Pesan via ' + info.label + ' (' + totalTxt + ')';
        } else {
            titleEl.textContent = 'Bayar via QRIS';
            descEl.textContent = 'Kode QRIS untuk di-scan akan muncul setelah pesanan dibuat. Bayar sesuai total ' + totalTxt + ' & diverifikasi kasir.';
            submitEl.textContent = 'Bayar ' + totalTxt;
        }
    }

    let isCheckoutSubmitting = false;
    document.getElementById('checkout-form')?.addEventListener('submit', function (e) {
        const submitBtn = document.getElementById('btn-submit-bayar');
        if (e.submitter && e.submitter !== submitBtn) {
            return;
        }
        if (isCheckoutSubmitting) {
            e.preventDefault();
            return;
        }
        isCheckoutSubmitting = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses pesanan...';
        }
    });
    </script>
<?php endif; ?>
<?= $this->endSection() ?>
