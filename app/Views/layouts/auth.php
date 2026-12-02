<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Masuk — Pojok UKM Tanjung Gading') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="auth-body">
    <header class="auth-topbar">
        <div class="auth-topbar-inner">
            <div class="brand-lockup">
                <img class="brand-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM">
                <div class="brand-title">POJOK UKM</div>
            </div>
            <div style="font-size:13px; color:var(--text-muted); font-weight:500;">
                <?= esc($topbarRight ?? 'Tanjung Gading') ?>
            </div>
        </div>
    </header>

    <main class="auth-container">
        <div class="auth-grid">
            <!-- Panel Info Kedai -->
            <section class="auth-brand-panel">
                <span class="badge badge-green" style="margin-bottom:14px;">● Buka · 08.00–22.00 WIB</span>
                <h1 class="auth-hero-title">Pojok UKM<br>Tanjung Gading</h1>
                <p class="auth-hero-desc">
                    Sistem operasional dan pemesanan kedai kopi. Pelanggan memesan langsung dari ponsel, sementara 1 petugas shift (Kasir &amp; Barista) dan Owner terhubung dalam satu alur ringkas.
                </p>
                <div class="auth-feature-list">
                    <div class="auth-feature-item">
                        <strong>Pelanggan</strong>
                        <span>Lihat katalog menu real-time, pesan Minum di Tempat atau Take Away, dan pantau status.</span>
                    </div>
                    <div class="auth-feature-item">
                        <strong>Petugas Shift (Double Job: Kasir &amp; Barista)</strong>
                        <span>1 workspace untuk POS, Antrean Seduh otomatis, dan Cek Stok Awal/Akhir Shift.</span>
                    </div>
                    <div class="auth-feature-item">
                        <strong>Owner (Pantau Jarak Jauh)</strong>
                        <span>Pantau omzet shift, alert stok menipis, relasi menu–bahan baku, dan audit log.</span>
                    </div>
                </div>
            </section>

            <!-- Panel Form Masuk / Daftar -->
            <section class="auth-form-panel">
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>
            </section>
        </div>
    </main>
</body>
</html>
