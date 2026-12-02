<?= $this->extend('layouts/staff') ?>

<?php
$this->setData([
    'staffTab'      => 'pos',
    'staffSubtitle' => 'Petugas Shift · ' . ($shift['kasir'] ?? 'Rina') . ' (Kasir & Barista) · 19 Nov 2026',
]);
?>

<?= $this->section('topbarActions') ?>
<span class="badge badge-green">● Shift Pagi</span>
<a href="<?= site_url('kasir/pos') ?>" class="btn btn-sm">← Antrean</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
    <h1 style="font-size:24px; font-weight:800; margin:0;">Verifikasi bayar &amp; struk</h1>
    <div style="display:flex; gap:8px; align-items:center;">
        <span class="badge badge-gray"><?= esc($order['kode']) ?></span>
        <span class="badge <?= $order['status_bayar'] === 'Lunas' ? 'badge-green' : 'badge-amber' ?>">
            <?= esc($order['status_bayar']) ?>
        </span>
    </div>
</div>

<div class="two-col-grid">
    <!-- Kiri: Verifikasi Pembayaran -->
    <div class="card" style="padding:20px;">
        <h2 style="font-size:18px; font-weight:800; margin:0 0 12px;">
            <?= esc($order['pelanggan']) ?> · <?= esc($order['layanan']) ?>
        </h2>

        <?php foreach ($order['items'] as $it): ?>
            <div style="display:flex; justify-content:space-between; font-size:13.5px; margin-bottom:6px;">
                <span><?= esc($it['qty']) ?> × <?= esc($it['nama']) ?></span>
                <span>Rp <?= number_format($it['qty'] * $it['harga'], 0, ',', '.') ?></span>
            </div>
        <?php endforeach; ?>

        <?php if (! empty($order['catatan'])): ?>
            <div class="alert alert-amber" style="margin:10px 0;">Racikan: <?= esc($order['catatan']) ?></div>
        <?php endif; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border); padding-top:10px; margin:10px 0 16px;">
            <span style="font-weight:700;">Total tagihan</span>
            <span style="font-size:20px; font-weight:800; color:var(--accent);">Rp <?= number_format($order['total'], 0, ',', '.') ?></span>
        </div>

        <form action="<?= site_url('kasir/pembayaran/' . $order['id'] . '/bayar') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="metode" id="pay-metode" value="<?= esc($order['metode']) ?>">

            <div class="pill-group" style="margin-bottom:14px;">
                <button type="button" class="pill pay-pill <?= $order['metode'] === 'QRIS' ? 'active' : '' ?>" onclick="setPayMetode(this, 'QRIS')">QRIS · verifikasi</button>
                <button type="button" class="pill pay-pill <?= $order['metode'] === 'Tunai' ? 'active' : '' ?>" onclick="setPayMetode(this, 'Tunai')">Tunai</button>
            </div>

            <div class="card" style="background:var(--surface-muted); box-shadow:none; margin-bottom:12px;">
                <div style="font-weight:700; margin-bottom:4px;">Verifikasi QRIS Statis</div>
                <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:10px;">Cocokkan nominal, waktu, dan referensi mutasi.</div>
                <div class="form-group">
                    <input type="text" name="referensi_qris" class="input" placeholder="Referensi mutasi · QR-191126-0091">
                </div>
                <label style="display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; color:var(--green-text);">
                    <input type="checkbox" checked> Rp <?= number_format($order['total'], 0, ',', '.') ?> sudah masuk ke rekening toko
                </label>
            </div>

            <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:6px;">Jika metode diganti ke Tunai</div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:14px;">
                <input type="number" id="tunai-diterima" class="input" placeholder="Tunai diterima · Rp 50.000" value="50000" oninput="hitungKembalian(<?= (int) $order['total'] ?>)">
                <input type="text" id="tunai-kembalian" class="input" readonly value="Kembalian · Rp <?= number_format(max(0, 50000 - $order['total']), 0, ',', '.') ?>">
            </div>

            <?php if ($order['status_bayar'] !== 'Lunas'): ?>
                <button type="submit" class="btn btn-accent btn-block">Konfirmasi Lunas &amp; Masuk Antrean Seduh →</button>
            <?php else: ?>
                <a href="<?= site_url('barista/antrean') ?>" class="btn btn-primary btn-block">Buka Antrean Seduh →</a>
            <?php endif; ?>

            <div class="alert alert-success" style="margin-top:12px; margin-bottom:0;">
                ✓ <strong>Otomatis (Double Job):</strong> Saat Lunas, pesanan langsung diteruskan ke tab <strong>Antrean Seduh</strong> tanpa klik kirim manual terpisah.
            </div>
        </form>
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
                <div>Pelanggan: <?= esc($order['pelanggan']) ?> (<?= esc($order['layanan']) ?>) · <?= esc($order['waktu']) ?></div>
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
            </div>
        </div>

        <div class="card">
            <h3 style="font-size:16px; font-weight:800; margin:0 0 10px;">Batalkan pesanan (jika belum diracik)</h3>
            <form action="<?= site_url('kasir/pembayaran/' . $order['id'] . '/batal') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <input type="text" name="alasan" class="input" placeholder="Alasan wajib * · Contoh: Pelanggan ubah pesanan" required>
                </div>
                <button type="submit" class="btn btn-danger-soft btn-block">Batalkan &amp; Beri Tahu Pelanggan</button>
                <div style="font-size:12px; color:var(--text-muted); margin-top:8px;">Jika sudah lunas, refund dan koreksi tercatat di Audit Log.</div>
            </form>
        </div>
    </div>
</div>

<script>
function setPayMetode(btn, val) {
    document.querySelectorAll('.pay-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('pay-metode').value = val;
}
function hitungKembalian(total) {
    const diterima = parseInt(document.getElementById('tunai-diterima').value || '0', 10);
    const kembali = Math.max(0, diterima - total);
    document.getElementById('tunai-kembalian').value = 'Kembalian · Rp ' + kembali.toLocaleString('id-ID');
}
</script>
<?= $this->endSection() ?>
