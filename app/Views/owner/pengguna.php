<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
    <h1 style="font-size:26px; font-weight:800; margin:0;">Staf &amp; riwayat shift</h1>
    <?php if ($tab === 'staf'): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('form-tambah-staf').style.display='block'">+ Tambah staf</button>
    <?php endif; ?>
</div>

<?php if ($tab === 'staf'): ?>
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
                    <option value="KASIR">Kasir</option>
                    <option value="BARISTA">Barista</option>
                    <option value="OWNER">Owner</option>
                </select>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <button type="button" class="btn" onclick="document.getElementById('form-tambah-staf').style.display='none'">Batal</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="pill-group" style="margin-bottom:14px;">
    <a href="<?= site_url('owner/pengguna?tab=staf') ?>" class="pill <?= $tab === 'staf' ? 'active' : '' ?>">Data Akun Staf</a>
    <a href="<?= site_url('owner/pengguna?tab=shift') ?>" class="pill <?= $tab === 'shift' ? 'active' : '' ?>">Riwayat Shift &amp; Rekap</a>
</div>

<?php if ($tab === 'staf'): ?>
    <form action="<?= site_url('owner/pengguna') ?>" method="get" style="display:flex; gap:10px; margin-bottom:14px;">
        <input type="hidden" name="tab" value="staf">
        <div class="input-search-wrap" style="flex:1;">
            <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
            <input type="text" name="q" class="input" placeholder="Cari nama / username…" value="<?= esc($search) ?>">
        </div>
        <select name="role" class="input" style="max-width:190px;" onchange="this.form.submit()">
            <option value="Semua" <?= $role === 'Semua' ? 'selected' : '' ?>>Semua peran ▾</option>
            <option value="Kasir" <?= $role === 'Kasir' ? 'selected' : '' ?>>Kasir</option>
            <option value="Barista" <?= $role === 'Barista' ? 'selected' : '' ?>>Barista</option>
            <option value="Owner" <?= $role === 'Owner' ? 'selected' : '' ?>>Owner</option>
        </select>
    </form>

    <!-- Daftar Data Akun Staf -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama / Username</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($staff)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center; color:var(--text-muted); padding:24px;">
                            Tidak ada akun staf yang cocok dengan filter saat ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($staff as $s): ?>
                        <tr>
                            <td style="font-weight:700;"><?= esc($s['nama']) ?> / <span style="font-weight:500; color:var(--text-muted);"><?= esc($s['username']) ?></span></td>
                            <td><span class="badge badge-gray"><?= esc($s['role']) ?></span></td>
                            <td><span class="badge badge-green">Aktif</span></td>
                            <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                <button type="button" class="btn btn-sm" onclick="toggleEditStaf(<?= (int) $s['id'] ?>)">Ubah</button>
                                <form action="<?= site_url('owner/pengguna/' . $s['id'] . '/reset-password') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm">Reset Password</button>
                                </form>
                            </td>
                        </tr>
                        <tr id="edit-staf-<?= (int) $s['id'] ?>" style="display:none; background:var(--surface-subtle);">
                            <td colspan="4" style="padding:12px 16px;">
                                <form action="<?= site_url('owner/pengguna/' . $s['id'] . '/update') ?>" method="post" style="display:grid; grid-template-columns:1.5fr 1.5fr 1fr auto; gap:8px; align-items:end;">
                                    <?= csrf_field() ?>
                                    <div>
                                        <label class="form-label">Nama Lengkap</label>
                                        <input type="text" name="nama" value="<?= esc($s['nama']) ?>" class="input" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Username</label>
                                        <input type="text" name="username" value="<?= esc($s['username']) ?>" class="input" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Peran</label>
                                        <select name="role" class="input">
                                            <?php $peranUpper = strtoupper((string) ($s['peran'] ?? $s['role'])); ?>
                                            <option value="KASIR" <?= $peranUpper === 'KASIR' ? 'selected' : '' ?>>KASIR</option>
                                            <option value="BARISTA" <?= $peranUpper === 'BARISTA' ? 'selected' : '' ?>>BARISTA</option>
                                            <option value="OWNER" <?= $peranUpper === 'OWNER' ? 'selected' : '' ?>>OWNER</option>
                                        </select>
                                    </div>
                                    <div style="display:flex; gap:6px;">
                                        <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                                        <button type="button" class="btn btn-sm" onclick="toggleEditStaf(<?= (int) $s['id'] ?>)">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= view('partials/pagination', [
        'pagination' => $pagination ?? null,
        'basePath'   => 'owner/pengguna',
        'query'      => [
            'tab'  => 'staf',
            'q'    => $search,
            'role' => $role !== 'Semua' ? $role : '',
        ],
    ]) ?>

    <script>
    function toggleEditStaf(id) {
        const row = document.getElementById('edit-staf-' + id);
        if (!row) return;
        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
    </script>
<?php else: ?>
    <!-- Riwayat Shift & Rekap -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
        <h2 style="font-size:17px; font-weight:800; margin:0;">Riwayat Shift &amp; Rekap</h2>
        <span style="font-size:13px; color:var(--text-muted);">Terintegrasi antar-shift</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Petugas / Shift</th>
                    <th>Jam Tugas WIB</th>
                    <th>Status Shift</th>
                    <th>Penjualan &amp; Transaksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatShift)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; color:var(--text-muted); padding:24px;">
                            Belum ada riwayat shift yang tercatat.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatShift as $rs): ?>
                        <tr>
                            <td><?= esc($rs['tanggal']) ?></td>
                            <td style="font-weight:600;"><?= esc($rs['staf']) ?></td>
                            <td><?= esc($rs['masuk_keluar']) ?></td>
                            <td><span class="badge <?= str_contains($rs['jam_toko'], 'Aktif') ? 'badge-green' : 'badge-gray' ?>"><?= esc($rs['jam_toko']) ?></span></td>
                            <td><?= esc($rs['opname_tutup'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= view('partials/pagination', [
        'pagination' => $pagination ?? null,
        'basePath'   => 'owner/pengguna',
        'query'      => [
            'tab' => 'shift',
        ],
    ]) ?>
<?php endif; ?>
<?= $this->endSection() ?>
