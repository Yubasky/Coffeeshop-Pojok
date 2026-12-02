<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
    <div>
        <h1 style="font-size:26px; font-weight:800; margin:0;">Audit Log &amp; Riwayat Sistem</h1>
        <p style="font-size:13px; color:var(--text-muted); margin:2px 0 0;">
            Penelusuran lengkap <code>log_aktivitas</code>, <code>riwayat_pesanan</code>, dan <code>riwayat_stok</code> (FR-22).
        </p>
    </div>
    <span class="badge <?= ! empty($usingDb) ? 'badge-green' : 'badge-amber' ?>">
        ● <?= ! empty($usingDb) ? 'PostgreSQL Aktif' : 'Mode Mock Session' ?>
    </span>
</div>

<?php $tab = $tab ?? 'aktivitas'; ?>
<div class="pill-group" style="margin-bottom:12px;">
    <a href="<?= site_url('owner/audit?tab=aktivitas') ?>" class="pill <?= $tab === 'aktivitas' ? 'active' : '' ?>">Log Aktivitas</a>
    <a href="<?= site_url('owner/audit?tab=pesanan') ?>" class="pill <?= $tab === 'pesanan' ? 'active' : '' ?>">Riwayat Pesanan</a>
    <a href="<?= site_url('owner/audit?tab=stok') ?>" class="pill <?= $tab === 'stok' ? 'active' : '' ?>">Riwayat Stok</a>
</div>

<?php if ($tab === 'aktivitas'): ?>
    <div class="pill-group" style="margin-bottom:16px;">
        <a href="<?= site_url('owner/audit?tab=aktivitas&aksi=SEMUA') ?>" class="pill <?= ($jenisAksi ?? 'SEMUA') === 'SEMUA' ? 'active' : '' ?>">Semua</a>
        <a href="<?= site_url('owner/audit?tab=aktivitas&aksi=AKSES_DITOLAK') ?>" class="pill <?= ($jenisAksi ?? '') === 'AKSES_DITOLAK' ? 'active' : '' ?>">Akses Ditolak (403)</a>
        <a href="<?= site_url('owner/audit?tab=aktivitas&aksi=KONFIRMASI_PEMBAYARAN') ?>" class="pill <?= ($jenisAksi ?? '') === 'KONFIRMASI_PEMBAYARAN' ? 'active' : '' ?>">Pembayaran</a>
        <a href="<?= site_url('owner/audit?tab=aktivitas&aksi=UBAH_HARGA_MENU') ?>" class="pill <?= ($jenisAksi ?? '') === 'UBAH_HARGA_MENU' ? 'active' : '' ?>">Ubah Harga Menu</a>
        <a href="<?= site_url('owner/audit?tab=aktivitas&aksi=LOGIN_BERHASIL') ?>" class="pill <?= ($jenisAksi ?? '') === 'LOGIN_BERHASIL' ? 'active' : '' ?>">Login</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu WIB</th>
                    <th>Pelaku</th>
                    <th>Jenis Aksi</th>
                    <th>Entitas</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; color:var(--text-muted); padding:24px;">
                            Belum ada catatan log aktivitas.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $aksiStr  = strtoupper((string) ($log['jenis_aksi'] ?? ''));
                        $aksiTone = str_contains($aksiStr, 'DITOLAK') || str_contains($aksiStr, 'KRITIS') || str_contains($aksiStr, 'BATAL')
                            ? 'badge-red'
                            : (str_contains($aksiStr, 'BAYAR') || str_contains($aksiStr, 'SELESAI') ? 'badge-green'
                            : (str_contains($aksiStr, 'STOK') || str_contains($aksiStr, 'RESEP') ? 'badge-amber' : 'badge-gray'));
                        ?>
                        <tr>
                            <td><?= esc($log['waktu']) ?></td>
                            <td style="font-weight:600;"><?= esc($log['pelaku']) ?></td>
                            <td><span class="badge <?= $aksiTone ?>"><?= esc($log['jenis_aksi']) ?></span></td>
                            <td><?= esc($log['entitas']) ?></td>
                            <td><?= esc($log['keterangan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($tab === 'pesanan'): ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu WIB</th>
                    <th>Nomor Pesanan</th>
                    <th>Transisi Status</th>
                    <th>Pelaku</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatPesanan)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center; color:var(--text-muted); padding:24px;">
                            Belum ada catatan riwayat pesanan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatPesanan as $rp): ?>
                        <tr>
                            <td><?= esc($rp['waktu']) ?></td>
                            <td style="font-weight:700;"><?= esc($rp['nomor_pesanan']) ?></td>
                            <td>
                                <span class="badge badge-gray"><?= esc($rp['status_lama']) ?></span>
                                →
                                <span class="badge <?= $rp['status_baru'] === 'DIBATALKAN' ? 'badge-red' : ($rp['status_baru'] === 'SELESAI' ? 'badge-green' : 'badge-amber') ?>">
                                    <?= esc($rp['status_baru']) ?>
                                </span>
                            </td>
                            <td><?= esc($rp['pelaku']) ?></td>
                            <td><?= esc($rp['catatan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu WIB</th>
                    <th>Bahan Baku</th>
                    <th>Jenis</th>
                    <th>Perubahan</th>
                    <th>Pelaku</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatStok)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:var(--text-muted); padding:24px;">
                            Belum ada catatan mutasi stok.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatStok as $rs): ?>
                        <tr>
                            <td><?= esc($rs['waktu']) ?></td>
                            <td style="font-weight:700;"><?= esc($rs['bahan']) ?></td>
                            <td><span class="badge badge-gray"><?= esc($rs['jenis']) ?></span></td>
                            <td style="font-weight:700;"><?= esc($rs['perubahan']) ?></td>
                            <td><?= esc($rs['pelaku']) ?></td>
                            <td><?= esc($rs['keterangan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
