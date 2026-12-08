<?= $this->extend('layouts/staff') ?>

<?php
$userNama       = session()->get('user')['nama'] ?? ($shift['kasir'] ?? 'Petugas');
$jamOperasional = \App\Services\JamOperasionalService::getStatus();
$tokoBuka       = (bool) ($jamOperasional['buka'] ?? true);
$this->setData([
    'staffTab'      => 'pos',
    'staffSubtitle' => 'Petugas Shift · ' . $userNama . ' (Kasir & Barista) · ' . date('d M Y · H.i') . ' WIB',
]);
?>

<?= $this->section('topbarActions') ?>
<form action="<?= site_url('kasir/shift/toggle') ?>" method="post" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
    <?= csrf_field() ?>
    <?php if (! $tokoBuka): ?>
        <span class="badge badge-red">● Toko Tutup (<?= esc($jamOperasional['label_jam']) ?>)</span>
    <?php endif; ?>
    <?php if (! empty($shift['aktif'])): ?>
        <span class="badge badge-green">● Shift <?= esc(ucfirst(strtolower($shift['jenis'] ?? 'Pagi'))) ?></span>
        <a href="<?= site_url('kasir/shift') ?>" class="btn btn-sm">Rekap Shift</a>
        <button type="submit" name="action" value="tutup" class="btn btn-sm">Tutup shift</button>
    <?php else: ?>
        <span class="badge badge-red">Shift tutup</span>
        <button type="submit" name="jenis" value="PAGI" class="btn btn-sm btn-primary" <?= ! $tokoBuka ? 'disabled title="Di luar jam operasional"' : '' ?>>Buka Pagi</button>
        <button type="submit" name="jenis" value="SORE" class="btn btn-sm" <?= ! $tokoBuka ? 'disabled title="Di luar jam operasional"' : '' ?>>Buka Sore</button>
    <?php endif; ?>
</form>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (! $tokoBuka): ?>
    <div class="alert alert-error" style="margin-bottom:14px;">
        <strong>Toko Sedang Tutup (Di Luar Jam Operasional)</strong> — Jam operasional Pojok UKM Tanjung Gading pukul <strong><?= esc($jamOperasional['label_jam']) ?></strong> (sekarang <?= esc($jamOperasional['waktu_sekarang']) ?>). Pembuatan pesanan baru dan pembukaan shift baru dinonaktifkan hingga pukul <?= esc($jamOperasional['jam_buka_label']) ?>.
    </div>
<?php endif; ?>
<div class="split-grid">
    <!-- Kolom Kiri: Antrean Masuk -->
    <div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
            <h1 style="font-size:24px; font-weight:800; margin:0;">Antrean masuk</h1>
            <span class="badge badge-gray"><?= esc($totalOrders) ?> pesanan</span>
        </div>
        <p style="color:var(--text-muted); margin:0 0 14px;">Pesanan lunas otomatis masuk ke tab <strong>Antrean Seduh</strong>.</p>

        <div class="pill-group" style="margin-bottom:8px;">
            <a href="<?= site_url('kasir/pos?kanal=Semua&status=' . urlencode($statusFilter) . '&q=' . urlencode($search)) ?>" class="pill <?= $kanalFilter === 'Semua' ? 'active' : '' ?>">Semua</a>
            <a href="<?= site_url('kasir/pos?kanal=Online&status=' . urlencode($statusFilter) . '&q=' . urlencode($search)) ?>" class="pill <?= $kanalFilter === 'Online' ? 'active' : '' ?>">Online · <?= esc($onlineCount) ?></a>
            <a href="<?= site_url('kasir/pos?kanal=Offline&status=' . urlencode($statusFilter) . '&q=' . urlencode($search)) ?>" class="pill <?= $kanalFilter === 'Offline' ? 'active' : '' ?>">Offline · <?= esc($offlineCount) ?></a>
        </div>

        <div class="pill-group" style="margin-bottom:12px;">
            <a href="<?= site_url('kasir/pos?kanal=' . urlencode($kanalFilter) . '&status=Semua&q=' . urlencode($search)) ?>" class="pill <?= $statusFilter === 'Semua' ? 'active' : '' ?>">Semua status</a>
            <a href="<?= site_url('kasir/pos?kanal=' . urlencode($kanalFilter) . '&status=Belum+Dibayar&q=' . urlencode($search)) ?>" class="pill <?= $statusFilter === 'Belum Dibayar' ? 'active' : '' ?>">Belum Dibayar</a>
            <a href="<?= site_url('kasir/pos?kanal=' . urlencode($kanalFilter) . '&status=Lunas&q=' . urlencode($search)) ?>" class="pill <?= $statusFilter === 'Lunas' ? 'active' : '' ?>">Lunas</a>
        </div>

        <form action="<?= site_url('kasir/pos') ?>" method="get" style="margin-bottom:14px;">
            <input type="hidden" name="kanal" value="<?= esc($kanalFilter) ?>">
            <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
            <div class="input-search-wrap">
                <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
                <input type="text" name="q" id="pos-search-input" class="input" placeholder="Cari nomor pesanan / nama pelanggan" value="<?= esc($search) ?>">
            </div>
        </form>

        <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:14px;">
            <?php if (empty($orders)): ?>
                <div class="card" style="text-align:center; color:var(--text-muted); padding:24px;">
                    Tidak ada pesanan yang sesuai filter.
                </div>
            <?php else: ?>
                <?php foreach ($orders as $o): ?>
                    <?php $isBatal = ($o['status_bar'] ?? '') === 'Dibatalkan'; ?>
                    <a href="<?= site_url('kasir/pembayaran/' . $o['id']) ?>" class="card card-hover" style="display:block;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; gap:8px;">
                            <div style="font-weight:700;">
                                <?= esc($o['nomor_pendek']) ?> · <?= esc($o['pelanggan']) ?> · <?= esc($o['kanal']) ?> · <?= esc($o['layanan']) ?>
                            </div>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <?php if ($isBatal): ?>
                                    <span class="badge badge-red">Dibatalkan</span>
                                <?php else: ?>
                                    <?php if ($o['status_bayar'] !== 'Lunas'): ?>
                                        <?php
                                        $sisaDetik = max(0, (int) ($o['sisa_detik_bayar'] ?? 0));
                                        $mm        = str_pad((string) intdiv($sisaDetik, 60), 2, '0', STR_PAD_LEFT);
                                        $ss        = str_pad((string) ($sisaDetik % 60), 2, '0', STR_PAD_LEFT);
                                        ?>
                                        <span class="badge <?= $sisaDetik <= 180 ? 'badge-red' : 'badge-orange' ?> js-pos-countdown" data-sisa-detik="<?= $sisaDetik ?>" style="font-variant-numeric:tabular-nums;">
                                            Sisa <?= $mm ?>:<?= $ss ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="badge <?= $o['status_bayar'] === 'Lunas' ? 'badge-green' : 'badge-amber' ?>">
                                        <?= esc($o['status_bayar']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="font-size:13px; color:var(--text-muted); margin-bottom:6px;">
                            <?php
                            $summary = array_map(static fn($i) => $i['qty'] . ' ' . $i['nama'], $o['items']);
                            echo esc(implode(' + ', $summary));
                            if (! empty($o['catatan'])) {
                                echo ' · ' . esc($o['catatan']);
                            }
                            if ($o['status_bar'] === 'Diproses') {
                                echo ' · Sedang Diseduh';
                            } elseif ($o['status_bar'] === 'Selesai') {
                                echo ' · Selesai';
                            }
                            ?>
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span style="font-size:12.5px; color:var(--text-muted);"><?= esc($o['kode']) ?> · <?= esc($o['waktu']) ?></span>
                            <span style="font-weight:800; color:<?= $o['status_bayar'] === 'Lunas' ? 'var(--text)' : 'var(--accent)' ?>;">
                                Rp <?= number_format($o['total'], 0, ',', '.') ?> →
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px;">
            <?php if (! empty($shift['aktif'])): ?>
                <span style="font-size:12.5px; font-weight:600; color:var(--green-text);">
                    ✓ Shift <?= esc(ucfirst(strtolower($shift['jenis'] ?? 'Pagi'))) ?> (<?= esc($shift['jam'] ?? '08.00–15.00 WIB') ?>) · Pembuka: <?= esc($shift['kasir'] ?? '-') ?>
                </span>
            <?php else: ?>
                <span style="font-size:12.5px; font-weight:600; color:var(--red-text, #b91c1c);">
                    ⚠ Belum ada shift aktif. Buka shift di pojok kanan atas sebelum konfirmasi pembayaran.
                </span>
            <?php endif; ?>
            <a href="<?= site_url('stok?mode=tutup') ?>" class="btn btn-sm">Opname &amp; Tutup Shift</a>
        </div>
    </div>

    <!-- Kolom Kanan: POS Pesanan Offline -->
    <div class="card" style="padding:20px;">
        <h2 style="font-size:20px; font-weight:800; margin:0 0 14px;">POS · Pesanan langsung</h2>

        <form action="<?= site_url('kasir/pos/offline') ?>" method="post" id="pos-form">
            <?= csrf_field() ?>
            <input type="hidden" name="items_json" id="pos-items-json" value="[]">
            <input type="hidden" name="layanan" id="pos-layanan" value="Minum di Tempat">

            <div class="form-group">
                <input type="text" name="pelanggan" id="pos-pelanggan-input" class="input" placeholder="Nama pelanggan · Pelanggan langsung">
            </div>

            <div class="pill-group" style="margin-bottom:14px;">
                <button type="button" class="pill pos-layanan active" onclick="setPosLayanan(this, 'Minum di Tempat')">Minum di Tempat</button>
                <button type="button" class="pill pos-layanan" onclick="setPosLayanan(this, 'Take Away')">Take Away</button>
            </div>

            <div class="menu-grid" style="margin-bottom:16px; max-height:320px; overflow-y:auto; padding-right:2px;">
                <?php foreach ($menus as $m): ?>
                    <?php $posImgUrl = \App\Services\UiHelper::menuImageUrl($m['foto_url'] ?? null); ?>
                    <button type="button" class="card card-hover" style="padding:10px 12px; text-align:left; cursor:pointer; background:var(--surface-muted); box-shadow:none; display:flex; align-items:center; gap:10px;"
                            onclick="addPosItem(<?= (int) $m['id'] ?>, '<?= esc($m['nama'], 'js') ?>', <?= (int) $m['harga'] ?>)">
                        <?php if ($posImgUrl !== null): ?>
                            <img src="<?= esc($posImgUrl) ?>" alt="<?= esc($m['nama']) ?>" style="width:40px; height:40px; border-radius:8px; object-fit:cover; border:1px solid var(--border); flex:0 0 auto;">
                        <?php endif; ?>
                        <div style="flex:1; min-width:0;">
                            <div style="font-weight:700; font-size:13.5px;"><?= esc($m['nama']) ?></div>
                            <div style="display:flex; justify-content:space-between; font-size:12.5px; color:var(--text-muted); margin-top:4px;">
                                <span>Rp <?= number_format($m['harga'], 0, ',', '.') ?></span>
                                <span style="font-weight:800; color:var(--accent);">+</span>
                            </div>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>

            <div style="font-weight:700; font-size:13.5px; margin-bottom:8px;">Pesanan baru</div>
            <div id="pos-cart-list" style="margin-bottom:10px;">
                <div style="font-size:13px; color:var(--text-muted);">Belum ada item dipilih. Klik menu di atas.</div>
            </div>

            <div class="form-group">
                <input type="text" name="catatan" id="pos-catatan-input" maxlength="100" class="input" placeholder="Catatan · Gula normal, es sedikit">
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin:12px 0 14px;">
                <span style="color:var(--text-muted); font-weight:600;" id="pos-total-qty">Total · 0 cup</span>
                <span style="font-size:18px; font-weight:800;" id="pos-total-rp">Rp 0</span>
            </div>

            <button type="submit" class="btn btn-primary btn-block" <?= ! $tokoBuka ? 'disabled' : '' ?>>
                <?= $tokoBuka ? 'Buat &amp; Bayar Pesanan' : 'Toko Tutup · Buka ' . esc($jamOperasional['jam_buka_label']) ?>
            </button>
            <div style="font-size:12px; color:var(--text-muted); margin-top:8px;">
                Sekali bayar → stok resep berkurang otomatis &amp; pesanan masuk Antrean Seduh.
            </div>
        </form>
    </div>
</div>

<script>
let posCart = [];

function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function setPosLayanan(btn, val) {
    document.querySelectorAll('.pos-layanan').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('pos-layanan').value = val;
}

function addPosItem(id, nama, harga) {
    const found = posCart.find(i => i.id === id);
    if (found) {
        if (found.qty < 99) found.qty++;
    } else {
        posCart.push({ id, nama, harga, qty: 1 });
    }
    renderPosCart();
}

function changePosQty(id, delta) {
    const found = posCart.find(i => i.id === id);
    if (!found) return;
    found.qty = Math.min(99, found.qty + delta);
    posCart = posCart.filter(i => i.qty > 0);
    renderPosCart();
}

function renderPosCart() {
    const container = document.getElementById('pos-cart-list');
    let totalQty = 0;
    let totalRp = 0;

    if (posCart.length === 0) {
        container.innerHTML = '<div style="font-size:13px; color:var(--text-muted);">Belum ada item dipilih. Klik menu di atas.</div>';
    } else {
        container.innerHTML = posCart.map(i => {
            totalQty += i.qty;
            totalRp += i.qty * i.harga;
            return `<div style="display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px solid var(--border);">
                <div>
                    <div style="font-weight:700; font-size:13.5px;">${escHtml(i.nama)}</div>
                    <div style="font-size:12px; color:var(--text-muted);">Rp ${i.harga.toLocaleString('id-ID')} / cup</div>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <button type="button" class="btn btn-sm" onclick="changePosQty(${i.id}, -1)">−</button>
                    <span style="font-weight:700;">${i.qty}</span>
                    <button type="button" class="btn btn-sm" onclick="changePosQty(${i.id}, 1)">+</button>
                </div>
            </div>`;
        }).join('');
    }

    document.getElementById('pos-total-qty').textContent = `Total · ${totalQty} cup`;
    document.getElementById('pos-total-rp').textContent = `Rp ${totalRp.toLocaleString('id-ID')}`;
    document.getElementById('pos-items-json').value = JSON.stringify(posCart);
}

renderPosCart();

(function () {
    const els = document.querySelectorAll('.js-pos-countdown');
    if (!els.length) return;
    const states = Array.from(els).map(el => ({
        el,
        remaining: parseInt(el.getAttribute('data-sisa-detik') || '0', 10)
    }));
    setInterval(() => {
        states.forEach(s => {
            if (s.remaining > 0) s.remaining--;
            const m = String(Math.floor(s.remaining / 60)).padStart(2, '0');
            const sec = String(s.remaining % 60).padStart(2, '0');
            s.el.textContent = 'Sisa ' + m + ':' + sec;
            if (s.remaining <= 180) {
                s.el.classList.remove('badge-orange');
                s.el.classList.add('badge-red');
            }
        });
    }, 1000);
})();

// Polling antrean baru ≤ 5 detik hanya ketika form POS sedang kosong/tidak diketik
setInterval(() => {
    const activeEl = document.activeElement;
    const isTyping = activeEl && ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeEl.tagName);
    if (posCart.length === 0 && !isTyping) {
        window.location.reload();
    }
}, 5000);
</script>
<?= $this->endSection() ?>
