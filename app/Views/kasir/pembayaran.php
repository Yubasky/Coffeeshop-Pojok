<?= $this->extend('layouts/staff') ?>

<?php
$userNama = session()->get('user')['nama'] ?? ($shift['kasir'] ?? 'Petugas');
$this->setData([
    'staffTab'      => 'pos',
    'staffSubtitle' => 'Petugas Shift · ' . $userNama . ' (Kasir & Barista) · ' . date('d M Y · H.i') . ' WIB',
]);
$isBatal        = ($order['status_bar'] ?? '') === 'Dibatalkan';
$isLunas        = ($order['status_bayar'] ?? '') === 'Lunas';
$isOnlineOrder  = ($order['kanal'] ?? '') === 'Online' || strtoupper((string) ($order['dipesan_oleh'] ?? '')) === 'MANDIRI';
$canEditItem    = ! $isOnlineOrder && ! $isLunas && ! $isBatal && ($order['status_bar'] ?? '') === 'Menunggu';
$canCancel      = ($order['status_bar'] ?? '') === 'Menunggu';
$defaultMetode  = strtoupper((string) ($order['metode'] ?? 'QRIS')) === 'TUNAI' ? 'TUNAI' : 'QRIS';
?>

<?= $this->section('topbarActions') ?>
<?php if (! empty($shift['aktif'])): ?>
    <span class="badge badge-green">● Shift <?= esc(ucfirst(strtolower($shift['jenis'] ?? 'Pagi'))) ?></span>
<?php else: ?>
    <span class="badge badge-red">Shift Tutup</span>
<?php endif; ?>
<a href="<?= site_url('kasir/pos?view=antrean') ?>" class="btn btn-sm">← Antrean</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
    <h1 style="font-size:24px; font-weight:800; margin:0;">Verifikasi bayar &amp; struk</h1>
    <div style="display:flex; gap:8px; align-items:center;">
        <span class="badge badge-gray"><?= esc($order['kode']) ?></span>
        <?php if ($isBatal): ?>
            <span class="badge badge-red">Dibatalkan</span>
        <?php else: ?>
            <span class="badge <?= $isLunas ? 'badge-green' : 'badge-amber' ?>">
                <?= esc($order['status_bayar']) ?>
            </span>
        <?php endif; ?>
    </div>
</div>

<div class="two-col-grid">
    <!-- Kiri: Verifikasi Pembayaran -->
    <div class="card" style="padding:20px;">
        <h2 style="font-size:18px; font-weight:800; margin:0 0 12px;">
            <?= esc($order['pelanggan']) ?> · <?= esc($order['layanan']) ?>
        </h2>

        <?php foreach ($order['items'] as $it): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:13.5px; margin-bottom:8px; gap:8px;">
                <div>
                    <span><?= esc($it['qty']) ?> × <?= esc($it['nama']) ?></span>
                    <?php if (! empty($it['catatan'])): ?>
                        <div style="font-size:12px; color:var(--text-muted);"><?= esc($it['catatan']) ?></div>
                    <?php endif; ?>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <?php if ($canEditItem && ! empty($it['menu_id'])): ?>
                        <form action="<?= site_url('kasir/pembayaran/' . $order['id'] . '/item') ?>" method="post" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="menu_id" value="<?= (int) $it['menu_id'] ?>">
                            <button type="submit" name="delta" value="-1" class="btn btn-sm" style="padding:2px 8px;">−</button>
                            <button type="submit" name="delta" value="1" class="btn btn-sm" style="padding:2px 8px;">+</button>
                        </form>
                    <?php endif; ?>
                    <span style="font-weight:600;">Rp <?= number_format($it['qty'] * $it['harga'], 0, ',', '.') ?></span>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($canEditItem && ! empty($menus)): ?>
            <form action="<?= site_url('kasir/pembayaran/' . $order['id'] . '/item') ?>" method="post" style="display:flex; gap:6px; margin:10px 0 12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="delta" value="1">
                <select name="menu_id" class="input" style="padding:6px 10px; font-size:13px;">
                    <?php foreach ($menus as $m): ?>
                        <option value="<?= (int) $m['id'] ?>">+ <?= esc($m['nama']) ?> (Rp <?= number_format($m['harga'], 0, ',', '.') ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm">Tambah Item</button>
            </form>
        <?php elseif ($isOnlineOrder && ! $isLunas && ! $isBatal): ?>
            <div style="font-size:12px; color:var(--text-muted); background:var(--surface-muted); padding:8px 10px; border-radius:8px; margin:8px 0 10px;">
                Pesanan <strong>Online (Mandiri)</strong> dibuat oleh pelanggan — daftar item terkunci dan tidak dapat diubah oleh kasir.
            </div>
        <?php endif; ?>

        <?php if (! empty($order['catatan'])): ?>
            <div class="alert alert-amber" style="margin:10px 0;">Racikan: <?= esc($order['catatan']) ?></div>
        <?php endif; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border); padding-top:10px; margin:10px 0 16px;">
            <span style="font-weight:700;">Total tagihan</span>
            <span style="font-size:20px; font-weight:800; color:var(--accent);">Rp <?= number_format($order['total'], 0, ',', '.') ?></span>
        </div>

        <?php if ($isBatal): ?>
            <div class="alert alert-error" style="margin-bottom:0;">
                <strong>Pesanan telah dibatalkan.</strong><br>
                Alasan: <?= esc($order['alasan_pembatalan'] ?? '-') ?>
            </div>
        <?php elseif ($isLunas): ?>
            <div class="alert alert-success" style="margin-bottom:12px;">
                ✓ Lunas via <strong><?= esc($order['metode']) ?></strong>
                <?php if (($order['metode'] ?? '') === 'Tunai' && ($order['uang_diterima'] ?? null) !== null): ?>
                    · Diterima Rp <?= number_format((int) $order['uang_diterima'], 0, ',', '.') ?>
                    · Kembalian Rp <?= number_format((int) ($order['kembalian'] ?? 0), 0, ',', '.') ?>
                <?php endif; ?>
            </div>
            <a href="<?= site_url('barista/antrean') ?>" class="btn btn-primary btn-block">Buka Antrean Seduh →</a>
        <?php else: ?>
            <?php
            $sisaDetik   = max(0, (int) ($order['sisa_detik_bayar'] ?? 0));
            $batasWib    = (string) ($order['batas_bayar_wib'] ?? '');
            $countdownMm = str_pad((string) intdiv($sisaDetik, 60), 2, '0', STR_PAD_LEFT);
            $countdownSs = str_pad((string) ($sisaDetik % 60), 2, '0', STR_PAD_LEFT);
            ?>
            <div class="alert <?= $sisaDetik <= 180 ? 'alert-error' : 'alert-amber' ?>" id="kasir-deadline-box" data-sisa-detik="<?= $sisaDetik ?>" style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:14px;">
                <div style="font-size:12.5px;">
                    <strong>Batas Waktu Pembayaran (15 Menit)</strong><br>
                    Pesanan belum dibayar akan dibatalkan otomatis<?= $batasWib !== '' ? ' pada <strong>' . esc($batasWib) . '</strong>' : '' ?>.
                </div>
                <div id="kasir-countdown-timer" style="font-size:18px; font-weight:800; font-variant-numeric:tabular-nums; flex-shrink:0;">
                    <?= $countdownMm ?>:<?= $countdownSs ?>
                </div>
            </div>
            <form action="<?= site_url('kasir/pembayaran/' . $order['id'] . '/bayar') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="metode" id="pay-metode" value="<?= esc($defaultMetode) ?>">

                <?php if ($isOnlineOrder): ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; background:var(--surface-muted); padding:10px 12px; border-radius:10px; margin-bottom:12px;">
                        <div>
                            <div style="font-size:11.5px; color:var(--text-muted);">Metode pilihan pelanggan (Online)</div>
                            <div style="font-weight:800; font-size:14px;"><?= $defaultMetode === 'TUNAI' ? 'Tunai di Kasir' : 'QRIS Statis' ?></div>
                        </div>
                        <span class="badge badge-orange">Tinggal Konfirmasi</span>
                    </div>
                <?php else: ?>
                    <div class="pill-group" style="margin-bottom:14px;">
                        <button type="button" class="pill pay-pill <?= $defaultMetode === 'QRIS' ? 'active' : '' ?>" onclick="setPayMetode(this, 'QRIS')">QRIS Statis</button>
                        <button type="button" class="pill pay-pill <?= $defaultMetode === 'TUNAI' ? 'active' : '' ?>" onclick="setPayMetode(this, 'TUNAI')">Tunai</button>
                    </div>
                <?php endif; ?>

                <div id="box-qris" class="card" style="background:var(--surface-muted); box-shadow:none; margin-bottom:12px; display:<?= $defaultMetode === 'QRIS' ? 'block' : 'none' ?>;">
                    <div style="font-weight:700; margin-bottom:4px;">Verifikasi QRIS Statis</div>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:10px;">Cocokkan nominal Rp <?= number_format($order['total'], 0, ',', '.') ?> pada mutasi masuk toko.</div>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; color:var(--green-text);">
                        <input type="checkbox" checked> Rp <?= number_format($order['total'], 0, ',', '.') ?> sudah masuk ke rekening toko
                    </label>
                </div>

                <div id="box-tunai" style="display:<?= $defaultMetode === 'TUNAI' ? 'block' : 'none' ?>; margin-bottom:14px;">
                    <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:6px;">Nominal uang tunai diterima dari pelanggan</div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <input type="number" name="uang_diterima" id="tunai-diterima" class="input" min="<?= (int) $order['total'] ?>" value="<?= (int) $order['total'] ?>" oninput="hitungKembalian(<?= (int) $order['total'] ?>)">
                        <input type="text" id="tunai-kembalian" class="input" readonly value="Kembalian · Rp 0">
                    </div>
                </div>

                <button type="submit" class="btn btn-accent btn-block" <?= empty($shift['aktif']) ? 'disabled' : '' ?>>
                    Konfirmasi Lunas &amp; Potong Stok →
                </button>
                <?php if (empty($shift['aktif'])): ?>
                    <div class="alert alert-error" style="margin-top:10px; margin-bottom:0;">
                        Belum ada shift aktif. Buka shift terlebih dahulu di halaman POS atau Manajemen Shift.
                    </div>
                <?php endif; ?>

                <div class="alert alert-success" style="margin-top:12px; margin-bottom:0;">
                    ✓ Saat pembayaran dikonfirmasi Lunas, stok bahan baku otomatis berkurang sesuai resep dan pesanan masuk ke <strong>Antrean Seduh</strong>.
                </div>
            </form>
        <?php endif; ?>
    </div>

    <!-- Kanan: Pratinjau Struk Resmi & Pembatalan -->
    <div style="display:flex; flex-direction:column; gap:14px;">
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h3 style="font-size:16px; font-weight:800; margin:0;">Pratinjau Struk Resmi</h3>
                <a href="<?= site_url('kasir/pembayaran/' . $order['id'] . '/struk') ?>" class="btn btn-sm">Cetak Struk</a>
            </div>
            <div style="background:var(--surface-subtle); border:1px dashed var(--border); border-radius:10px; padding:12px 14px; font-size:12.5px; color:var(--text-muted);">
                <div style="font-weight:800; color:var(--text); margin-bottom:4px;">POJOK UKM TANJUNG GADING · <?= esc($order['kode']) ?></div>
                <div>Pelanggan: <?= esc($order['pelanggan']) ?> (<?= esc($order['layanan']) ?>) · <?= esc($order['waktu_bayar'] ?? $order['waktu']) ?></div>
                <?php if (! empty($order['nama_kasir'])): ?>
                    <div>Kasir: <?= esc($order['nama_kasir']) ?></div>
                <?php endif; ?>
                <div style="border-top:1px dashed var(--border); margin:8px 0; padding-top:8px;">
                    <?php foreach ($order['items'] as $it): ?>
                        <div style="display:flex; justify-content:space-between; color:var(--text);">
                            <span><?= esc($it['qty']) ?> × <?= esc($it['nama']) ?></span>
                            <span>Rp <?= number_format($it['qty'] * $it['harga'], 0, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="display:flex; justify-content:space-between; font-weight:800; color:var(--text); border-top:1px dashed var(--border); padding-top:6px;">
                    <span>TOTAL (<?= esc($order['metode']) ?>)</span>
                    <span>Rp <?= number_format($order['total'], 0, ',', '.') ?></span>
                </div>
                <?php if ($isLunas && ($order['metode'] ?? '') === 'Tunai' && ($order['uang_diterima'] ?? null) !== null): ?>
                    <div style="display:flex; justify-content:space-between; margin-top:4px;">
                        <span>Tunai diterima</span>
                        <span>Rp <?= number_format((int) $order['uang_diterima'], 0, ',', '.') ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span>Kembalian</span>
                        <span>Rp <?= number_format((int) ($order['kembalian'] ?? 0), 0, ',', '.') ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($canCancel): ?>
            <div class="card">
                <h3 style="font-size:16px; font-weight:800; margin:0 0 10px;">Batalkan pesanan (status Menunggu)</h3>
                <form action="<?= site_url('kasir/pembayaran/' . $order['id'] . '/batal') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <input type="text" name="alasan" maxlength="255" class="input" placeholder="Alasan wajib * · Contoh: Pelanggan ubah pesanan" required>
                    </div>
                    <button type="submit" class="btn btn-danger-soft btn-block">Batalkan Pesanan</button>
                    <div style="font-size:12px; color:var(--text-muted); margin-top:8px;">Jika sudah lunas, stok bahan baku otomatis dikembalikan dan tercatat di riwayat aktivitas.</div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function setPayMetode(btn, val) {
    document.querySelectorAll('.pay-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('pay-metode').value = val;
    document.getElementById('box-qris').style.display = val === 'QRIS' ? 'block' : 'none';
    document.getElementById('box-tunai').style.display = val === 'TUNAI' ? 'block' : 'none';
}
function hitungKembalian(total) {
    const diterima = parseInt(document.getElementById('tunai-diterima').value || '0', 10);
    const kembali = Math.max(0, diterima - total);
    document.getElementById('tunai-kembalian').value = 'Kembalian · Rp ' + kembali.toLocaleString('id-ID');
}
(function () {
    const box = document.getElementById('kasir-deadline-box');
    const timerEl = document.getElementById('kasir-countdown-timer');
    if (!box || !timerEl) return;
    let remaining = parseInt(box.getAttribute('data-sisa-detik') || '0', 10);
    const interval = setInterval(() => {
        if (remaining <= 0) {
            clearInterval(interval);
            window.location.reload();
            return;
        }
        remaining--;
        const m = String(Math.floor(remaining / 60)).padStart(2, '0');
        const s = String(remaining % 60).padStart(2, '0');
        timerEl.textContent = m + ':' + s;
        if (remaining <= 180) {
            box.classList.remove('alert-amber');
            box.classList.add('alert-error');
        }
        if (remaining <= 0) {
            clearInterval(interval);
            setTimeout(() => window.location.reload(), 400);
        }
    }, 1000);
})();
</script>
<?= $this->endSection() ?>
