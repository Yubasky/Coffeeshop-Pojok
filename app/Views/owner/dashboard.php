<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
    <h1 style="font-size:26px; font-weight:800; margin:0;">Dashboard Pemasukan</h1>
    <button type="button" class="btn btn-sm" onclick="window.print()">Ekspor / Cetak Rekap</button>
</div>

<?php if (! empty($alertBahan)): ?>
    <div class="alert-banner-owner">
        <div>
            <div style="font-weight:800; font-size:13.5px;">⚠ Peringatan Stok Menipis (Pantauan Jarak Jauh)</div>
            <div style="font-size:12.5px;">
                <?php
                $summaryTxt = array_map(
                    static fn($b) => $b['nama'] . ' (' . number_format((float) $b['stok'], 0, ',', '.') . ' ' . $b['satuan'] . ' · ' . $b['status'] . ')',
                    array_slice($alertBahan, 0, 3)
                );
                echo esc(implode(' & ', $summaryTxt));
                ?>
                — Segera lakukan restock atau pantau petugas shift.
            </div>
        </div>
        <a href="<?= site_url('stok') ?>" class="btn btn-accent btn-sm">Kelola Restock →</a>
    </div>
<?php endif; ?>

<form action="<?= site_url('owner/dashboard') ?>" method="get" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
    <div class="pill-group">
        <a href="<?= site_url('owner/dashboard?periode=Shift') ?>" class="pill <?= $periode === 'Shift' ? 'active' : '' ?>">Shift</a>
        <a href="<?= site_url('owner/dashboard?periode=Harian&tanggal=' . urlencode($tanggal)) ?>" class="pill <?= $periode === 'Harian' ? 'active' : '' ?>">Harian</a>
        <a href="<?= site_url('owner/dashboard?periode=Bulanan&bulan=' . urlencode($bulan)) ?>" class="pill <?= $periode === 'Bulanan' ? 'active' : '' ?>">Bulanan</a>
    </div>
    <input type="hidden" name="periode" value="<?= esc($periode) ?>">
    <?php if ($periode === 'Bulanan'): ?>
        <input type="month" name="bulan" value="<?= esc($bulan) ?>" class="input" style="max-width:170px; padding:6px 10px;" onchange="this.form.submit()">
    <?php elseif ($periode === 'Harian'): ?>
        <input type="date" name="tanggal" value="<?= esc($tanggal) ?>" class="input" style="max-width:170px; padding:6px 10px;" onchange="this.form.submit()">
    <?php endif; ?>
</form>

<p style="font-size:13px; color:var(--text-muted); margin:0 0 16px;">
    Rekap <?= esc(strtolower($periode)) ?>
    <?= $periode === 'Harian' ? '(' . esc($tanggal) . ')' : ($periode === 'Bulanan' ? '(' . esc($bulan) . ')' : '(Shift Aktif / Terakhir)') ?>
    · sumber <code>v_ringkasan_shift</code> (transaksi lunas, di luar pesanan dibatalkan).
</p>

<!-- KPI Pemasukan (Sesuai SRS: Total Penjualan, Transaksi Lunas, Rata-rata, Ringkasan Pembatalan) -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px; margin-bottom:18px;">
    <div class="card">
        <div style="font-size:13px; color:var(--text-muted); margin-bottom:6px;">Total Penjualan Bersih</div>
        <div style="font-size:24px; font-weight:800; color:var(--accent);">Rp <?= number_format((int) $summary['total_penjualan'], 0, ',', '.') ?></div>
        <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px;"><?= (int) $summary['jumlah_transaksi'] ?> transaksi lunas</div>
    </div>
    <div class="card">
        <div style="font-size:13px; color:var(--text-muted); margin-bottom:6px;">Transaksi Lunas</div>
        <div style="font-size:24px; font-weight:800;"><?= (int) $summary['jumlah_transaksi'] ?> pesanan</div>
        <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px;">Online &amp; Kasir Langsung</div>
    </div>
    <div class="card">
        <div style="font-size:13px; color:var(--text-muted); margin-bottom:6px;">Rata-rata per Transaksi</div>
        <div style="font-size:24px; font-weight:800;">Rp <?= number_format((int) $summary['rata_rata'], 0, ',', '.') ?></div>
        <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px;">Terlaris: <?= esc($summary['menu_terlaris_utama']) ?></div>
    </div>
    <div class="card">
        <div style="font-size:13px; color:var(--text-muted); margin-bottom:6px;">Ringkasan Pembatalan</div>
        <div style="font-size:24px; font-weight:800;"><?= (int) $summary['batal_sudah_bayar'] + (int) $summary['batal_belum_bayar'] ?> pesanan</div>
        <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px;">
            Lunas batal: <?= (int) $summary['batal_sudah_bayar'] ?> (Rp <?= number_format((int) $summary['nominal_batal_bayar'], 0, ',', '.') ?>)
        </div>
    </div>
</div>

<!-- Grafik Pemasukan per Jam & QRIS vs Tunai -->
<?php
$maxBucket = max(1, ...array_values($hourlyBuckets));
?>
<div style="display:grid; grid-template-columns:1.5fr 1fr; gap:16px; margin-bottom:18px;">
    <div class="card">
        <div style="font-weight:800; font-size:15px; margin-bottom:2px;">Pemasukan per jam (WIB)</div>
        <div style="font-size:12.5px; color:var(--text-muted); margin-bottom:14px;">Dalam ribuan rupiah · periode <?= esc(strtolower($periode)) ?></div>

        <div class="chart-bars">
            <?php $idx = 0; ?>
            <?php foreach ($hourlyBuckets as $label => $nominal): ?>
                <?php
                $ribu   = (int) round($nominal / 1000);
                $height = $nominal > 0 ? max(16, (int) round(($nominal / $maxBucket) * 96)) : 6;
                $cls    = $idx < 2 ? 'chart-bar-accent' : 'chart-bar-dark';
                $idx++;
                ?>
                <div class="chart-bar-col">
                    <div style="font-size:12px; font-weight:700; margin-bottom:6px;"><?= esc($ribu) ?></div>
                    <div class="chart-bar-fill <?= $cls ?>" style="height:<?= $height ?>px;"></div>
                    <div style="font-size:12px; color:var(--text-muted); margin-top:6px;"><?= esc($label) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div style="font-weight:800; font-size:15px; margin-bottom:14px;">QRIS vs Tunai</div>
        <div style="display:flex; height:14px; border-radius:999px; overflow:hidden; margin-bottom:18px; background:var(--surface-muted); gap:2px;">
            <div style="width:<?= (int) $summary['qris_persen'] ?>%; background:var(--accent);"></div>
            <div style="width:<?= (int) $summary['tunai_persen'] ?>%; background:var(--primary);"></div>
        </div>
        <div style="margin-bottom:12px;">
            <div style="font-size:13px; color:var(--text-muted);">QRIS · <?= (int) $summary['qris_persen'] ?>%</div>
            <div style="font-size:18px; font-weight:800; color:var(--accent);">Rp <?= number_format((int) $summary['total_qris'], 0, ',', '.') ?></div>
        </div>
        <div>
            <div style="font-size:13px; color:var(--text-muted);">Tunai · <?= (int) $summary['tunai_persen'] ?>%</div>
            <div style="font-size:18px; font-weight:800;">Rp <?= number_format((int) $summary['total_tunai'], 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<!-- Daftar Menu Terlaris (FR-21) -->
<div class="table-wrap" style="margin-bottom:18px;">
    <table>
        <thead>
            <tr>
                <th>Menu Terlaris</th>
                <th>Kategori</th>
                <th>Porsi Terjual</th>
                <th>Total Omzet</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($topMenus)): ?>
                <tr>
                    <td colspan="4" style="text-align:center; color:var(--text-muted); padding:18px;">
                        Belum ada transaksi lunas pada periode ini.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($topMenus as $tm): ?>
                    <tr>
                        <td style="font-weight:700;"><?= esc($tm['nama']) ?></td>
                        <td><span class="badge badge-gray"><?= esc($tm['kategori']) ?></span></td>
                        <td><?= (int) $tm['qty_terjual'] ?> cup</td>
                        <td style="font-weight:700;">Rp <?= number_format((int) $tm['total_omzet'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Tabel Rekap per Shift (Langsung dari v_ringkasan_shift) -->
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Tanggal &amp; Shift</th>
                <th>Petugas Pembuka</th>
                <th>Status</th>
                <th>Transaksi Lunas</th>
                <th>Tunai</th>
                <th>QRIS</th>
                <th>Total Penjualan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rekapShifts)): ?>
                <tr>
                    <td colspan="7" style="text-align:center; color:var(--text-muted); padding:20px;">
                        Tidak ada data shift pada periode ini.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($rekapShifts as $rs): ?>
                    <tr>
                        <td style="font-weight:600;"><?= esc(date('d M Y', strtotime((string) $rs['tanggal']))) ?> · <?= esc($rs['jenis_shift']) ?></td>
                        <td><?= esc($rs['nama_kasir_pembuka'] ?? '-') ?></td>
                        <td>
                            <span class="badge <?= ($rs['status'] ?? '') === 'AKTIF' ? 'badge-green' : 'badge-gray' ?>">
                                <?= esc($rs['status'] ?? '-') ?>
                            </span>
                        </td>
                        <td><?= (int) ($rs['jumlah_transaksi_lunas'] ?? 0) ?> transaksi</td>
                        <td>Rp <?= number_format((int) ($rs['total_tunai'] ?? 0), 0, ',', '.') ?></td>
                        <td>Rp <?= number_format((int) ($rs['total_qris'] ?? 0), 0, ',', '.') ?></td>
                        <td style="font-weight:700;">Rp <?= number_format((int) ($rs['total_penjualan'] ?? 0), 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="font-weight:800; background:var(--surface-subtle);">
                    <td colspan="3">Total Periode (<?= count($rekapShifts) ?> Shift)</td>
                    <td><?= (int) $summary['jumlah_transaksi'] ?> transaksi</td>
                    <td>Rp <?= number_format((int) $summary['total_tunai'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((int) $summary['total_qris'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((int) $summary['total_penjualan'], 0, ',', '.') ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
