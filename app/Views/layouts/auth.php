<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Masuk — Pojok UKM Tanjung Gading') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= \App\Services\UiHelper::assetUrl('assets/css/login.css') ?>">
</head>
<body class="auth-body">
    <!-- Welcome Splash Loading (tampil pertama kali membuka web dalam sesi) -->
    <div id="welcome-splash" class="welcome-splash is-hidden" role="status" aria-live="polite" aria-label="Memuat Coffee Pojok">
        <div class="splash-inner">
            <div class="splash-logo-wrap">
                <img class="splash-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Coffee Pojok" width="64" height="64">
            </div>
            <h1 class="splash-title">Selamat datang di Coffee Pojok</h1>
            <p class="splash-subtitle">Pojok UKM Tanjung Gading</p>
            <div class="splash-loader" aria-hidden="true">
                <span class="splash-loader-bar"></span>
            </div>
        </div>
    </div>

    <div class="mobile-wrapper">
        <div class="mobile-shell">
            <header class="mobile-topbar">
                <a href="<?= site_url('login') ?>" class="brand-lockup" onclick="if (typeof switchAuthTab === 'function') { switchAuthTab('masuk'); }">
                    <img class="brand-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM" width="32" height="32">
                    <span class="brand-title">POJOK UKM</span>
                </a>
                <span class="status-badge">
                    <span class="status-dot" aria-hidden="true"></span>
                    Buka · 08.00–22.00
                </span>
            </header>

            <?= $this->include('partials/toast') ?>

            <main class="mobile-content">
                <section class="mobile-hero" aria-labelledby="hero-heading">
                    <h1 id="hero-heading" class="mobile-hero-title">Coffee Pojok</h1>
                    <p class="mobile-hero-desc">
                        Pesan kopi favorit dari ponsel tanpa perlu antre. Pilih racikan, tentukan penyajian, dan pantau pesanan Anda.
                    </p>
                </section>

                <section id="auth-card" class="auth-form-panel" aria-label="Formulir autentikasi">
                    <?= $this->renderSection('content') ?>
                </section>

                <section class="steps-compact" aria-label="Alur pemesanan">
                    <div class="step-chip">
                        <span class="step-chip-num">01</span>
                        <span class="step-chip-text">Pilih Menu</span>
                    </div>
                    <div class="step-chip">
                        <span class="step-chip-num">02</span>
                        <span class="step-chip-text">Bayar Kasir / QRIS</span>
                    </div>
                    <div class="step-chip">
                        <span class="step-chip-num">03</span>
                        <span class="step-chip-text">Siap Diambil</span>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
    (function () {
        var splash = document.getElementById('welcome-splash');
        if (!splash) return;

        var seenKey = 'pojok_splash_seen';
        var alreadySeen = false;
        try {
            alreadySeen = sessionStorage.getItem(seenKey) === '1';
        } catch (e) {
            alreadySeen = false;
        }

        if (alreadySeen) {
            splash.remove();
            return;
        }

        splash.classList.remove('is-hidden');
        try {
            sessionStorage.setItem(seenKey, '1');
        } catch (e) {
            // Abaikan jika storage diblokir
        }

        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var duration = reduceMotion ? 250 : 5000;

        setTimeout(function () {
            splash.classList.add('is-leaving');
            setTimeout(function () {
                splash.remove();
            }, reduceMotion ? 50 : 380);
        }, duration);
    })();
    </script>
</body>
</html>
