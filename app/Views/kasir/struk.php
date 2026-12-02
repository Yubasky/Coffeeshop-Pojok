<?= $this->extend('layouts/staff') ?>

<?php $this->setData(['staffTab' => 'pos', 'staffSubtitle' => 'Petugas Shift · Struk Pembayaran Resmi']); ?>

<?= $this->section('topbarActions') ?>
<button type="button" class="btn btn-sm btn-primary" onclick="window.print()">Cetak Struk</button>
<a href="<?= site_url('kasir/pos') ?>" class="btn btn-sm">← Kembali ke POS</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card" style="max-width:420px; margin:0 auto; padding:24px;">
    <div style="text-align:center; border-bottom:1px dashed var(--border); padding-bottom:12px; margin-bottom:12px;">
        <img class="brand-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM" style="margin:0 auto 8px;">
        <div style="font-weight:800; font-size:16px;">POJOK UKM TANJUNG GADING</div>
        <div style="font-size:12px; color:var(--text-muted);">Struk Pembayaran Resmi</div>
    </div>

    <div style="font-size:13px; margin-bottom:12px; display:grid; gap:4px;">
        <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-muted);">No. Pesanan</span><strong><?= esc($order['kode'] ?? '-') ?></strong></div>
        <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-muted);">Pelanggan</span><span><?= esc($order['pelanggan'] ?? '-') ?> (<?= esc($order['layanan'] ?? '-') ?>)</span></div>
        <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-muted);">Waktu Bayar</span><span><?= esc($order['waktu_bayar'] ?? ($order['waktu'] ?? date('H.i') . ' WIB')) ?></span></div>
        <?php if (! empty($order['nama_kasir'])): ?>
            <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-muted);">Kasir</span><span><?= esc($order['nama_kasir']) ?></span></div>
        <?php endif; ?>
        <div style="display:flex; justify-content:space-between;"><span style="color:var(--text-muted);">Metode</span><span><?= esc($order['metode'] ?? 'TUNAI') ?> (<?= esc($order['status_bayar'] ?? '-') ?>)</span></div>
    </div>

    <div style="border-top:1px dashed var(--border); border-bottom:1px dashed var(--border); padding:10px 0; margin-bottom:12px;">
        <?php foreach (($order['items'] ?? []) as $it): ?>
            <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                <span><?= esc($it['qty']) ?> × <?= esc($it['nama']) ?></span>
                <span>Rp <?= number_format((int) $it['qty'] * (int) $it['harga'], 0, ',', '.') ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; font-weight:800; font-size:16px;">
        <span>TOTAL</span>
        <span style="font-size:18px; color:var(--accent);">Rp <?= number_format((int) ($order['total'] ?? 0), 0, ',', '.') ?></span>
    </div>

    <?php if (($order['metode'] ?? '') === 'Tunai' && ($order['uang_diterima'] ?? null) !== null): ?>
        <div style="font-size:13px; color:var(--text-muted); margin-top:8px; display:grid; gap:3px;">
            <div style="display:flex; justify-content:space-between;"><span>Uang Diterima</span><span>Rp <?= number_format((int) $order['uang_diterima'], 0, ',', '.') ?></span></div>
            <div style="display:flex; justify-content:space-between; font-weight:700; color:var(--text);"><span>Kembalian</span><span>Rp <?= number_format((int) ($order['kembalian'] ?? 0), 0, ',', '.') ?></span></div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
