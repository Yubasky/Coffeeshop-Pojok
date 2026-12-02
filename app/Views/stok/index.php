<?= $this->extend($isOwner ? 'layouts/owner' : 'layouts/staff') ?>

<?php if (! $isOwner): ?>
    <?php $this->setData(['staffTab' => 'stok', 'staffSubtitle' => 'Petugas Shift · Kontrol Stok Lapangan']); ?>
    <?= $this->section('topbarActions') ?>
        <span class="badge badge-green">● Shift Pagi</span>
    <?= $this->endSection() ?>
<?php endif; ?>

<?php
$mode          = $mode ?? 'darurat';
$alertList     = array_values(array_filter($bahan, static fn($b) => in_array($b['status'] ?? '', ['Kritis', 'Menipis'], true)));
$kritisCount   = count(array_filter($alertList, static fn($b) => ($b['status'] ?? '') === 'Kritis'));
$menipisCount  = count(array_filter($alertList, static fn($b) => ($b['status'] ?? '') === 'Menipis'));
?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
    <div>
        <h1 style="font-size:26px; font-weight:800; margin:0;">
            <?= $isOwner ? 'Stok bahan baku (Pantauan Owner)' : 'Kontrol Stok Lapangan (Petugas Shift)' ?>
        </h1>
        <p style="font-size:13px; color:var(--text-muted); margin:2px 0 0;">
            <?= $isOwner
                ? 'Owner input Restock (belanja bahan); Petugas Shift update saat Buka/Tutup Shift & darurat habis.'
                : 'Input stok dilakukan saat Buka/Tutup Shift agar tidak mengganggu jam ramai. Gunakan tombol darurat jika bahan habis mendadak.' ?>
        </p>
    </div>
    <?php if ($isOwner): ?>
        <button type="button" class="btn btn-accent btn-sm" onclick="document.getElementById('form-tambah-bahan').style.display='block'">+ Input Restock / Bahan Baru</button>
    <?php else: ?>
        <form action="<?= site_url('stok/opname-shift') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="tahap" value="<?= $mode === 'awal' ? 'awal' : 'tutup' ?>">
            <button type="submit" class="btn btn-primary btn-sm">
                <?= $mode === 'awal' ? 'Simpan Cek Awal Shift' : 'Simpan Opname & Tutup Shift' ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (! $isOwner): ?>
    <!-- 3 Jadwal Kontrol Stok Lapangan -->
    <div class="pill-group" style="margin-bottom:14px;">
        <a href="<?= site_url('stok?mode=awal') ?>" class="pill <?= $mode === 'awal' ? 'active' : '' ?>">1. Cek Awal Shift (08.00)</a>
        <a href="<?= site_url('stok?mode=darurat') ?>" class="pill <?= $mode === 'darurat' ? 'active' : '' ?>">2. Darurat Jam Ramai (1-Klik)</a>
        <a href="<?= site_url('stok?mode=tutup') ?>" class="pill <?= $mode === 'tutup' ? 'active' : '' ?>">3. Stock Opname Tutup Shift (15.00)</a>
    </div>
<?php endif; ?>

<!-- Form Tambah Bahan Baku (FR-16) -->
<div id="form-tambah-bahan" class="card" style="display:none; margin-bottom:16px;">
    <h3 style="margin:0 0 12px; font-size:16px; font-weight:800;">Tambah Bahan Baku Baru (STOK_AWAL)</h3>
    <form action="<?= site_url('stok/tambah') ?>" method="post" style="display:grid; grid-template-columns:2fr 1fr 1fr 1fr auto; gap:10px; align-items:end;">
        <?= csrf_field() ?>
        <div>
            <label class="form-label">Nama Bahan</label>
            <input type="text" name="nama" class="input" placeholder="Contoh: Gula Aren" required>
        </div>
        <div>
            <label class="form-label">Stok Awal</label>
            <input type="number" step="0.1" name="stok" class="input" placeholder="1000" required>
        </div>
        <div>
            <label class="form-label">Batas Minimum</label>
            <input type="number" step="0.1" name="minimum" class="input" placeholder="500" required>
        </div>
        <div>
            <label class="form-label">Satuan</label>
            <input type="text" name="satuan" class="input" placeholder="gram / ml / pcs" required>
        </div>
        <div style="display:flex; gap:6px;">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn" onclick="document.getElementById('form-tambah-bahan').style.display='none'">Batal</button>
        </div>
    </form>
</div>

<div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:14px;">
    <div class="pill-group">
        <a href="<?= site_url('stok?tab=daftar&mode=' . urlencode($mode)) ?>" class="pill <?= $tab === 'daftar' ? 'active' : '' ?>">Daftar stok</a>
        <a href="<?= site_url('stok?tab=mutasi&mode=' . urlencode($mode)) ?>" class="pill <?= $tab === 'mutasi' ? 'active' : '' ?>">Riwayat Mutasi</a>
    </div>
    <form action="<?= site_url('stok') ?>" method="get" style="flex:1; min-width:220px;">
        <input type="hidden" name="mode" value="<?= esc($mode) ?>">
        <div class="input-search-wrap">
            <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
            <input type="text" name="q" class="input" placeholder="Cari bahan baku…" value="<?= esc($search) ?>">
        </div>
    </form>
</div>

<?php if (! empty($alertList)): ?>
    <div class="alert alert-amber" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
        <span>⚠ <?= $menipisCount ?> bahan menipis · <?= $kritisCount ?> kritis di bawah batas minimum. Notifikasi otomatis terkirim ke Dashboard Owner.</span>
        <span class="badge badge-red">Pantau Owner Aktif</span>
    </div>
<?php endif; ?>

<?php if ($tab === 'daftar'): ?>
    <div class="table-wrap" style="margin-bottom:16px;">
        <table>
            <thead>
                <tr>
                    <th>Bahan baku</th>
                    <th>Stok saat ini</th>
                    <th>Batas Min.</th>
                    <th>Status</th>
                    <th>Menu Terkait</th>
                    <th><?= $isOwner ? 'Restock / Koreksi Owner' : 'Aksi Cepat (1-Klik)' ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bahan as $b): ?>
                    <?php
                    $badgeClass = $b['status'] === 'Aman' ? 'badge-green' : ($b['status'] === 'Kritis' ? 'badge-red' : 'badge-amber');
                    ?>
                    <tr>
                        <td style="font-weight:700;"><?= esc($b['nama']) ?></td>
                        <td><?= esc(number_format((float) $b['stok'], 0, ',', '.')) ?> <?= esc($b['satuan']) ?></td>
                        <td><?= esc(number_format((float) $b['minimum'], 0, ',', '.')) ?> <?= esc($b['satuan']) ?></td>
                        <td><span class="badge <?= $badgeClass ?>"><?= esc($b['status']) ?></span></td>
                        <td style="color:var(--text-muted);"><?= esc($b['menu_terkait'] ?? '-') ?></td>
                        <td>
                            <?php if ($isOwner): ?>
                                <form action="<?= site_url('stok/koreksi/' . $b['id']) ?>" method="post" style="display:flex; gap:6px; align-items:center;">
                                    <?= csrf_field() ?>
                                    <input type="number" step="1" name="delta" class="input" style="width:92px; padding:5px 8px;" value="1000">
                                    <button type="submit" class="btn btn-sm <?= $b['status'] === 'Aman' ? '' : 'btn-accent' ?>">
                                        <?= $b['status'] === 'Aman' ? 'Koreksi' : '+ Restock' ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                    <?php if ($b['status'] === 'Kritis'): ?>
                                        <form action="<?= site_url('stok/nonaktifkan-menu/' . $b['id']) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-danger-soft">Nonaktifkan Menu Terkait</button>
                                        </form>
                                    <?php elseif ($b['status'] === 'Menipis'): ?>
                                        <form action="<?= site_url('stok/lapor-menipis/' . $b['id']) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-accent">Lapor Owner Restock</button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= site_url('stok/koreksi/' . $b['id']) ?>" method="post" style="display:flex; gap:6px; align-items:center;">
                                            <?= csrf_field() ?>
                                            <input type="number" step="1" name="delta" class="input" style="width:76px; padding:4px 8px;" value="-100">
                                            <button type="submit" class="btn btn-sm">Koreksi</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
        <h3 style="font-size:15px; font-weight:800; margin:0;">Riwayat Pembaruan Stok Terbaru</h3>
        <a href="<?= site_url('stok/riwayat') ?>" style="font-size:13px; font-weight:600; color:var(--accent);">Lihat Semua Mutasi →</a>
    </div>
    <?php foreach ($mutasi as $m): ?>
        <div style="font-size:13px; color:var(--text-muted); padding:5px 0; border-bottom:1px solid var(--border);">
            <?= esc($m['waktu']) ?> / <strong style="color:var(--text);"><?= esc($m['keterangan']) ?></strong> / <?= esc($m['sumber']) ?> / <?= esc($m['pelaku']) ?>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
