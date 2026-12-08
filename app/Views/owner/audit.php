<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<?php
$tab       = $tab ?? 'aktivitas';
$jenisAksi = $jenisAksi ?? 'SEMUA';
$dari      = $dari ?? '';
$sampai    = $sampai ?? '';

$buildAuditUrl = static function (array $overrides = []) use ($tab, $jenisAksi, $dari, $sampai): string {
    $params = array_merge([
        'tab'    => $tab,
        'aksi'   => $jenisAksi,
        'dari'   => $dari,
        'sampai' => $sampai,
    ], $overrides);

    $query = [];
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        if ($k === 'aksi' && ($params['tab'] !== 'aktivitas' || $v === 'SEMUA')) {
            continue;
        }
        $query[$k] = $v;
    }

    return site_url('owner/audit') . (! empty($query) ? '?' . http_build_query($query) : '');
};

$hariIni   = date('Y-m-d');
$tujuhHari = date('Y-m-d', strtotime('-6 days'));
$tigaPuluh = date('Y-m-d', strtotime('-29 days'));
$hasDate   = ($dari !== '' || $sampai !== '');
$rowCount  = (int) ($pagination['total'] ?? ($tab === 'pesanan' ? count($riwayatPesanan) : ($tab === 'stok' ? count($riwayatStok) : count($logs))));
?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
    <div>
        <h1 style="font-size:26px; font-weight:800; margin:0;">Audit Log &amp; Riwayat Sistem</h1>
        <p style="font-size:13px; color:var(--text-muted); margin:2px 0 0;">
            Penelusuran lengkap aktivitas sistem, riwayat pesanan, dan mutasi stok berdasarkan rentang tanggal.
        </p>
    </div>
</div>

<div class="pill-group" style="margin-bottom:12px;">
    <a href="<?= esc($buildAuditUrl(['tab' => 'aktivitas'])) ?>" class="pill <?= $tab === 'aktivitas' ? 'active' : '' ?>">Log Aktivitas</a>
    <a href="<?= esc($buildAuditUrl(['tab' => 'pesanan'])) ?>" class="pill <?= $tab === 'pesanan' ? 'active' : '' ?>">Riwayat Pesanan</a>
    <a href="<?= esc($buildAuditUrl(['tab' => 'stok'])) ?>" class="pill <?= $tab === 'stok' ? 'active' : '' ?>">Riwayat Stok</a>
</div>

<!-- Filter Rentang Tanggal Audit -->
<div class="card" style="padding:14px 16px; margin-bottom:14px; box-shadow:none;">
    <form action="<?= site_url('owner/audit') ?>" method="get" style="display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
        <input type="hidden" name="tab" value="<?= esc($tab) ?>">
        <?php if ($tab === 'aktivitas' && $jenisAksi !== 'SEMUA'): ?>
            <input type="hidden" name="aksi" value="<?= esc($jenisAksi) ?>">
        <?php endif; ?>

        <div style="min-width:165px;">
            <label class="form-label" for="audit-dari">Dari Tanggal</label>
            <input type="date" id="audit-dari" name="dari" class="input" value="<?= esc($dari) ?>" max="<?= esc($hariIni) ?>" style="padding:7px 10px;">
        </div>

        <div style="min-width:165px;">
            <label class="form-label" for="audit-sampai">Sampai Tanggal</label>
            <input type="date" id="audit-sampai" name="sampai" class="input" value="<?= esc($sampai) ?>" max="<?= esc($hariIni) ?>" style="padding:7px 10px;">
        </div>

        <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
            <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
            <a href="<?= esc($buildAuditUrl(['dari' => $hariIni, 'sampai' => $hariIni])) ?>" class="btn btn-sm <?= ($dari === $hariIni && $sampai === $hariIni) ? 'btn-accent' : '' ?>">Hari Ini</a>
            <a href="<?= esc($buildAuditUrl(['dari' => $tujuhHari, 'sampai' => $hariIni])) ?>" class="btn btn-sm <?= ($dari === $tujuhHari && $sampai === $hariIni) ? 'btn-accent' : '' ?>">7 Hari</a>
            <a href="<?= esc($buildAuditUrl(['dari' => $tigaPuluh, 'sampai' => $hariIni])) ?>" class="btn btn-sm <?= ($dari === $tigaPuluh && $sampai === $hariIni) ? 'btn-accent' : '' ?>">30 Hari</a>
            <?php if ($hasDate): ?>
                <a href="<?= esc($buildAuditUrl(['dari' => '', 'sampai' => ''])) ?>" class="btn btn-sm btn-danger-soft">Reset Tanggal</a>
            <?php endif; ?>
        </div>
    </form>

    <div style="font-size:12px; color:var(--text-muted); margin-top:8px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
        <span>
            <?php if ($hasDate): ?>
                Menampilkan rekam jejak
                <strong><?= $dari !== '' ? esc(date('d M Y', strtotime($dari))) : 'Awal' ?></strong>
                s/d
                <strong><?= $sampai !== '' ? esc(date('d M Y', strtotime($sampai))) : 'Sekarang' ?></strong>
            <?php else: ?>
                Menampilkan rekam jejak terbaru dari semua tanggal.
            <?php endif; ?>
        </span>
        <span><strong><?= $rowCount ?></strong> data ditemukan</span>
    </div>
</div>

<?php if ($tab === 'aktivitas'): ?>
    <div class="pill-group" style="margin-bottom:16px;">
        <a href="<?= esc($buildAuditUrl(['aksi' => 'SEMUA'])) ?>" class="pill <?= $jenisAksi === 'SEMUA' ? 'active' : '' ?>">Semua</a>
        <a href="<?= esc($buildAuditUrl(['aksi' => 'AKSES_DITOLAK'])) ?>" class="pill <?= $jenisAksi === 'AKSES_DITOLAK' ? 'active' : '' ?>">Akses Ditolak (403)</a>
        <a href="<?= esc($buildAuditUrl(['aksi' => 'KONFIRMASI_PEMBAYARAN'])) ?>" class="pill <?= $jenisAksi === 'KONFIRMASI_PEMBAYARAN' ? 'active' : '' ?>">Pembayaran</a>
        <a href="<?= esc($buildAuditUrl(['aksi' => 'UBAH_HARGA_MENU'])) ?>" class="pill <?= $jenisAksi === 'UBAH_HARGA_MENU' ? 'active' : '' ?>">Ubah Harga Menu</a>
        <a href="<?= esc($buildAuditUrl(['aksi' => 'LOGIN_BERHASIL'])) ?>" class="pill <?= $jenisAksi === 'LOGIN_BERHASIL' ? 'active' : '' ?>">Login</a>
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
                            Tidak ada catatan log aktivitas pada rentang tanggal yang dipilih.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $aksiStr  = strtoupper((string) ($log['jenis_aksi'] ?? ''));
                        $aksiTone = str_contains($aksiStr, 'DITOLAK') || str_contains($aksiStr, 'KRITIS') || str_contains($aksiStr, 'BATAL') || str_contains($aksiStr, 'KEDALUWARSA')
                            ? 'badge-red'
                            : (str_contains($aksiStr, 'BAYAR') || str_contains($aksiStr, 'SELESAI') ? 'badge-green'
                            : (str_contains($aksiStr, 'STOK') || str_contains($aksiStr, 'RESEP') ? 'badge-amber' : 'badge-gray'));
                        ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= esc($log['waktu']) ?></td>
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
                            Tidak ada catatan riwayat pesanan pada rentang tanggal yang dipilih.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatPesanan as $rp): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= esc($rp['waktu']) ?></td>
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
                            Tidak ada catatan mutasi stok pada rentang tanggal yang dipilih.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatStok as $rs): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= esc($rs['waktu']) ?></td>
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

<?= view('partials/pagination', [
    'pagination' => $pagination ?? null,
    'basePath'   => 'owner/audit',
    'query'      => [
        'tab'    => $tab,
        'aksi'   => ($tab === 'aktivitas' && $jenisAksi !== 'SEMUA') ? $jenisAksi : '',
        'dari'   => $dari,
        'sampai' => $sampai,
    ],
]) ?>
<?= $this->endSection() ?>
