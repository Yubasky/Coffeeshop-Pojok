<?= $this->extend('layouts/mobile') ?>

<?= $this->section('content') ?>
<a href="<?= site_url('pelanggan/status') ?>" class="back-link">
    <?= \App\Services\UiHelper::iconSvg('back') ?>
    <span>Semua Pesanan</span>
</a>

<h1 style="font-size:24px; font-weight:800; margin:0 0 6px;">Status pesanan</h1>

<?php if (! $order): ?>
    <div class="card" style="text-align:center; padding:28px;">
        <p style="color:var(--text-muted); margin:0 0 12px;">Belum ada pesanan aktif.</p>
        <a href="<?= site_url('pelanggan/katalog') ?>" class="btn btn-primary">Pesan Sekarang</a>
    </div>
<?php else: ?>
    <?php
    $meta       = \App\Services\UiHelper::orderStatusMeta($order);
    $isBatal    = ($order['status_bar'] ?? '') === 'Dibatalkan';
    $isLunas    = ($order['status_bayar'] ?? '') === 'Lunas';
    $step       = $order['status_bar'] ?? 'Menunggu';
    $isSelesai  = $step === 'Selesai';
    $isDiproses = $step === 'Diproses';
    ?>
    <div style="font-size:18px; font-weight:800; margin-bottom:8px;"><?= esc($order['kode']) ?></div>
    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px 10px; margin-bottom:16px;">
        <span class="badge <?= esc($meta['badgeClass']) ?>"><?= esc($meta['label']) ?></span>
        <span style="font-size:12.5px; color:var(--text-muted);"><?= esc($order['layanan']) ?> · <?= esc($order['metode']) ?> · <?= esc($order['waktu']) ?></span>
    </div>

    <!-- Tracking Pesanan 4 Tahap -->
    <div class="card" style="margin-bottom:14px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <span style="font-weight:700;">Tracking pesanan</span>
            <span class="badge <?= $isBatal ? 'badge-red' : 'badge-green' ?>">● <?= $isBatal ? 'Dibatalkan' : 'Live · ' . esc($order['waktu']) ?></span>
        </div>

        <?php if ($isBatal): ?>
            <div class="alert alert-error" style="margin-bottom:0;">
                <strong>Pesanan dibatalkan.</strong><br>
                <?= esc($order['alasan_pembatalan'] ?? 'Pesanan dibatalkan.') ?>
            </div>
        <?php else: ?>
            <?php
            $s1Bg = $isLunas ? 'var(--green-bg)' : 'var(--amber-bg)';
            $s1Fg = $isLunas ? 'var(--green-text)' : 'var(--amber-text)';

            $s2Bg = ($isDiproses || $isSelesai) ? 'var(--green-bg)' : ($isLunas && $step === 'Menunggu' ? 'var(--amber-bg)' : 'var(--surface-muted)');
            $s2Fg = ($isDiproses || $isSelesai) ? 'var(--green-text)' : ($isLunas && $step === 'Menunggu' ? 'var(--amber-text)' : 'var(--text-muted)');

            $s3Bg = $isSelesai ? 'var(--green-bg)' : ($isLunas && $isDiproses ? 'var(--amber-bg)' : 'var(--surface-muted)');
            $s3Fg = $isSelesai ? 'var(--green-text)' : ($isLunas && $isDiproses ? 'var(--amber-text)' : 'var(--text-muted)');

            $s4Bg = $isSelesai ? 'var(--green-bg)' : 'var(--surface-muted)';
            $s4Fg = $isSelesai ? 'var(--green-text)' : 'var(--text-muted)';
            ?>
            <div class="tracker-grid-4" style="margin-bottom:10px;">
                <div class="tracker-step" style="background:<?= $s1Bg ?>; color:<?= $s1Fg ?>;">1 Bayar</div>
                <div class="tracker-step" style="background:<?= $s2Bg ?>; color:<?= $s2Fg ?>;">2 Antre</div>
                <div class="tracker-step" style="background:<?= $s3Bg ?>; color:<?= $s3Fg ?>;">3 Diracik</div>
                <div class="tracker-step" style="background:<?= $s4Bg ?>; color:<?= $s4Fg ?>;">4 Selesai</div>
            </div>

            <?php $payInfo = \App\Services\UiHelper::paymentMethodInfo($order['metode'] ?? 'QRIS'); ?>
            <div style="font-size:12.5px; color:<?= $isSelesai ? 'var(--green-text)' : 'var(--text-muted)' ?>; font-weight:<?= $isSelesai ? '600' : '400' ?>;">
                <?php if (! $isLunas): ?>
                    <?php if ($payInfo['type'] === 'tunai'): ?>
                        Tunjukkan kode <strong><?= esc($order['kode']) ?></strong> dan selesaikan pembayaran <strong>Tunai</strong> di meja kasir.
                    <?php elseif ($payInfo['type'] === 'qris'): ?>
                        Scan <strong>QRIS</strong> di bawah, lalu tunjukkan bukti bayar &amp; kode <strong><?= esc($order['kode']) ?></strong> ke kasir.
                    <?php else: ?>
                        Selesaikan pembayaran ke <strong><?= esc($payInfo['label']) ?></strong> di bawah, lalu tunjukkan bukti transfer &amp; kode <strong><?= esc($order['kode']) ?></strong> ke kasir.
                    <?php endif; ?>
                <?php elseif ($step === 'Menunggu'): ?>
                    Pembayaran lunas<?= ! empty($order['waktu_bayar']) ? ' pada <strong>' . esc($order['waktu_bayar']) . '</strong>' : '' ?>. Pesanan otomatis masuk ke antrean seduh petugas.
                <?php elseif ($isDiproses): ?>
                    Pesanan Anda sedang diracik oleh petugas kedai.
                <?php else: ?>
                    Pesanan sudah selesai! Silakan ambil di meja pengambilan.
                <?php endif; ?>
            </div>

            <?php if ($isLunas && (! empty($order['waktu_bayar']) || ! empty($order['waktu_diproses']) || ! empty($order['waktu_selesai']))): ?>
                <div style="margin-top:10px; padding-top:10px; border-top:1px solid var(--border); display:grid; gap:4px; font-size:12px; color:var(--text-muted);">
                    <?php if (! empty($order['waktu_bayar'])): ?>
                        <div style="display:flex; justify-content:space-between; gap:8px;">
                            <span>Waktu dibayar</span>
                            <strong style="color:var(--text);"><?= esc($order['waktu_bayar']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($order['waktu_diproses'])): ?>
                        <div style="display:flex; justify-content:space-between; gap:8px;">
                            <span>Mulai diseduh staf</span>
                            <strong style="color:var(--accent);"><?= esc($order['waktu_diproses']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if ($isDiproses && ! empty($order['durasi'])): ?>
                        <div style="display:flex; justify-content:space-between; gap:8px;">
                            <span>Durasi penyeduhan berjalan</span>
                            <strong style="color:var(--accent); font-variant-numeric:tabular-nums;"><?= esc($order['durasi']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($order['waktu_selesai'])): ?>
                        <div style="display:flex; justify-content:space-between; gap:8px;">
                            <span>Selesai diseduh</span>
                            <strong style="color:var(--green-text);"><?= esc($order['waktu_selesai']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if (! $isLunas && ! $isBatal): ?>
        <?php
        $sisaDetik   = max(0, (int) ($order['sisa_detik_bayar'] ?? 0));
        $batasWib    = (string) ($order['batas_bayar_wib'] ?? '');
        $countdownMm = str_pad((string) intdiv($sisaDetik, 60), 2, '0', STR_PAD_LEFT);
        $countdownSs = str_pad((string) ($sisaDetik % 60), 2, '0', STR_PAD_LEFT);
        ?>
        <div class="alert alert-amber" id="payment-deadline-box" data-sisa-detik="<?= $sisaDetik ?>" style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:14px;">
            <div>
                <div style="font-weight:800; font-size:13px;">Batas Waktu Pembayaran</div>
                <div style="font-size:12px; margin-top:2px;">
                    Selesaikan pembayaran<?= $batasWib !== '' ? ' sebelum <strong>' . esc($batasWib) . '</strong>' : ' dalam 15 menit' ?> agar pesanan tidak dibatalkan otomatis.
                </div>
            </div>
            <div style="text-align:right; flex-shrink:0;">
                <div id="payment-countdown-timer" style="font-size:18px; font-weight:800; font-variant-numeric:tabular-nums; letter-spacing:.02em;">
                    <?= $countdownMm ?>:<?= $countdownSs ?>
                </div>
                <div style="font-size:11px; opacity:.85;">sisa waktu</div>
            </div>
        </div>
        <?php if ($payInfo['type'] === 'qris'): ?>
            <!-- Kartu QRIS -->
            <div class="card qris-card" style="margin-bottom:14px;">
                <div style="display:flex; justify-content:space-between; align-items:center; width:100%; margin-bottom:10px;">
                    <span style="font-weight:800; font-size:14.5px;">QRIS Pojok UKM Tanjung Gading</span>
                    <span class="badge badge-orange">QRIS</span>
                </div>

                <img src="<?= base_url('assets/qris-pojok-ukm.png') ?>" alt="QRIS Pojok UKM Tanjung Gading" class="qris-img">

                <div style="font-size:13px; font-weight:700; margin-top:10px;">
                    Total bayar: <span style="color:var(--accent);">Rp <?= number_format($order['total'], 0, ',', '.') ?></span>
                </div>
                <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
                    Kode pesanan: <strong><?= esc($order['kode']) ?></strong>
                </div>

                <a href="<?= base_url('assets/qris-pojok-ukm.png') ?>" download="QRIS-<?= esc($order['kode']) ?>.png" class="btn btn-sm" style="margin-top:10px;">
                    Simpan / Download QRIS
                </a>

                <div style="font-size:12px; color:var(--text-muted); margin-top:10px; text-align:center;">
                    Scan QRIS di atas, bayar sesuai total tagihan, lalu tunjukkan bukti bayar &amp; kode pesanan ke kasir untuk verifikasi.
                </div>
            </div>
        <?php elseif (in_array($payInfo['type'], ['ewallet', 'bank'], true)): ?>
            <!-- Kartu Instruksi E-Wallet / Transfer Bank -->
            <div class="card" style="margin-bottom:14px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                    <span style="font-weight:800; font-size:14.5px;"><?= esc($payInfo['label']) ?></span>
                    <span class="badge badge-orange"><?= esc($payInfo['group']) ?></span>
                </div>

                <div class="pay-account-box">
                    <div>
                        <div style="font-size:11.5px; color:var(--text-muted);">
                            <?= $payInfo['type'] === 'bank' ? 'Nomor Rekening Tujuan' : 'Nomor ' . esc($payInfo['label']) . ' Tujuan' ?>
                        </div>
                        <div class="pay-account-number"><?= esc($payInfo['accountNumber'] ?? '') ?></div>
                        <div style="font-size:12px; color:var(--text-muted);">a.n. <?= esc($payInfo['accountName'] ?? 'Pojok UKM Tanjung Gading') ?></div>
                    </div>
                    <button type="button" class="btn btn-sm" onclick="salinNomor(this, '<?= esc(str_replace('-', '', (string) ($payInfo['accountNumber'] ?? ''))) ?>')">
                        Salin
                    </button>
                </div>

                <div style="display:flex; justify-content:space-between; font-size:13px; margin-top:10px;">
                    <span style="color:var(--text-muted);">Total transfer</span>
                    <strong style="color:var(--accent);">Rp <?= number_format($order['total'], 0, ',', '.') ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:12.5px; margin-top:4px;">
                    <span style="color:var(--text-muted);">Kode pesanan</span>
                    <strong><?= esc($order['kode']) ?></strong>
                </div>

                <div style="font-size:12px; color:var(--text-muted); margin-top:10px;">
                    Transfer sesuai nominal di atas, lalu tunjukkan bukti transfer &amp; kode pesanan ke kasir untuk verifikasi.
                </div>
            </div>
            <script>
            function salinNomor(btn, teks) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(teks).then(() => {
                        btn.textContent = 'Tersalin ✓';
                        setTimeout(() => btn.textContent = 'Salin', 1800);
                    });
                } else {
                    const tmp = document.createElement('input');
                    tmp.value = teks;
                    document.body.appendChild(tmp);
                    tmp.select();
                    document.execCommand('copy');
                    tmp.remove();
                    btn.textContent = 'Tersalin ✓';
                    setTimeout(() => btn.textContent = 'Salin', 1800);
                }
            }
            </script>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Ringkasan Pesanan -->
    <div class="card" style="margin-bottom:14px;">
        <div style="font-weight:700; margin-bottom:10px;">Ringkasan · <?= esc($order['layanan']) ?></div>
        <?php foreach ($order['items'] as $item): ?>
            <div style="display:flex; justify-content:space-between; font-size:13.5px; margin-bottom:6px;">
                <span><?= esc($item['qty']) ?> × <?= esc($item['nama']) ?></span>
                <span>Rp <?= number_format($item['qty'] * $item['harga'], 0, ',', '.') ?></span>
            </div>
        <?php endforeach; ?>
        <div style="display:flex; justify-content:space-between; font-weight:800; font-size:14.5px; border-top:1px solid var(--border); padding-top:8px; margin-top:8px;">
            <span>Total · <?= esc($order['metode']) ?></span>
            <span>Rp <?= number_format($order['total'], 0, ',', '.') ?></span>
        </div>

        <?php if (! empty($order['catatan'])): ?>
            <div style="font-size:12.5px; color:var(--text-muted); margin-top:10px;">
                Racikan: <?= esc($order['catatan']) ?>
            </div>
        <?php endif; ?>

        <div style="font-size:12px; color:var(--text-muted); margin-top:8px;">
            <?= $isLunas ? 'Pembayaran lunas · Struk tersedia di kasir.' : 'Pembayaran diverifikasi di kasir.' ?>
        </div>
    </div>

    <?php if (! $isLunas && ! $isBatal): ?>
        <div id="cancel-section" style="margin-bottom:14px;">
            <button type="button" id="btn-show-cancel" class="btn btn-danger-soft btn-block" onclick="bukaKonfirmasiBatal()">
                Batalkan Pesanan
            </button>

            <form id="cancel-confirm-box" action="<?= site_url('pelanggan/status/' . $order['kode'] . '/batal') ?>" method="post" class="card cancel-confirm-box" style="display:none; margin-top:10px;">
                <?= csrf_field() ?>
                <div style="font-weight:700; font-size:13.5px; margin-bottom:6px;">Batalkan pesanan <?= esc($order['kode']) ?>?</div>
                <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px;">
                    Pesanan yang belum dibayar dapat dibatalkan langsung. Aksi ini tidak bisa diurungkan.
                </div>
                <input type="text" name="alasan" maxlength="200" class="input" placeholder="Alasan pembatalan (opsional)" style="margin-bottom:10px;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                    <button type="button" class="btn btn-sm" onclick="tutupKonfirmasiBatal()">Tidak</button>
                    <button type="submit" class="btn btn-sm btn-danger-soft">Ya, Batalkan</button>
                </div>
            </form>
        </div>
    <?php elseif (! $isBatal): ?>
        <div class="card" style="background:<?= $isSelesai ? 'var(--accent-soft)' : 'var(--surface-muted)' ?>; box-shadow:none; padding:12px 14px; margin-bottom:14px;">
            <div style="font-weight:700; font-size:12.5px; color:<?= $isSelesai ? 'var(--accent-text)' : 'var(--text)' ?>; margin-bottom:2px;">
                <?= $isSelesai ? 'Terima kasih sudah memesan!' : 'Perlu ubah atau batalkan pesanan?' ?>
            </div>
            <div style="font-size:12.5px; color:var(--text-muted);">
                <?= $isSelesai ? 'Nikmati seduhan segar Pojok UKM Tanjung Gading. Pesan lagi kapan saja.' : 'Pesanan yang sudah dibayar hanya dapat dibatalkan melalui petugas Kasir sebelum diracik.' ?>
            </div>
        </div>
    <?php endif; ?>

    <a href="<?= site_url('pelanggan/katalog') ?>" class="btn <?= ($isSelesai || $isBatal) ? 'btn-primary' : '' ?> btn-block">
        <?= ($isSelesai || $isBatal) ? 'Pesan Menu Lagi' : '← Kembali ke Katalog' ?>
    </a>

    <?php if (! in_array($step, ['Selesai', 'Dibatalkan'], true)): ?>
        <script>
        let reloadTimer = setTimeout(() => window.location.reload(), 5000);
        (function () {
            const box = document.getElementById('payment-deadline-box');
            const timerEl = document.getElementById('payment-countdown-timer');
            if (!box || !timerEl) return;
            let remaining = parseInt(box.getAttribute('data-sisa-detik') || '0', 10);
            function renderTick() {
                const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
                const secs = String(remaining % 60).padStart(2, '0');
                timerEl.textContent = mins + ':' + secs;
                if (remaining <= 180) {
                    box.classList.remove('alert-amber');
                    box.classList.add('alert-error');
                }
            }
            renderTick();
            const tickInterval = setInterval(() => {
                if (remaining <= 0) {
                    clearInterval(tickInterval);
                    window.location.reload();
                    return;
                }
                remaining--;
                renderTick();
                if (remaining <= 0) {
                    clearInterval(tickInterval);
                    setTimeout(() => window.location.reload(), 400);
                }
            }, 1000);
        })();
        function bukaKonfirmasiBatal() {
            if (reloadTimer) {
                clearTimeout(reloadTimer);
                reloadTimer = null;
            }
            document.getElementById('btn-show-cancel').style.display = 'none';
            document.getElementById('cancel-confirm-box').style.display = 'block';
        }
        function tutupKonfirmasiBatal() {
            document.getElementById('cancel-confirm-box').style.display = 'none';
            document.getElementById('btn-show-cancel').style.display = 'flex';
            reloadTimer = setTimeout(() => window.location.reload(), 5000);
        }
        </script>
    <?php endif; ?>
<?php endif; ?>
<?= $this->endSection() ?>
