<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Masuk — Pojok UKM Tanjung Gading') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= \App\Services\UiHelper::assetUrl('assets/css/login.css') ?>">
</head>
<body class="auth-body">
    <header class="auth-topbar">
        <div class="auth-topbar-inner">
            <div class="brand-lockup">
                <img class="brand-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM" width="36" height="36">
                <span class="brand-title">POJOK UKM</span>
            </div>
            <a href="<?= site_url('login') ?>" class="topbar-action" onclick="if (typeof switchAuthTab === 'function') { switchAuthTab('masuk'); }">
                <?= esc($topbarRight ?? 'Tanjung Gading') ?>
            </a>
        </div>
    </header>

    <?= $this->include('partials/toast') ?>

    <main class="auth-container">
        <div class="auth-grid">
            <!-- Panel Info Kedai (Kiri 55% di desktop, bawah di <900px) -->
            <section class="auth-brand-panel" aria-labelledby="hero-heading">
                <span class="status-badge">
                    <span class="status-dot" aria-hidden="true"></span>
                    Buka · 08.00–22.00 WIB
                </span>

                <h1 id="hero-heading" class="auth-hero-title">Pojok UKM<br>Tanjung Gading</h1>
                <p class="auth-hero-desc">
                    Pesan kopi dan minuman favorit langsung dari ponsel tanpa perlu antre. Pilih racikan, tentukan Minum di Tempat atau Take Away, dan pantau status pesanan hingga siap dinikmati.
                </p>

                <div class="coffee-highlights">
                    <div class="highlight-block">
                        <span class="highlight-eyebrow">Cara pesan</span>
                        <ol class="order-steps">
                            <li class="order-step">
                                <span class="step-num">01</span>
                                <div>
                                    <strong>Pilih Menu</strong>
                                    <span>Katalog kopi &amp; non-kopi diperbarui langsung dari dapur.</span>
                                </div>
                            </li>
                            <li class="order-step">
                                <span class="step-num">02</span>
                                <div>
                                    <strong>Bayar di Kasir / QRIS</strong>
                                    <span>Konfirmasi pembayaran dan pesanan langsung masuk antrean seduh.</span>
                                </div>
                            </li>
                            <li class="order-step">
                                <span class="step-num">03</span>
                                <div>
                                    <strong>Siap Dinikmati</strong>
                                    <span>Pantau status racikan hingga pesanan siap diambil.</span>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- Panel Form Masuk / Daftar (Kanan 45% di desktop, atas di <900px) -->
            <section id="auth-card" class="auth-form-panel" aria-label="Formulir autentikasi">
                <?= $this->renderSection('content') ?>
            </section>
        </div>
    </main>
</body>
</html>
