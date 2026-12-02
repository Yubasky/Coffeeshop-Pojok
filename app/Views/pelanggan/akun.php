<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<h1 style="font-size:24px; font-weight:800; margin:0 0 14px;">Akun pelanggan</h1>

<?php
$nama     = (string) ($user['nama'] ?? 'Pelanggan');
$parts    = preg_split('/\s+/', trim($nama));
$initials = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? '', 0, 1));
?>

<div class="card" style="display:flex; align-items:center; gap:14px; margin-bottom:14px;">
    <div style="width:48px; height:48px; border-radius:999px; background:var(--accent-soft); color:var(--accent-text); display:flex; align-items:center; justify-content:center; font-weight:800; font-size:16px; flex-shrink:0;">
        <?= esc($initials) ?>
    </div>
    <div>
        <div style="font-weight:800; font-size:16px;"><?= esc($nama) ?></div>
        <div style="font-size:12.5px; color:var(--text-muted);">@<?= esc($user['username'] ?? 'pelanggan') ?> · Pelanggan</div>
    </div>
</div>

<div class="card" style="margin-bottom:14px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
        <span style="font-weight:800; font-size:15px;">Pesanan terbaru</span>
        <a href="<?= site_url('pelanggan/status') ?>" style="font-size:13px; font-weight:700; color:var(--accent);">Lihat semua →</a>
    </div>
    <?php if (empty($orders)): ?>
        <div style="font-size:13px; color:var(--text-muted);">Belum ada riwayat pesanan.</div>
    <?php else: ?>
        <?php foreach ($orders as $o): ?>
            <?php $meta = \App\Services\UiHelper::orderStatusMeta($o); ?>
            <a href="<?= site_url('pelanggan/status/' . $o['kode']) ?>" style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 0; border-bottom:1px solid var(--border);">
                <div style="min-width:0;">
                    <div style="font-weight:700; font-size:13.5px;"><?= esc($o['kode']) ?></div>
                    <div style="font-size:12px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        <?= esc(\App\Services\UiHelper::orderItemsSummary($o['items'] ?? [], 2)) ?>
                    </div>
                    <div style="font-size:12px; color:var(--text-muted);">
                        <?= esc($o['waktu']) ?> · Rp <?= number_format($o['total'], 0, ',', '.') ?>
                    </div>
                </div>
                <span class="badge <?= esc($meta['badgeClass']) ?>"><?= esc($meta['label']) ?></span>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<details class="card password-card" <?= session()->getFlashdata('password_open') ? 'open' : '' ?>>
    <summary class="password-summary">
        <div>
            <div style="font-weight:800; font-size:15px;">Ubah kata sandi</div>
            <div style="font-size:12.5px; color:var(--text-muted);">Perbarui keamanan akun Anda</div>
        </div>
        <span class="btn btn-sm">Ubah</span>
    </summary>

    <form action="<?= site_url('pelanggan/akun/password') ?>" method="post" style="margin-top:14px;">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="current-password" class="form-label">Kata sandi saat ini</label>
            <input type="password" id="current-password" name="current_password" class="input" required autocomplete="current-password" placeholder="Masukkan kata sandi saat ini">
        </div>
        <div class="form-group">
            <label for="new-password" class="form-label">Kata sandi baru</label>
            <input type="password" id="new-password" name="new_password" class="input" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
        </div>
        <div class="form-group">
            <label for="confirm-password" class="form-label">Konfirmasi kata sandi baru</label>
            <input type="password" id="confirm-password" name="confirm_password" class="input" required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Simpan Kata Sandi</button>
    </form>
</details>

<div class="card" style="margin-bottom:16px;">
    <div style="font-weight:800; font-size:15px; margin-bottom:4px;">Pojok UKM Tanjung Gading</div>
    <div style="font-size:12.5px; color:var(--text-muted);">
        Jam operasional: Senin–Minggu, 08.00–22.00 WIB<br>
        Layanan: Minum di Tempat &amp; Take Away (QRIS / Tunai)
    </div>
</div>

<a href="<?= site_url('logout') ?>" class="btn btn-danger-soft btn-block">Keluar dari Akun</a>
<?= $this->endSection() ?>

