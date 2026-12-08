<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php
$bulanNamaMap = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
];
$fmtTanggalId = static function (?string $ymd) use ($bulanNamaMap): string {
    if (! $ymd || preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $ymd, $m) !== 1) {
        return '-';
    }
    return ltrim($m[3], '0') . ' ' . ($bulanNamaMap[$m[2]] ?? $m[2]) . ' ' . $m[1];
};
$fmtBulanId = static function (?string $ym) use ($bulanNamaMap): string {
    if (! $ym || preg_match('/^(\d{4})-(\d{2})/', $ym, $m) !== 1) {
        return '-';
    }
    return ($bulanNamaMap[$m[2]] ?? $m[2]) . ' ' . $m[1];
};

$firstShift    = $rekapShifts[0] ?? null;
$ownerNama     = $ownerNama ?? (string) (session()->get('user')['nama'] ?? 'Owner');
$dicetakTgl    = $fmtTanggalId(date('Y-m-d'));
$dicetakWaktu  = $dicetakTgl . ', ' . date('H.i') . ' WIB';
$totalBatalAll = (int) ($summary['batal_sudah_bayar'] ?? 0) + (int) ($summary['batal_belum_bayar'] ?? 0);

if ($periode === 'Shift') {
    if ($firstShift) {
        $jenisShiftLabel = ucfirst(strtolower((string) ($firstShift['jenis_shift'] ?? 'Pagi')));
        $statusShiftTag  = ($firstShift['status'] ?? '') === 'AKTIF' ? 'Aktif' : 'Terakhir';
        $periodeJudul    = 'Shift ' . $jenisShiftLabel . ' (' . $statusShiftTag . ') — ' . $fmtTanggalId((string) ($firstShift['tanggal'] ?? ''));
        $periodeSub      = 'Menampilkan rekap 1 shift berjalan/terakhir (Shift ' . $jenisShiftLabel . ', ' . $fmtTanggalId((string) ($firstShift['tanggal'] ?? '')) . ') untuk transaksi lunas di luar pesanan dibatalkan.';
    } else {
        $periodeJudul = 'Shift Aktif / Terakhir';
        $periodeSub   = 'Menampilkan rekap 1 shift berjalan/terakhir untuk transaksi lunas di luar pesanan dibatalkan.';
    }
} elseif ($periode === 'Bulanan') {
    $periodeJudul = 'Bulanan — ' . $fmtBulanId($bulan);
    $periodeSub   = 'Menampilkan gabungan seluruh shift pada bulan ' . $fmtBulanId($bulan) . ' untuk transaksi lunas di luar pesanan dibatalkan.';
} else {
    $periodeJudul = 'Harian — ' . $fmtTanggalId($tanggal);
    $periodeSub   = 'Menampilkan gabungan seluruh shift pada tanggal ' . $fmtTanggalId($tanggal) . ' untuk transaksi lunas di luar pesanan dibatalkan.';
}

$hourlyLabelMap = [
    '08–11' => '08.00 – 11.00 WIB',
    '11–14' => '11.00 – 14.00 WIB',
    '14–18' => '14.00 – 18.00 WIB',
    '18–22' => '18.00 – 22.00 WIB',
];
$totalHourlyRp = array_sum($hourlyBuckets);
$totalTopQty   = 0;
$totalTopOmzet = 0;
foreach ($topMenus as $tm) {
    $totalTopQty   += (int) ($tm['qty_terjual'] ?? 0);
    $totalTopOmzet += (int) ($tm['total_omzet'] ?? 0);
}
?>

<!-- Tampilan Layar Interaktif -->
<div class="dashboard-screen-only">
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
            <a href="<?= site_url('owner/dashboard?periode=Shift') ?>" class="pill <?= $periode === 'Shift' ? 'active' : '' ?>">Shift Aktif</a>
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
        <?= esc($periodeSub) ?>
    </p>

    <!-- Ringkasan KPI Pemasukan -->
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
            <div style="font-size:24px; font-weight:800;"><?= $totalBatalAll ?> pesanan</div>
            <div style="font-size:12.5px; color:var(--text-muted); margin-top:4px;">
                Lunas batal: <?= (int) $summary['batal_sudah_bayar'] ?> (Rp <?= number_format((int) $summary['nominal_batal_bayar'], 0, ',', '.') ?>)
            </div>
        </div>
    </div>

    <!-- Grafik Pemasukan per Jam & QRIS vs Tunai -->
    <?php $maxBucket = max(1, ...array_values($hourlyBuckets)); ?>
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

    <!-- Daftar Menu Terlaris -->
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
                            <td><span class="badge badge-gray"><?= esc($tm['kategori'] === 'NON_KOPI' ? 'Non-Kopi' : 'Kopi') ?></span></td>
                            <td><?= (int) $tm['qty_terjual'] ?> cup</td>
                            <td style="font-weight:700;">Rp <?= number_format((int) $tm['total_omzet'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Tabel Rekap per Shift -->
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
                            <td style="font-weight:600;"><?= esc(date('d M Y', strtotime((string) $rs['tanggal']))) ?> · <?= esc(ucfirst(strtolower((string) $rs['jenis_shift']))) ?></td>
                            <td><?= esc($rs['nama_kasir_pembuka'] ?? '-') ?></td>
                            <td>
                                <span class="badge <?= ($rs['status'] ?? '') === 'AKTIF' ? 'badge-green' : 'badge-gray' ?>">
                                    <?= esc(($rs['status'] ?? '') === 'AKTIF' ? 'Aktif' : 'Tertutup') ?>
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
</div>

<!-- Dokumen Cetak / Ekspor PDF Formal -->
<article class="print-report-sheet" aria-label="Laporan Rekapitulasi Pemasukan">
    <div class="pr-header">
        <div class="pr-brand">
            <img class="pr-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM">
            <div>
                <div class="pr-company">POJOK UKM TANJUNG GADING</div>
                <div class="pr-doc-title">Laporan Rekapitulasi Pemasukan Operasional</div>
            </div>
        </div>
        <div class="pr-meta">
            <div><span class="pr-meta-label">Periode:</span><strong><?= esc($periodeJudul) ?></strong></div>
            <div><span class="pr-meta-label">Dicetak:</span><?= esc($dicetakWaktu) ?></div>
            <div><span class="pr-meta-label">Pemilik:</span><?= esc($ownerNama) ?></div>
        </div>
    </div>
    <div class="pr-header-rule"></div>

    <!-- Bagian I: Ringkasan Keuangan -->
    <section class="pr-section">
        <h2 class="pr-section-title">I. Ringkasan Keuangan</h2>
        <div class="pr-kpi-grid">
            <div class="pr-kpi-cell">
                <div class="pr-kpi-label">Penjualan Bersih</div>
                <div class="pr-kpi-value">Rp <?= number_format((int) $summary['total_penjualan'], 0, ',', '.') ?></div>
                <div class="pr-kpi-sub"><?= (int) $summary['jumlah_transaksi'] ?> transaksi lunas</div>
            </div>
            <div class="pr-kpi-cell">
                <div class="pr-kpi-label">Rata-rata / Transaksi</div>
                <div class="pr-kpi-value">Rp <?= number_format((int) $summary['rata_rata'], 0, ',', '.') ?></div>
                <div class="pr-kpi-sub">Menu utama: <?= esc($summary['menu_terlaris_utama']) ?></div>
            </div>
            <div class="pr-kpi-cell">
                <div class="pr-kpi-label">Komposisi Pembayaran</div>
                <div class="pr-kpi-value"><?= (int) $summary['qris_persen'] ?>% / <?= (int) $summary['tunai_persen'] ?>%</div>
                <div class="pr-kpi-sub">QRIS vs Tunai</div>
            </div>
            <div class="pr-kpi-cell">
                <div class="pr-kpi-label">Pesanan Dibatalkan</div>
                <div class="pr-kpi-value"><?= $totalBatalAll ?> pesanan</div>
                <div class="pr-kpi-sub">Lunas batal: <?= (int) $summary['batal_sudah_bayar'] ?> (Rp <?= number_format((int) $summary['nominal_batal_bayar'], 0, ',', '.') ?>)</div>
            </div>
        </div>
    </section>

    <!-- Bagian II: Metode Pembayaran & Distribusi Jam -->
    <section class="pr-two-col">
        <div>
            <h2 class="pr-section-title">II. Rincian Metode Pembayaran</h2>
            <table class="pr-table">
                <thead>
                    <tr>
                        <th>Metode</th>
                        <th class="pr-num">Trx</th>
                        <th class="pr-num">Porsi</th>
                        <th class="pr-num">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>QRIS</td>
                        <td class="pr-num"><?= (int) ($summary['jumlah_transaksi_qris'] ?? 0) ?></td>
                        <td class="pr-num"><?= (int) $summary['qris_persen'] ?>%</td>
                        <td class="pr-num">Rp <?= number_format((int) $summary['total_qris'], 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Tunai</td>
                        <td class="pr-num"><?= (int) ($summary['jumlah_transaksi_tunai'] ?? 0) ?></td>
                        <td class="pr-num"><?= (int) $summary['tunai_persen'] ?>%</td>
                        <td class="pr-num">Rp <?= number_format((int) $summary['total_tunai'], 0, ',', '.') ?></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="pr-num"><?= (int) $summary['jumlah_transaksi'] ?></td>
                        <td class="pr-num"><?= (int) $summary['total_penjualan'] > 0 ? '100%' : '0%' ?></td>
                        <td class="pr-num">Rp <?= number_format((int) $summary['total_penjualan'], 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div>
            <h2 class="pr-section-title">III. Distribusi per Rentang Jam (WIB)</h2>
            <table class="pr-table">
                <thead>
                    <tr>
                        <th>Rentang Jam</th>
                        <th class="pr-num">Kontribusi</th>
                        <th class="pr-num">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hourlyBuckets as $label => $nominal): ?>
                        <?php $pct = $totalHourlyRp > 0 ? (int) round(($nominal / $totalHourlyRp) * 100) : 0; ?>
                        <tr>
                            <td><?= esc($hourlyLabelMap[$label] ?? $label) ?></td>
                            <td class="pr-num">
                                <span class="pr-bar-track"><span class="pr-bar-fill" style="width:<?= $pct ?>%;"></span></span><?= $pct ?>%
                            </td>
                            <td class="pr-num">Rp <?= number_format((int) $nominal, 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="pr-num"><?= $totalHourlyRp > 0 ? '100%' : '0%' ?></td>
                        <td class="pr-num">Rp <?= number_format((int) $totalHourlyRp, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <!-- Bagian IV: Menu Terlaris -->
    <section class="pr-section">
        <h2 class="pr-section-title">IV. Peringkat Menu Terlaris</h2>
        <table class="pr-table">
            <thead>
                <tr>
                    <th style="width:36px;" class="pr-center">No.</th>
                    <th>Nama Menu</th>
                    <th style="width:95px;">Kategori</th>
                    <th class="pr-num" style="width:95px;">Terjual</th>
                    <th class="pr-num" style="width:125px;">Total Omzet</th>
                    <th class="pr-num" style="width:85px;">Porsi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topMenus)): ?>
                    <tr>
                        <td colspan="6" class="pr-center" style="color:#666666; padding:12px;">Belum ada penjualan tercatat pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($topMenus as $i => $tm): ?>
                        <?php
                        $omzet   = (int) ($tm['total_omzet'] ?? 0);
                        $porsiPc = (int) $summary['total_penjualan'] > 0 ? round(($omzet / (int) $summary['total_penjualan']) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td class="pr-center"><?= $i + 1 ?></td>
                            <td style="font-weight:600;"><?= esc($tm['nama']) ?></td>
                            <td><?= esc($tm['kategori'] === 'NON_KOPI' ? 'Non-Kopi' : 'Kopi') ?></td>
                            <td class="pr-num"><?= (int) $tm['qty_terjual'] ?> cup</td>
                            <td class="pr-num">Rp <?= number_format($omzet, 0, ',', '.') ?></td>
                            <td class="pr-num"><?= number_format($porsiPc, 1, ',', '.') ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (! empty($topMenus)): ?>
                <tfoot>
                    <tr>
                        <td colspan="3">Subtotal 5 Menu Terlaris</td>
                        <td class="pr-num"><?= $totalTopQty ?> cup</td>
                        <td class="pr-num">Rp <?= number_format($totalTopOmzet, 0, ',', '.') ?></td>
                        <td class="pr-num">
                            <?= (int) $summary['total_penjualan'] > 0 ? number_format(($totalTopOmzet / (int) $summary['total_penjualan']) * 100, 1, ',', '.') : '0,0' ?>%
                        </td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </section>

    <!-- Bagian V: Rekapitulasi per Shift -->
    <section class="pr-section-break-ok">
        <h2 class="pr-section-title">V. Rekapitulasi per Shift</h2>
        <table class="pr-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Shift</th>
                    <th>Petugas Pembuka</th>
                    <th class="pr-center">Status</th>
                    <th class="pr-num">Trx</th>
                    <th class="pr-num">Tunai</th>
                    <th class="pr-num">QRIS</th>
                    <th class="pr-num">Total Penjualan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rekapShifts)): ?>
                    <tr>
                        <td colspan="8" class="pr-center" style="color:#666666; padding:12px;">Tidak ada data shift pada periode ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rekapShifts as $rs): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= esc(date('d M Y', strtotime((string) $rs['tanggal']))) ?></td>
                            <td><?= esc(ucfirst(strtolower((string) $rs['jenis_shift']))) ?></td>
                            <td><?= esc($rs['nama_kasir_pembuka'] ?? '-') ?></td>
                            <td class="pr-center">
                                <span class="pr-status-tag"><?= esc(($rs['status'] ?? '') === 'AKTIF' ? 'Aktif' : 'Tertutup') ?></span>
                            </td>
                            <td class="pr-num"><?= (int) ($rs['jumlah_transaksi_lunas'] ?? 0) ?></td>
                            <td class="pr-num">Rp <?= number_format((int) ($rs['total_tunai'] ?? 0), 0, ',', '.') ?></td>
                            <td class="pr-num">Rp <?= number_format((int) ($rs['total_qris'] ?? 0), 0, ',', '.') ?></td>
                            <td class="pr-num" style="font-weight:700;">Rp <?= number_format((int) ($rs['total_penjualan'] ?? 0), 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (! empty($rekapShifts)): ?>
                <tfoot>
                    <tr>
                        <td colspan="4">Total Periode (<?= count($rekapShifts) ?> Shift)</td>
                        <td class="pr-num"><?= (int) $summary['jumlah_transaksi'] ?></td>
                        <td class="pr-num">Rp <?= number_format((int) $summary['total_tunai'], 0, ',', '.') ?></td>
                        <td class="pr-num">Rp <?= number_format((int) $summary['total_qris'], 0, ',', '.') ?></td>
                        <td class="pr-num">Rp <?= number_format((int) $summary['total_penjualan'], 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </section>

    <!-- Catatan & Pengesahan -->
    <footer class="pr-footer">
        <div class="pr-footnote">
            <strong>Catatan Laporan:</strong><br>
            Seluruh angka pemasukan dihitung berdasarkan transaksi berstatus Lunas dan tidak mencakup pesanan yang dibatalkan.
            Dokumen ini dicetak langsung dari sistem operasional Pojok UKM Tanjung Gading.
        </div>
        <div class="pr-signature">
            <div>Tanjung Gading, <?= esc($dicetakTgl) ?></div>
            <div style="color:#555555;">Mengetahui, Owner</div>
            <div class="pr-signature-space"></div>
            <div class="pr-signature-line"><?= esc($ownerNama) ?></div>
        </div>
    </footer>
</article>
<?= $this->endSection() ?>
