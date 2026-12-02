<?= $this->extend('layouts/staff') ?>

<?php
$userNama = session()->get('user')['nama'] ?? ($shift['kasir'] ?? 'Barista');
$this->setData([
    'staffTab'      => 'bar',
    'staffSubtitle' => 'Petugas Shift · ' . $userNama . ' (Kasir & Barista) · ' . date('d M Y · H.i') . ' WIB',
]);
?>

<?= $this->section('topbarActions') ?>
<span class="badge badge-green">● Sinkron real-time</span>
<a href="<?= site_url('stok?mode=darurat') ?>" class="btn btn-sm btn-danger-soft">⚠ Bahan Habis Mendadak?</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:4px;">
    <h1 style="font-size:24px; font-weight:800; margin:0;">Antrean seduh (Bar Display)</h1>
    <span style="font-size:12.5px; color:var(--text-muted);">Terakhir diperbarui <?= date('H.i') ?> WIB</span>
</div>
<p style="color:var(--text-muted); margin:0 0 18px;">Pesanan lunas langsung tampil di sini. Klik <strong>Selesai</strong> otomatis memperbarui status di HP Pelanggan.</p>

<div class="two-col-grid">
    <!-- Kolom Menunggu -->
    <div class="card" style="padding:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h2 style="font-size:17px; font-weight:800; margin:0;">Menunggu Seduh</h2>
            <span class="badge badge-amber"><?= count($menunggu) ?> pesanan</span>
        </div>

        <?php if (empty($menunggu)): ?>
            <div style="color:var(--text-muted); font-size:13px; padding:16px 0;">Tidak ada pesanan menunggu.</div>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($menunggu as $o): ?>
                    <div class="card" style="padding:14px; box-shadow:none;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span style="font-weight:800;"><?= esc($o['nomor_pendek']) ?> · <?= esc($o['pelanggan']) ?></span>
                            <span class="badge badge-gray"><?= esc($o['layanan']) ?></span>
                        </div>
                        <div style="font-weight:600; margin-bottom:8px;">
                            <?php $summary = array_map(static fn($i) => $i['qty'] . ' ' . $i['nama'], $o['items']); echo esc(implode(' + ', $summary)); ?>
                        </div>
                        <?php if (! empty($o['catatan'])): ?>
                            <div class="alert alert-amber" style="margin-bottom:10px;"><?= esc($o['catatan']) ?></div>
                        <?php endif; ?>
                        <div style="display:flex; justify-content:space-between; font-size:12.5px; color:var(--text-muted); margin-bottom:10px;">
                            <span>Otomatis dari konfirmasi bayar</span>
                            <span><?= esc($o['waktu']) ?></span>
                        </div>
                        <form action="<?= site_url('barista/antrean/' . $o['id'] . '/mulai') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary btn-block">Mulai Seduh</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Kolom Diproses -->
    <div class="card" style="padding:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h2 style="font-size:17px; font-weight:800; margin:0;">Sedang Diseduh</h2>
            <span class="badge badge-orange"><?= count($diproses) ?> pesanan</span>
        </div>

        <?php if (empty($diproses)): ?>
            <div style="color:var(--text-muted); font-size:13px; padding:16px 0;">Belum ada pesanan sedang diracik.</div>
        <?php else: ?>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <?php foreach ($diproses as $o): ?>
                    <div class="card" style="padding:14px; box-shadow:none;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span style="font-weight:800;"><?= esc($o['nomor_pendek']) ?> · <?= esc($o['pelanggan']) ?></span>
                            <span class="badge badge-gray"><?= esc($o['layanan']) ?></span>
                        </div>
                        <div style="font-weight:600; margin-bottom:8px;">
                            <?php $summary = array_map(static fn($i) => $i['qty'] . ' ' . $i['nama'], $o['items']); echo esc(implode(' + ', $summary)); ?>
                        </div>
                        <?php if (! empty($o['catatan'])): ?>
                            <div class="alert alert-amber" style="margin-bottom:10px;"><?= esc($o['catatan']) ?></div>
                        <?php endif; ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <span style="font-size:12.5px; color:var(--text-muted);">Durasi racik</span>
                            <span style="font-size:18px; font-weight:800; color:var(--accent);"><?= esc($o['durasi']) ?></span>
                        </div>
                        <form action="<?= site_url('barista/antrean/' . $o['id'] . '/selesai') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-accent btn-block">✓ Selesai &amp; Panggil Pelanggan</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="alert alert-success" style="margin-top:14px; margin-bottom:0;">
            <strong>1-Klik Update Status Pelanggan</strong><br>
            Menekan tombol di atas langsung memperbarui layar Status Pesanan di HP Pelanggan menjadi <strong>3 Selesai</strong> tanpa perlu kembali ke menu POS.
        </div>
    </div>
</div>

<script>
setTimeout(() => window.location.reload(), 5000);
</script>
<?= $this->endSection() ?>
