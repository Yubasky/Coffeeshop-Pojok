<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
    <h1 style="font-size:26px; font-weight:800; margin:0;">Staf &amp; riwayat shift</h1>
    <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('form-tambah-staf').style.display='block'">+ Tambah staf</button>
</div>

<!-- Form Tambah Staf -->
<div id="form-tambah-staf" class="card" style="display:none; margin-bottom:16px;">
    <h3 style="margin:0 0 12px; font-size:16px; font-weight:800;">Tambah Akun Staf Baru</h3>
    <form action="<?= site_url('owner/pengguna/tambah') ?>" method="post" style="display:grid; grid-template-columns:1.5fr 1.5fr 1fr auto; gap:10px; align-items:end;">
        <?= csrf_field() ?>
        <div>
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama" class="input" placeholder="Nama staf" required>
        </div>
        <div>
            <label class="form-label">Username</label>
            <input type="text" name="username" class="input" placeholder="contoh: siti.staf" required>
        </div>
        <div>
            <label class="form-label">Peran Operasional</label>
            <select name="role" class="input">
                <option value="KASIR">Staf Shift (Kasir + Barista)</option>
                <option value="BARISTA">Barista</option>
            </select>
        </div>
        <div style="display:flex; gap:6px;">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn" onclick="document.getElementById('form-tambah-staf').style.display='none'">Batal</button>
        </div>
    </form>
</div>

<div class="pill-group" style="margin-bottom:14px;">
    <a href="<?= site_url('owner/pengguna?tab=staf') ?>" class="pill <?= $tab === 'staf' ? 'active' : '' ?>">Data Akun Staf</a>
    <a href="<?= site_url('owner/pengguna?tab=shift') ?>" class="pill <?= $tab === 'shift' ? 'active' : '' ?>">Riwayat Shift &amp; Opname</a>
    <a href="<?= site_url('owner/audit') ?>" class="pill">Audit Log</a>
</div>

<form action="<?= site_url('owner/pengguna') ?>" method="get" style="display:flex; gap:10px; margin-bottom:14px;">
    <input type="hidden" name="tab" value="<?= esc($tab) ?>">
    <div class="input-search-wrap" style="flex:1;">
        <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
        <input type="text" name="q" class="input" placeholder="Cari nama / username…" value="<?= esc($search) ?>">
    </div>
    <select name="role" class="input" style="max-width:190px;" onchange="this.form.submit()">
        <option value="Semua" <?= $role === 'Semua' ? 'selected' : '' ?>>Semua peran ▾</option>
        <option value="Kasir" <?= $role === 'Kasir' ? 'selected' : '' ?>>Kasir / Staf Shift</option>
        <option value="Barista" <?= $role === 'Barista' ? 'selected' : '' ?>>Barista</option>
    </select>
</form>

<!-- Tabel Data Akun Staf -->
<div class="table-wrap" style="margin-bottom:20px;">
    <table>
        <thead>
            <tr>
                <th>Nama / Username</th>
                <th>Peran Operasional</th>
                <th>Status &amp; Penugasan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($staff as $s): ?>
                <tr>
                    <td style="font-weight:700;"><?= esc($s['nama']) ?> / <span style="font-weight:500; color:var(--text-muted);"><?= esc($s['username']) ?></span></td>
                    <td><?= esc($s['role']) ?></td>
                    <td>
                        <span class="badge <?= $s['aktif'] ? 'badge-green' : 'badge-red' ?>">
                            <?= $s['aktif'] ? 'Aktif · ' . esc($s['shift']) : 'Nonaktif' ?>
                        </span>
                    </td>
                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                        <form action="<?= site_url('owner/pengguna/' . $s['id'] . '/reset-password') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm">Reset Password</button>
                        </form>
                        <form action="<?= site_url('owner/pengguna/' . $s['id'] . '/toggle') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm"><?= $s['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Riwayat Shift & Kontrol Stok Lapangan -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
    <h2 style="font-size:17px; font-weight:800; margin:0;">Riwayat Shift &amp; Kontrol Stok Lapangan</h2>
    <span style="font-size:13px; color:var(--text-muted);">Terintegrasi antar-shift</span>
</div>
<div class="table-wrap" style="margin-bottom:20px;">
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Petugas / Shift</th>
                <th>Jam Tugas WIB</th>
                <th>Cek Stok Awal</th>
                <th>Opname Tutup</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($riwayatShift as $rs): ?>
                <tr>
                    <td><?= esc($rs['tanggal']) ?></td>
                    <td style="font-weight:600;"><?= esc($rs['staf']) ?></td>
                    <td><?= esc($rs['masuk_keluar']) ?></td>
                    <td><span class="badge badge-green"><?= esc($rs['jam_toko']) ?></span></td>
                    <td><?= esc($rs['opname_tutup'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Pratinjau Audit Log -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
    <h2 style="font-size:17px; font-weight:800; margin:0;">Riwayat Akun / Audit Log Terbaru</h2>
    <a href="<?= site_url('owner/audit') ?>" style="font-size:13px; font-weight:600; color:var(--accent);">Lihat Audit Lengkap →</a>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Waktu WIB</th>
                <th>Pelaku</th>
                <th>Aktivitas</th>
                <th>Objek</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($audit as $a): ?>
                <tr>
                    <td><?= esc($a['waktu']) ?></td>
                    <td><?= esc($a['pelaku']) ?></td>
                    <td><span class="badge badge-gray"><?= esc($a['aktivitas']) ?></span></td>
                    <td><?= esc($a['objek']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
