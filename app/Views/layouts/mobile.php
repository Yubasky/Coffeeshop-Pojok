<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Pojok UKM Tanjung Gading') ?></title>
    <link rel="icon" type="image/png" href="<?= \App\Services\UiHelper::assetUrl('assets/logo-pojok-ukm.png') ?>">
    <link rel="apple-touch-icon" href="<?= \App\Services\UiHelper::assetUrl('assets/logo-pojok-ukm.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= \App\Services\UiHelper::assetUrl('assets/css/app.css') ?>">
</head>
<body>
<div class="mobile-wrapper">
    <div class="mobile-shell">
        <?php
        $topbarCartQty = 0;
        foreach ((session()->get('mock_cart') ?? []) as $cItem) {
            $topbarCartQty += (int) ($cItem['qty'] ?? 0);
        }
        ?>
        <header class="mobile-topbar">
            <a href="<?= site_url('pelanggan/katalog') ?>" class="brand-lockup">
                <img class="brand-logo" src="<?= base_url('assets/logo-pojok-ukm.png') ?>" alt="Logo Pojok UKM">
                <div class="brand-title">POJOK UKM</div>
            </a>
            <a href="<?= site_url('pelanggan/checkout') ?>"
               class="topbar-cart-btn <?= ($activeTopbar ?? '') === 'keranjang' ? 'active' : '' ?>"
               aria-label="Keranjang belanja<?= $topbarCartQty > 0 ? ' (' . $topbarCartQty . ' item)' : '' ?>">
                <?= \App\Services\UiHelper::iconSvg('cart') ?>
                <?php if ($topbarCartQty > 0): ?>
                    <span class="topbar-cart-badge"><?= $topbarCartQty > 99 ? '99+' : $topbarCartQty ?></span>
                <?php endif; ?>
            </a>
        </header>

        <?= $this->include('partials/toast') ?>

        <main class="mobile-content">
            <?= $this->renderSection('content') ?>
        </main>

        <?= $this->renderSection('stickyBar') ?>

        <?php if (! ($hideBottomNav ?? false)): ?>
            <nav class="mobile-bottom-nav">
                <?php $activeTab = $activeTab ?? 'beranda'; ?>
                <a href="<?= site_url('pelanggan/katalog') ?>" class="mobile-nav-item <?= $activeTab === 'beranda' ? 'active' : '' ?>">
                    <?= \App\Services\UiHelper::iconSvg('home') ?>
                    <span>Beranda</span>
                </a>
                <a href="<?= site_url('pelanggan/status') ?>" class="mobile-nav-item <?= $activeTab === 'pesanan' ? 'active' : '' ?>">
                    <?= \App\Services\UiHelper::iconSvg('orders') ?>
                    <span>Pesanan</span>
                </a>
                <a href="<?= site_url(session()->has('user') ? 'pelanggan/akun' : 'login') ?>" class="mobile-nav-item <?= $activeTab === 'akun' ? 'active' : '' ?>">
                    <?= \App\Services\UiHelper::iconSvg('account') ?>
                    <span>Akun</span>
                </a>
            </nav>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
