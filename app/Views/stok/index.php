<?= $this->extend($isOwner ? 'layouts/owner' : 'layouts/staff') ?>

<?php if (! $isOwner): ?>
    <?php
    $userNama = session()->get('user')['nama'] ?? ($shift['kasir'] ?? 'Petugas');
    $this->setData([
        'staffTab'      => 'stok',
        'staffSubtitle' => 'Petugas Shift · ' . $userNama . ' · Kontrol Stok Lapangan',
    ]);
    ?>
    <?= $this->section('topbarActions') ?>
        <?php if (! empty($shift['aktif'])): ?>
            <span class="badge badge-green">● Shift <?= esc(ucfirst(strtolower($shift['jenis'] ?? 'Pagi'))) ?></span>
        <?php else: ?>
            <span class="badge badge-red">Shift Tutup</span>
        <?php endif; ?>
    <?= $this->endSection() ?>
<?php endif; ?>

<?php
$mode          = $mode ?? 'awal';
$totalBahan    = (int) ($totalBahan ?? count($bahan));
$alertCounts   = $alertCounts ?? [
    'total'   => count(array_filter($bahan, static fn($b) => in_array($b['status'] ?? '', ['Habis', 'Kritis', 'Menipis'], true))),
    'habis'   => count(array_filter($bahan, static fn($b) => ($b['status'] ?? '') === 'Habis')),
    'kritis'  => count(array_filter($bahan, static fn($b) => ($b['status'] ?? '') === 'Kritis')),
    'menipis' => count(array_filter($bahan, static fn($b) => ($b['status'] ?? '') === 'Menipis')),
];
$alertTotal    = (int) ($alertCounts['total'] ?? 0);
$habisCount    = (int) ($alertCounts['habis'] ?? 0);
$kritisCount   = (int) ($alertCounts['kritis'] ?? 0);
$menipisCount  = (int) ($alertCounts['menipis'] ?? 0);

$fmtAngka = static function (float $val): string {
    return rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');
};

$stokDetailPayload = [];
foreach ($bahan as $b) {
    $bid = (int) $b['id'];
    $stokDetailPayload[$bid] = [
        'id'                 => $bid,
        'nama'               => (string) $b['nama'],
        'stok'               => (float) $b['stok'],
        'stok_text'          => $fmtAngka((float) $b['stok']),
        'minimum'            => (float) ($b['minimum'] ?? 0),
        'minimum_text'       => $fmtAngka((float) ($b['minimum'] ?? 0)),
        'satuan'             => (string) $b['satuan'],
        'status'             => (string) $b['status'],
        'estimasi_porsi_min' => $b['estimasi_porsi_min'] ?? null,
        'menu_list'          => $b['menu_list'] ?? [],
        'riwayat'            => $b['riwayat_bahan'] ?? [],
        'koreksi_url'        => site_url('stok/koreksi/' . $bid),
        'hapus_url'          => site_url('stok/hapus/' . $bid),
        'default_delta'      => $isOwner ? '1000' : '100',
    ];
}
?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
    <div>
        <h1 style="font-size:26px; font-weight:800; margin:0;">
            <?= $isOwner ? 'Stok Bahan Baku (Pantauan Owner)' : 'Kontrol Stok Lapangan (Petugas Shift)' ?>
        </h1>
        <?php if (! $isOwner): ?>
            <p style="font-size:13px; color:var(--text-muted); margin:4px 0 0; max-width:740px;">
                Pemakaian bahan baku berjalan <strong>otomatis dari resep</strong> saat transaksi — petugas tidak perlu mengurangi stok manual tiap membuat kopi. Gunakan 3 menu di bawah sesuai momen operasional shift.
            </p>
        <?php endif; ?>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <?php if ($isOwner): ?>
            <button type="button" class="btn btn-accent btn-sm" onclick="document.getElementById('form-tambah-bahan').style.display='block'">+ Tambah Bahan Baru</button>
        <?php elseif ($mode === 'awal'): ?>
            <form action="<?= site_url('stok/opname-shift') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="tahap" value="awal">
                <button type="submit" class="btn btn-primary btn-sm">✓ Konfirmasi Cek Awal Shift</button>
            </form>
        <?php elseif ($mode === 'tutup'): ?>
            <form action="<?= site_url('stok/opname-shift') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="tahap" value="tutup">
                <button type="submit" class="btn btn-primary btn-sm">✓ Selesaikan Opname Tutup Shift</button>
            </form>
        <?php else: ?>
            <a href="<?= site_url('barista/antrean') ?>" class="btn btn-sm">← Kembali ke Antrean Seduh</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isOwner): ?>
    <!-- Ringkasan Mekanisme Stok Otomatis untuk Owner -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px; margin-bottom:14px;">
        <div class="card" style="padding:12px 14px; box-shadow:none;">
            <div style="font-size:12px; font-weight:800; color:var(--text);">1. Pemotongan Stok Otomatis</div>
            <div style="font-size:12px; color:var(--text-muted); margin-top:3px;">Setiap kopi yang lunas &amp; diseduh langsung memotong stok sesuai takaran di <strong>Katalog Menu &amp; Resep</strong>.</div>
        </div>
        <div class="card" style="padding:12px 14px; box-shadow:none;">
            <div style="font-size:12px; font-weight:800; color:var(--text);">2. Auto-Nonaktif Menu Habis</div>
            <div style="font-size:12px; color:var(--text-muted); margin-top:3px;">Bila bahan &lt; takaran 1 porsi, menu otomatis <strong>Nonaktif</strong> di pelanggan &amp; aktif lagi otomatis setelah di-restock.</div>
        </div>
        <div class="card" style="padding:12px 14px; box-shadow:none;">
            <div style="font-size:12px; font-weight:800; color:var(--text);">3. Arti Status Stok</div>
            <div style="font-size:12px; color:var(--text-muted); margin-top:3px;">
                <span class="badge badge-green" style="font-size:10.5px; padding:1px 6px;">Aman</span> ≥ Min ·
                <span class="badge badge-amber" style="font-size:10.5px; padding:1px 6px;">Menipis</span> &lt; Min ·
                <span class="badge badge-red" style="font-size:10.5px; padding:1px 6px;">Kritis/Habis</span> ≤ 40% Min atau 0
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- 3 Momen Kontrol Stok Lapangan (Petugas Shift Double-Job) -->
    <div class="pill-group" style="margin-bottom:10px;">
        <a href="<?= site_url('stok?mode=awal') ?>" class="pill <?= $mode === 'awal' ? 'active' : '' ?>">1. Cek Awal Shift</a>
        <a href="<?= site_url('stok?mode=darurat') ?>" class="pill <?= $mode === 'darurat' ? 'active' : '' ?>">2. Darurat Jam Ramai<?= $alertTotal > 0 ? ' (' . $alertTotal . ')' : '' ?></a>
        <a href="<?= site_url('stok?mode=tutup') ?>" class="pill <?= $mode === 'tutup' ? 'active' : '' ?>">3. Stock Opname Tutup Shift</a>
    </div>

    <div class="card" style="padding:12px 14px; margin-bottom:14px; background:var(--surface-muted); box-shadow:none; font-size:12.5px; color:var(--text);">
        <?php if ($mode === 'awal'): ?>
            <strong>Fungsi 1 · Cek Awal Shift (Sebelum Mulai Jualan):</strong> Cocokkan stok fisik di bar dengan catatan sistem sebelum membuka penjualan. Jika ada selisih, klik <strong>Sesuaikan</strong>; jika sudah cocok, klik <strong>Konfirmasi Cek Awal Shift</strong> di kanan atas agar tercatat ke laporan Owner.
        <?php elseif ($mode === 'darurat'): ?>
            <strong>Fungsi 2 · Darurat Jam Ramai (Saat Operasional):</strong> Selama jualan, stok berkurang otomatis setiap transaksi. Buka tab ini <strong>hanya jika ada bahan menipis, tumpah, atau habis mendadak</strong> untuk melapor restock ke Owner atau menonaktifkan menu terkait dalam 1 klik.
        <?php else: ?>
            <strong>Fungsi 3 · Stock Opname Tutup Shift (Akhir Shift):</strong> Sebelum tutup/ganti shift, hitung sisa bahan fisik di bar lalu masukkan ke kolom <strong>Stok Fisik Aktual</strong>. Sistem otomatis menghitung selisih (tumpah/penyusutan) dan menyimpannya ke laporan Owner.
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Form Tambah Bahan Baku (Owner) -->
<?php if ($isOwner): ?>
    <div id="form-tambah-bahan" class="card" style="display:none; margin-bottom:16px;">
        <h3 style="margin:0 0 12px; font-size:16px; font-weight:800;">Tambah Bahan Baku Baru</h3>
        <form action="<?= site_url('stok/tambah') ?>" method="post" style="display:grid; grid-template-columns:2fr 1fr 1fr auto; gap:10px; align-items:end;">
            <?= csrf_field() ?>
            <div>
                <label class="form-label">Nama Bahan</label>
                <input type="text" name="nama" class="input" placeholder="Contoh: Gula Aren Cair" required>
            </div>
            <div>
                <label class="form-label">Stok Awal (≥ 0)</label>
                <input type="number" step="0.01" min="0" name="stok" class="input" placeholder="1000" required>
            </div>
            <div>
                <label class="form-label">Satuan</label>
                <select name="satuan" class="input">
                    <option value="gram">gram</option>
                    <option value="ml">ml</option>
                    <option value="pcs">pcs</option>
                </select>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <button type="button" class="btn" onclick="document.getElementById('form-tambah-bahan').style.display='none'">Batal</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:14px;">
    <div class="pill-group">
        <a href="<?= site_url('stok?tab=daftar' . (! $isOwner ? '&mode=' . urlencode($mode) : '')) ?>" class="pill <?= $tab === 'daftar' ? 'active' : '' ?>">Daftar Stok (<?= $totalBahan ?>)</a>
        <a href="<?= site_url('stok?tab=mutasi' . (! $isOwner ? '&mode=' . urlencode($mode) : '')) ?>" class="pill <?= $tab === 'mutasi' ? 'active' : '' ?>">Riwayat Mutasi</a>
    </div>
    <form action="<?= site_url('stok') ?>" method="get" style="flex:1; min-width:220px;">
        <input type="hidden" name="tab" value="<?= esc($tab) ?>">
        <?php if (! $isOwner): ?>
            <input type="hidden" name="mode" value="<?= esc($mode) ?>">
        <?php endif; ?>
        <div class="input-search-wrap">
            <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
            <input type="text" name="q" class="input" placeholder="<?= $tab === 'mutasi' ? 'Cari riwayat mutasi bahan…' : 'Cari nama bahan baku…' ?>" value="<?= esc($search) ?>">
        </div>
    </form>
</div>

<?php if ($alertTotal > 0): ?>
    <div class="alert alert-amber" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
        <span>
            ⚠ Perhatian stok:
            <strong><?= $habisCount ?> habis</strong> ·
            <strong><?= $kritisCount ?> kritis</strong> ·
            <strong><?= $menipisCount ?> menipis</strong>
            (di bawah batas minimum stok).
        </span>
        <span class="badge badge-red">Tersinkron ke Dashboard Owner</span>
    </div>
<?php endif; ?>

<?php if ($tab === 'daftar'): ?>
    <div class="table-wrap">
        <table>
            <thead>
                <?php if (! $isOwner && $mode === 'tutup'): ?>
                    <tr>
                        <th>Bahan Baku</th>
                        <th>Stok Sistem</th>
                        <th>Status</th>
                        <th>Input Stok Fisik Aktual (Opname Tutup Shift)</th>
                    </tr>
                <?php else: ?>
                    <tr>
                        <th>Bahan Baku</th>
                        <th>Stok Terkini</th>
                        <th>Status</th>
                        <th>Digunakan di Menu (Resep)</th>
                        <th style="width:<?= $isOwner ? '220px' : '185px' ?>;">Aksi</th>
                    </tr>
                <?php endif; ?>
            </thead>
            <tbody>
                <?php if (empty($bahan)): ?>
                    <tr>
                        <td colspan="<?= (! $isOwner && $mode === 'tutup') ? 4 : 5 ?>" style="text-align:center; color:var(--text-muted); padding:26px;">
                            Tidak ada bahan baku yang cocok dengan pencarian Anda.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bahan as $b): ?>
                        <?php
                        $bid        = (int) $b['id'];
                        $badgeClass = $b['status'] === 'Aman'
                            ? 'badge-green'
                            : (in_array($b['status'], ['Kritis', 'Habis'], true) ? 'badge-red' : 'badge-amber');
                        $estPorsi   = $b['estimasi_porsi_min'] ?? null;
                        ?>
                        <?php if (! $isOwner && $mode === 'tutup'): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700;"><?= esc($b['nama']) ?></div>
                                    <div style="font-size:12px; color:var(--text-muted);">
                                        Min: <?= esc($fmtAngka((float) ($b['minimum'] ?? 0))) ?> <?= esc($b['satuan']) ?>
                                        <?= $estPorsi !== null ? ' · Est. cukup ~' . $estPorsi . ' cup' : '' ?>
                                    </div>
                                </td>
                                <td style="font-weight:700; white-space:nowrap;">
                                    <?= esc($fmtAngka((float) $b['stok'])) ?> <?= esc($b['satuan']) ?>
                                </td>
                                <td><span class="badge <?= $badgeClass ?>"><?= esc($b['status']) ?></span></td>
                                <td>
                                    <form action="<?= site_url('stok/opname-fisik/' . $bid) ?>" method="post" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                        <?= csrf_field() ?>
                                        <input type="number" step="0.01" min="0" name="stok_fisik" class="input" style="width:115px; padding:6px 8px;" value="<?= esc((string) $b['stok']) ?>" required aria-label="Stok fisik <?= esc($b['nama']) ?>">
                                        <input type="text" name="keterangan" class="input" style="width:165px; padding:6px 8px; font-size:12.5px;" placeholder="Catatan selisih (opsional)">
                                        <button type="submit" class="btn btn-sm btn-primary">Simpan Opname</button>
                                    </form>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700;"><?= esc($b['nama']) ?></div>
                                    <?php if ($estPorsi !== null): ?>
                                        <div style="font-size:12px; color:<?= $estPorsi <= 0 ? 'var(--red-text)' : 'var(--text-muted)' ?>;">
                                            <?= $estPorsi <= 0 ? 'Tidak cukup untuk 1 porsi resep' : 'Estimasi cukup ~' . $estPorsi . ' cup' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;"><?= esc($fmtAngka((float) $b['stok'])) ?> <?= esc($b['satuan']) ?></div>
                                    <div style="font-size:11.5px; color:var(--text-muted);">Batas min: <?= esc($fmtAngka((float) ($b['minimum'] ?? 0))) ?> <?= esc($b['satuan']) ?></div>
                                </td>
                                <td><span class="badge <?= $badgeClass ?>"><?= esc($b['status']) ?></span></td>
                                <td>
                                    <?php if (($b['menu_count'] ?? 0) > 0): ?>
                                        <span class="badge badge-gray" style="margin-bottom:3px;"><?= (int) $b['menu_count'] ?> menu</span>
                                        <div style="color:var(--text-muted); font-size:12px;"><?= esc($b['menu_preview']) ?></div>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted); font-size:12px;"><?= esc($b['menu_preview'] ?? '-') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                        <?php if ($isOwner): ?>
                                            <button type="button" class="btn btn-sm <?= $b['status'] === 'Aman' ? 'btn-primary' : 'btn-accent' ?>" onclick="openStokDetailModal(<?= $bid ?>, 'mutasi')">
                                                + Restock / Koreksi
                                            </button>
                                            <button type="button" class="btn-icon-danger" style="width:32px; height:32px; border-radius:var(--radius-sm);" title="Hapus Bahan Baku" aria-label="Hapus <?= esc($b['nama']) ?>" onclick="openDeleteStokModal(<?= $bid ?>)">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                    <path d="M10 11v6"/>
                                                    <path d="M14 11v6"/>
                                                    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                                </svg>
                                            </button>
                                        <?php elseif ($mode === 'awal'): ?>
                                            <button type="button" class="btn btn-sm <?= $b['status'] === 'Aman' ? '' : 'btn-accent' ?>" onclick="openStokDetailModal(<?= $bid ?>, 'mutasi')">
                                                Sesuaikan
                                            </button>
                                        <?php else: /* mode === 'darurat' */ ?>
                                            <?php if (in_array($b['status'], ['Habis', 'Kritis'], true)): ?>
                                                <form action="<?= site_url('stok/nonaktifkan-menu/' . $bid) ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-danger-soft">Nonaktifkan Menu</button>
                                                </form>
                                            <?php endif; ?>
                                            <form action="<?= site_url('stok/lapor-menipis/' . $bid) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm <?= $b['status'] === 'Aman' ? '' : 'btn-accent' ?>">Lapor Owner</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <h3 style="font-size:15px; font-weight:800; margin:0;">Riwayat Mutasi Stok (Otomatis &amp; Manual)</h3>
        </div>
        <?php if (empty($mutasi)): ?>
            <div style="font-size:13px; color:var(--text-muted); padding:10px 0;">Belum ada riwayat mutasi stok yang cocok.</div>
        <?php else: ?>
            <?php foreach ($mutasi as $m): ?>
                <div style="font-size:13px; color:var(--text-muted); padding:8px 0; border-bottom:1px solid var(--border);">
                    <?= esc($m['waktu']) ?> · <strong style="color:var(--text);"><?= esc($m['keterangan']) ?></strong> · <?= esc($m['sumber']) ?> · <?= esc($m['pelaku']) ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?= view('partials/pagination', [
    'pagination' => $pagination ?? null,
    'basePath'   => 'stok',
    'query'      => [
        'tab'  => $tab !== 'daftar' ? $tab : '',
        'mode' => (! $isOwner && $mode !== 'awal') ? $mode : '',
        'q'    => $search,
    ],
]) ?>

<!-- Modal Kelola Bahan Baku -->
<div id="stok-detail-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-stok-title" onclick="if (event.target === this) closeStokDetailModal()">
    <div class="modal-dialog" style="max-width:680px;">
        <div class="modal-header">
            <div class="modal-title-row">
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <h2 id="modal-stok-title" style="margin:0; font-size:18px; font-weight:800;">Detail Bahan Baku</h2>
                    <span id="modal-stok-badge" class="badge badge-green">Aman</span>
                </div>
                <button type="button" class="modal-close" aria-label="Tutup modal" onclick="closeStokDetailModal()">&times;</button>
            </div>
            <div class="modal-tabs" role="tablist">
                <button type="button" id="stok-tab-info" class="modal-tab active" role="tab" onclick="switchStokModalTab('info')">Detail &amp; Resep Menu</button>
                <button type="button" id="stok-tab-mutasi" class="modal-tab" role="tab" onclick="switchStokModalTab('mutasi')"><?= $isOwner ? 'Restock / Koreksi Stok' : 'Sesuaikan Stok Fisik' ?></button>
                <button type="button" id="stok-tab-riwayat" class="modal-tab" role="tab" onclick="switchStokModalTab('riwayat')">Riwayat Bahan (<span id="modal-stok-riwayat-count">0</span>)</button>
            </div>
        </div>

        <div class="modal-body">
            <!-- Tab 1: Ringkasan & Daftar Menu yang Menggunakan Bahan Ini -->
            <div id="stok-panel-info">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:14px;">
                    <div class="card" style="padding:12px; box-shadow:none; background:var(--surface-muted);">
                        <div style="font-size:11.5px; color:var(--text-muted);">Stok Saat Ini</div>
                        <div id="modal-stok-now" style="font-size:18px; font-weight:800; margin-top:2px;">-</div>
                    </div>
                    <div class="card" style="padding:12px; box-shadow:none; background:var(--surface-muted);">
                        <div style="font-size:11.5px; color:var(--text-muted);">Batas Minimum</div>
                        <div id="modal-stok-min" style="font-size:18px; font-weight:800; margin-top:2px;">-</div>
                    </div>
                    <div class="card" style="padding:12px; box-shadow:none; background:var(--surface-muted);">
                        <div style="font-size:11.5px; color:var(--text-muted);">Estimasi Sisa Porsi</div>
                        <div id="modal-stok-porsi" style="font-size:18px; font-weight:800; margin-top:2px;">-</div>
                    </div>
                </div>

                <div style="font-weight:800; font-size:14px; margin-bottom:8px;">Daftar Menu yang Menggunakan Bahan Ini</div>
                <div id="modal-stok-resep-list"></div>
            </div>

            <!-- Tab 2: Form Restock / Koreksi -->
            <div id="stok-panel-mutasi" style="display:none;">
                <form id="modal-stok-mutasi-form" method="post" style="display:grid; gap:12px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="redirect_mode" value="<?= esc($isOwner ? '' : $mode) ?>">
                    <div>
                        <label class="form-label" for="modal-jenis-perubahan">Jenis Pembaruan Stok</label>
                        <select id="modal-jenis-perubahan" name="jenis_perubahan" class="input" onchange="updateMutasiHint()">
                            <option value="MASUK">MASUK (+) — Restock / Pembelian Bahan Baru</option>
                            <option value="PENYESUAIAN">PENYESUAIAN (+/-) — Koreksi Selisih Fisik / Bahan Tumpah</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="modal-delta">Jumlah Perubahan (<span id="modal-satuan-label">unit</span>)</label>
                        <input type="number" step="0.01" id="modal-delta" name="delta" class="input" required>
                        <div id="modal-mutasi-hint" style="font-size:12px; color:var(--text-muted); margin-top:4px;">
                            Masukkan angka positif (contoh: 1000) untuk menambah stok masuk.
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="modal-keterangan">Keterangan</label>
                        <input type="text" id="modal-keterangan" name="keterangan" class="input" placeholder="Contoh: Restock supplier pagi / Susu tumpah saat shift">
                    </div>
                    <div class="alert alert-success" style="margin:0; font-size:12.5px;">
                        Menu yang sebelumnya otomatis nonaktif karena kehabisan bahan ini akan <strong>otomatis aktif kembali</strong> jika stok setelah restock sudah mencukupi resep.
                    </div>
                </form>
            </div>

            <!-- Tab 3: Riwayat Khusus Bahan Ini -->
            <div id="stok-panel-riwayat" style="display:none;">
                <div id="modal-stok-riwayat-list"></div>
            </div>
        </div>

        <div class="modal-footer">
            <?php if ($isOwner): ?>
                <button type="button" class="btn btn-sm btn-danger-soft" onclick="openDeleteStokModal(activeStokModalId)">Hapus Bahan</button>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <div style="display:flex; gap:8px; align-items:center;">
                <button type="button" class="btn" onclick="closeStokDetailModal()">Tutup</button>
                <button type="submit" form="modal-stok-mutasi-form" id="modal-stok-submit-btn" class="btn btn-primary" style="display:none;">Simpan Perubahan Stok</button>
            </div>
        </div>
    </div>
</div>

<?php if ($isOwner): ?>
<!-- Modal Peringatan Konfirmasi Hapus Bahan Baku (Khusus Owner) -->
<div id="stok-delete-modal" class="modal-backdrop" role="alertdialog" aria-modal="true" aria-labelledby="modal-delete-stok-title" onclick="if (event.target === this) closeDeleteStokModal()">
    <div class="modal-dialog modal-dialog-minimal">
        <div class="modal-header" style="padding-bottom:12px;">
            <div class="modal-title-row" style="margin-bottom:0;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="width:36px; height:36px; border-radius:10px; background:var(--red-bg); color:var(--red-text); display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="modal-delete-stok-title" style="margin:0; font-size:17px; font-weight:800;">Peringatan Hapus Bahan Baku</h2>
                        <div style="font-size:12.5px; color:var(--text-muted); margin-top:2px;">Tindakan ini bersifat permanen dan tidak dapat dibatalkan.</div>
                    </div>
                </div>
                <button type="button" class="modal-close" aria-label="Tutup peringatan" onclick="closeDeleteStokModal()">&times;</button>
            </div>
        </div>

        <div class="modal-body" style="display:grid; gap:12px;">
            <div style="font-size:13.5px; color:var(--text);">
                Apakah Anda yakin ingin menghapus bahan baku <strong id="delete-stok-nama">-</strong>
                (<span id="delete-stok-qty" style="color:var(--text-muted);">-</span>)?
            </div>

            <div id="delete-stok-warning-box" class="alert alert-error" style="margin:0; font-size:12.5px; line-height:1.55;">
                Menghapus bahan baku ini akan menghilangkan datanya secara permanen dari daftar stok.
            </div>
        </div>

        <div class="modal-footer" style="justify-content:flex-end;">
            <button type="button" class="btn" onclick="closeDeleteStokModal()">Batal</button>
            <form id="delete-stok-form" method="post" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger">Ya, Hapus Permanen</button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const STOK_DETAIL_DATA = <?= json_encode($stokDetailPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
let activeStokModalId = null;

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function fmtNumId(val) {
    const num = Number(val || 0);
    return num.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

function openStokDetailModal(bahanId, initialTab) {
    const item = STOK_DETAIL_DATA[bahanId];
    if (!item) return;

    activeStokModalId = bahanId;

    document.getElementById('modal-stok-title').textContent = item.nama;
    const badge = document.getElementById('modal-stok-badge');
    badge.textContent = item.status;
    badge.className = 'badge ' + (item.status === 'Aman' ? 'badge-green' : ((item.status === 'Kritis' || item.status === 'Habis') ? 'badge-red' : 'badge-amber'));

    document.getElementById('modal-stok-now').textContent = item.stok_text + ' ' + item.satuan;
    document.getElementById('modal-stok-min').textContent = item.minimum_text + ' ' + item.satuan;
    document.getElementById('modal-stok-porsi').textContent = item.estimasi_porsi_min === null
        ? 'Belum ada resep'
        : (item.estimasi_porsi_min <= 0 ? '0 cup (Habis)' : '~' + item.estimasi_porsi_min + ' cup');

    // Render daftar resep menu
    const resepEl = document.getElementById('modal-stok-resep-list');
    if (!item.menu_list || item.menu_list.length === 0) {
        resepEl.innerHTML = '<div style="font-size:13px; color:var(--text-muted); padding:12px; background:var(--surface-muted); border-radius:10px;">Bahan ini belum dihubungkan ke resep menu mana pun. Atur komposisi resep pada halaman <strong>Katalog Menu &amp; Bahan</strong>.</div>';
    } else {
        let rowsHtml = '';
        item.menu_list.forEach(m => {
            const statusHtml = !m.stok_cukup
                ? '<span class="badge badge-red">Stok Kurang (Nonaktif)</span>'
                : (m.aktif ? '<span class="badge badge-green">Tersedia</span>' : '<span class="badge badge-gray">Nonaktif Manual</span>');
            rowsHtml += '<tr>'
                + '<td style="font-weight:700;">' + escHtml(m.nama) + '</td>'
                + '<td>' + escHtml(fmtNumId(m.takaran)) + ' ' + escHtml(item.satuan) + ' / cup</td>'
                + '<td>' + (m.estimasi_porsi === null ? '-' : (m.estimasi_porsi + ' cup')) + '</td>'
                + '<td>' + statusHtml + '</td>'
                + '</tr>';
        });
        resepEl.innerHTML = '<div class="table-wrap"><table>'
            + '<thead><tr><th>Nama Menu</th><th>Takaran Resep</th><th>Cukup Untuk</th><th>Status Menu</th></tr></thead>'
            + '<tbody>' + rowsHtml + '</tbody></table></div>';
    }

    // Set form mutasi
    const form = document.getElementById('modal-stok-mutasi-form');
    form.action = item.koreksi_url;
    document.getElementById('modal-satuan-label').textContent = item.satuan;
    document.getElementById('modal-delta').value = item.default_delta;
    document.getElementById('modal-keterangan').value = '';
    document.getElementById('modal-jenis-perubahan').value = 'MASUK';
    updateMutasiHint();

    // Render riwayat bahan
    const riwayatList = item.riwayat || [];
    document.getElementById('modal-stok-riwayat-count').textContent = String(riwayatList.length);
    const riwayatEl = document.getElementById('modal-stok-riwayat-list');
    if (riwayatList.length === 0) {
        riwayatEl.innerHTML = '<div style="font-size:13px; color:var(--text-muted); padding:12px; background:var(--surface-muted); border-radius:10px;">Belum ada riwayat mutasi tercatat untuk bahan ini.</div>';
    } else {
        let html = '';
        riwayatList.forEach(r => {
            const isNeg = Number(r.delta || 0) < 0;
            const deltaText = r.delta_text || r.keterangan || '';
            const jenis = r.jenis || r.sumber || 'MUTASI';
            html += '<div style="padding:8px 0; border-bottom:1px solid var(--border); font-size:13px;">'
                + '<div style="display:flex; justify-content:space-between; gap:8px; align-items:center;">'
                + '<strong style="color:' + (isNeg ? 'var(--red-text)' : 'var(--green-text)') + ';">' + escHtml(deltaText) + '</strong>'
                + '<span class="badge badge-gray" style="font-size:11px;">' + escHtml(jenis) + '</span>'
                + '</div>'
                + '<div style="font-size:12px; color:var(--text-muted); margin-top:2px;">'
                + escHtml(r.waktu || '') + ' · ' + escHtml(r.keterangan || '') + ' · ' + escHtml(r.pelaku || 'Sistem')
                + '</div></div>';
        });
        riwayatEl.innerHTML = html;
    }

    switchStokModalTab(initialTab || 'info');
    document.getElementById('stok-detail-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeStokDetailModal() {
    document.getElementById('stok-detail-modal').classList.remove('open');
    document.body.style.overflow = '';
}

function switchStokModalTab(tabName) {
    ['info', 'mutasi', 'riwayat'].forEach(t => {
        document.getElementById('stok-tab-' + t)?.classList.toggle('active', t === tabName);
        const panel = document.getElementById('stok-panel-' + t);
        if (panel) panel.style.display = t === tabName ? 'block' : 'none';
    });
    const submitBtn = document.getElementById('modal-stok-submit-btn');
    if (submitBtn) submitBtn.style.display = tabName === 'mutasi' ? 'inline-flex' : 'none';
}

function updateMutasiHint() {
    const jenis = document.getElementById('modal-jenis-perubahan').value;
    const hint = document.getElementById('modal-mutasi-hint');
    if (jenis === 'MASUK') {
        hint.textContent = 'Masukkan angka positif (contoh: 1000) untuk menambah stok hasil belanja / restock.';
    } else {
        hint.textContent = 'Gunakan angka negatif (contoh: -50) jika stok berkurang karena tumpah/rusak, atau positif (contoh: +50) jika stok fisik lebih banyak.';
    }
}

function openDeleteStokModal(bahanId) {
    const item = STOK_DETAIL_DATA[bahanId];
    const modal = document.getElementById('stok-delete-modal');
    if (!item || !modal) return;

    closeStokDetailModal();

    document.getElementById('delete-stok-nama').textContent = item.nama;
    document.getElementById('delete-stok-qty').textContent = 'stok saat ini: ' + item.stok_text + ' ' + item.satuan;
    document.getElementById('delete-stok-form').action = item.hapus_url;

    const warnItems = [];
    if (item.menu_list && item.menu_list.length > 0) {
        const menuNames = item.menu_list.map(m => m.nama).join(', ');
        warnItems.push('Bahan ini sedang digunakan di <strong>' + item.menu_list.length + ' resep menu</strong> (' + escHtml(menuNames) + '). Menghapus bahan ini akan melepasnya dari komposisi resep menu tersebut.');
    }
    if (item.riwayat && item.riwayat.length > 0) {
        warnItems.push('Riwayat mutasi stok bahan ini (<strong>' + item.riwayat.length + ' catatan</strong>) juga akan ikut terhapus, namun jejak penghapusan tetap tercatat di Audit Log.');
    }
    if (warnItems.length === 0) {
        warnItems.push('Data bahan baku ini akan dihapus secara permanen dari daftar stok dan tidak dapat dikembalikan.');
    }

    const warnBox = document.getElementById('delete-stok-warning-box');
    warnBox.innerHTML = '<strong>Perhatian sebelum menghapus:</strong><ul style="margin:6px 0 0; padding-left:18px;">'
        + warnItems.map(w => '<li>' + w + '</li>').join('')
        + '</ul>';

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeDeleteStokModal() {
    const modal = document.getElementById('stok-delete-modal');
    if (!modal) return;
    modal.classList.remove('open');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeDeleteStokModal();
        closeStokDetailModal();
    }
});
</script>
<?= $this->endSection() ?>
