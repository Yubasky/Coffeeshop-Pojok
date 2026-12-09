<?= $this->extend('layouts/staff') ?>

<?php
$userNama       = session()->get('user')['nama'] ?? ($shift['kasir'] ?? 'Petugas');
$viewMode       = ($viewMode ?? 'pos') === 'antrean' ? 'antrean' : 'pos';
$jamOperasional = \App\Services\JamOperasionalService::getStatus();
$tokoBuka       = (bool) ($jamOperasional['buka'] ?? true);
$unpaidCount    = (int) ($unpaidCount ?? \App\Services\NavStatsService::getUnpaidOrderCount());
$todayOrders    = (int) ($todayOrders ?? 0);
$tanggal        = (string) ($tanggal ?? '');
$todayIso       = date('Y-m-d');
$pagination     = $pagination ?? ['page' => 1, 'perPage' => 5, 'total' => count($orders), 'totalPages' => 1, 'from' => 1, 'to' => count($orders)];

$this->setData([
    'staffTab'      => $viewMode === 'antrean' ? 'antrean' : 'pos',
    'staffSubtitle' => 'Petugas Shift · ' . $userNama . ' (Kasir & Barista) · ' . date('d M Y · H.i') . ' WIB',
]);

$buildAntreanUrl = static function (array $overrides = []) use ($kanalFilter, $statusFilter, $search, $tanggal): string {
    $params = array_merge([
        'view'    => 'antrean',
        'kanal'   => $kanalFilter,
        'status'  => $statusFilter,
        'q'       => $search,
        'tanggal' => $tanggal,
        'page'    => 1,
    ], $overrides);
    $q = [];
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        if ($k === 'page' && (int) $v <= 1) {
            continue;
        }
        $q[$k] = $v;
    }
    return site_url('kasir/pos') . (! empty($q) ? '?' . http_build_query($q) : '');
};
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

<?php if ($viewMode === 'pos'): ?>
    <!-- ================= VIEW 1: POS · PESANAN LANGSUNG (DOMINAN & LEGA) ================= -->
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h1 style="font-size:24px; font-weight:800; margin:0;">POS · Pesanan Langsung Kasir</h1>
            <p style="font-size:13px; color:var(--text-muted); margin:2px 0 0;">Pilih menu di sebelah kiri untuk membuat pesanan langsung pelanggan di kedai.</p>
        </div>
        <a href="<?= site_url('kasir/pos?view=antrean') ?>" class="btn btn-sm <?= $unpaidCount > 0 ? 'btn-accent' : '' ?>">
            Antrean Masuk<?= $unpaidCount > 0 ? ' · ' . $unpaidCount . ' Belum Bayar' : ' · Hari ini (' . $todayOrders . ')' ?> →
        </a>
    </div>

    <div class="split-grid" style="grid-template-columns:1.55fr 0.85fr;">
        <!-- Kiri: Katalog Menu POS yang Lega -->
        <div class="card" style="padding:18px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                <div class="pill-group">
                    <button type="button" class="pill pos-kat-pill active" onclick="filterPosMenu(this, 'SEMUA')">Semua (<?= count($menus) ?>)</button>
                    <button type="button" class="pill pos-kat-pill" onclick="filterPosMenu(this, 'KOPI')">Kopi</button>
                    <button type="button" class="pill pos-kat-pill" onclick="filterPosMenu(this, 'NON_KOPI')">Non-Kopi</button>
                </div>
                <div class="input-search-wrap" style="min-width:220px; flex:1; max-width:300px;">
                    <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
                    <input type="text" id="pos-menu-search" class="input" placeholder="Cari menu cepat…" oninput="applyPosMenuFilter()" style="padding-top:7px; padding-bottom:7px;">
                </div>
            </div>

            <div id="pos-menu-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(195px, 1fr)); gap:10px;">
                <?php foreach ($menus as $m): ?>
                    <?php $posImgUrl = \App\Services\UiHelper::menuImageUrl($m['foto_url'] ?? null); ?>
                    <button type="button"
                            class="card card-hover pos-menu-item"
                            data-nama="<?= esc(strtolower($m['nama'])) ?>"
                            data-kategori="<?= esc($m['kategori']) ?>"
                            style="padding:11px 12px; text-align:left; cursor:pointer; background:var(--surface-muted); box-shadow:none; display:flex; align-items:center; gap:10px;"
                            onclick="addPosItem(<?= (int) $m['id'] ?>, '<?= esc($m['nama'], 'js') ?>', <?= (int) $m['harga'] ?>)">
                        <?php if ($posImgUrl !== null): ?>
                            <img src="<?= esc($posImgUrl) ?>" alt="<?= esc($m['nama']) ?>" style="width:44px; height:44px; border-radius:8px; object-fit:cover; border:1px solid var(--border); flex:0 0 auto;">
                        <?php endif; ?>
                        <div style="flex:1; min-width:0;">
                            <div style="font-weight:700; font-size:13.5px; line-height:1.25;"><?= esc($m['nama']) ?></div>
                            <div style="display:flex; justify-content:space-between; align-items:center; font-size:12.5px; color:var(--text-muted); margin-top:4px;">
                                <span>Rp <?= number_format($m['harga'], 0, ',', '.') ?></span>
                                <span style="font-weight:800; color:var(--accent); font-size:15px;">+</span>
                            </div>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Kanan: Keranjang Pesanan Baru -->
        <div class="card" style="padding:20px; position:sticky; top:82px;">
            <h2 style="font-size:18px; font-weight:800; margin:0 0 12px;">Ringkasan Pesanan Baru</h2>

            <form action="<?= site_url('kasir/pos/offline') ?>" method="post" id="pos-form">
                <?= csrf_field() ?>
                <input type="hidden" name="items_json" id="pos-items-json" value="[]">
                <input type="hidden" name="layanan" id="pos-layanan" value="Minum di Tempat">

                <div class="form-group">
                    <label class="form-label" for="pos-pelanggan-input">Nama Pelanggan</label>
                    <input type="text" name="pelanggan" id="pos-pelanggan-input" class="input" placeholder="Pelanggan langsung">
                </div>

                <div style="font-size:12.5px; font-weight:700; margin-bottom:6px;">Cara Menikmati</div>
                <div class="pill-group" style="margin-bottom:14px;">
                    <button type="button" class="pill pos-layanan active" onclick="setPosLayanan(this, 'Minum di Tempat')">Minum di Tempat</button>
                    <button type="button" class="pill pos-layanan" onclick="setPosLayanan(this, 'Take Away')">Take Away</button>
                </div>

                <div style="font-weight:700; font-size:13.5px; margin-bottom:8px;">Daftar Item</div>
                <div id="pos-cart-list" style="margin-bottom:12px; min-height:48px;">
                    <div style="font-size:13px; color:var(--text-muted); padding:10px 0;">Belum ada item dipilih. Klik menu di sebelah kiri.</div>
                </div>

                <div class="form-group">
                    <input type="text" name="catatan" id="pos-catatan-input" maxlength="100" class="input" placeholder="Catatan racikan · Gula normal, es sedikit">
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border); padding-top:12px; margin:12px 0 14px;">
                    <span style="color:var(--text-muted); font-weight:600;" id="pos-total-qty">Total · 0 cup</span>
                    <span style="font-size:20px; font-weight:800; color:var(--accent);" id="pos-total-rp">Rp 0</span>
                </div>

                <button type="submit" class="btn btn-primary btn-block" <?= ! $tokoBuka ? 'disabled' : '' ?>>
                    <?= $tokoBuka ? 'Buat &amp; Lanjut Pembayaran →' : 'Toko Tutup · Buka ' . esc($jamOperasional['jam_buka_label']) ?>
                </button>
                <div style="font-size:12px; color:var(--text-muted); margin-top:8px;">
                    Sekali bayar → stok resep berkurang otomatis &amp; pesanan masuk Antrean Seduh.
                </div>
            </form>
        </div>
    </div>

<?php else: ?>
    <!-- ================= VIEW 2: ANTREAN MASUK (TERPISAH & FULL-WIDTH) ================= -->
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:6px;">
        <div>
            <h1 style="font-size:24px; font-weight:800; margin:0;">Antrean Masuk</h1>
            <p style="font-size:13px; color:var(--text-muted); margin:2px 0 0;">Menampilkan maks. 5 pesanan per halaman agar ringkas. Gunakan filter tanggal atau tombol Berikutnya untuk menelusuri seluruh pesanan.</p>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <span class="badge badge-orange">Hari ini: <?= $todayOrders ?> pesanan</span>
            <span class="badge badge-gray">Hasil filter: <?= (int) $pagination['total'] ?> pesanan</span>
            <a href="<?= site_url('kasir/pos') ?>" class="btn btn-sm btn-primary">+ Buat Pesanan POS</a>
        </div>
    </div>

    <div class="card" style="padding:14px 16px; margin-bottom:14px; box-shadow:none;">
        <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; margin-bottom:10px;">
            <form action="<?= site_url('kasir/pos') ?>" method="get" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                <input type="hidden" name="view" value="antrean">
                <input type="hidden" name="kanal" value="<?= esc($kanalFilter) ?>">
                <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
                <input type="hidden" name="q" value="<?= esc($search) ?>">
                <input type="date" name="tanggal" class="input" value="<?= esc($tanggal) ?>" max="<?= esc($todayIso) ?>" style="width:160px; padding:6px 10px; font-size:13px;" onchange="this.form.submit()" aria-label="Filter tanggal pesanan">
                <a href="<?= esc($buildAntreanUrl(['tanggal' => $todayIso, 'page' => 1])) ?>" class="btn btn-sm <?= $tanggal === $todayIso ? 'btn-accent' : '' ?>">Hari Ini (<?= $todayOrders ?>)</a>
                <?php if ($tanggal !== ''): ?>
                    <a href="<?= esc($buildAntreanUrl(['tanggal' => '', 'page' => 1])) ?>" class="btn btn-sm">Semua Tanggal</a>
                <?php endif; ?>
            </form>

            <form action="<?= site_url('kasir/pos') ?>" method="get" style="min-width:240px; flex:1; max-width:340px;">
                <input type="hidden" name="view" value="antrean">
                <input type="hidden" name="kanal" value="<?= esc($kanalFilter) ?>">
                <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
                <?php if ($tanggal !== ''): ?>
                    <input type="hidden" name="tanggal" value="<?= esc($tanggal) ?>">
                <?php endif; ?>
                <div class="input-search-wrap">
                    <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
                    <input type="text" name="q" id="pos-search-input" class="input" placeholder="Cari nomor pesanan / nama pelanggan" value="<?= esc($search) ?>" style="padding-top:7px; padding-bottom:7px;">
                </div>
            </form>
        </div>

        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <div class="pill-group">
                <a href="<?= esc($buildAntreanUrl(['kanal' => 'Semua', 'page' => 1])) ?>" class="pill <?= $kanalFilter === 'Semua' ? 'active' : '' ?>">Semua</a>
                <a href="<?= esc($buildAntreanUrl(['kanal' => 'Online', 'page' => 1])) ?>" class="pill <?= $kanalFilter === 'Online' ? 'active' : '' ?>">Online · <?= esc($onlineCount) ?></a>
                <a href="<?= esc($buildAntreanUrl(['kanal' => 'Offline', 'page' => 1])) ?>" class="pill <?= $kanalFilter === 'Offline' ? 'active' : '' ?>">Offline · <?= esc($offlineCount) ?></a>
            </div>
            <div class="pill-group">
                <a href="<?= esc($buildAntreanUrl(['status' => 'Semua', 'page' => 1])) ?>" class="pill <?= $statusFilter === 'Semua' ? 'active' : '' ?>">Semua status</a>
                <a href="<?= esc($buildAntreanUrl(['status' => 'Belum Dibayar', 'page' => 1])) ?>" class="pill <?= $statusFilter === 'Belum Dibayar' ? 'active' : '' ?>">Belum Dibayar</a>
                <a href="<?= esc($buildAntreanUrl(['status' => 'Lunas', 'page' => 1])) ?>" class="pill <?= $statusFilter === 'Lunas' ? 'active' : '' ?>">Lunas</a>
            </div>
        </div>
    </div>

    <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:14px;">
        <?php if (empty($orders)): ?>
            <div class="card" style="text-align:center; color:var(--text-muted); padding:28px;">
                Tidak ada pesanan yang sesuai filter saat ini.
            </div>
        <?php else: ?>
            <?php foreach ($orders as $o): ?>
                <?php $isBatal = ($o['status_bar'] ?? '') === 'Dibatalkan'; ?>
                <a href="<?= site_url('kasir/pembayaran/' . $o['id']) ?>" class="card card-hover" style="display:block;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; gap:8px; flex-wrap:wrap;">
                        <div style="font-weight:700;">
                            <?= esc($o['nomor_pendek']) ?> · <?= esc($o['pelanggan']) ?> · <?= esc($o['kanal']) ?> · <?= esc($o['layanan']) ?> · <span style="color:var(--text-muted); font-weight:600;"><?= esc($o['metode']) ?></span>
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

    <?php if (($pagination['total'] ?? 0) > 0): ?>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
            <span style="font-size:12.5px; color:var(--text-muted);">
                Menampilkan <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong> dari <strong><?= (int) $pagination['total'] ?></strong> pesanan
                <?= $tanggal !== '' ? ' (' . esc(date('d M Y', strtotime($tanggal))) . ')' : '' ?>
            </span>
            <?php if (($pagination['totalPages'] ?? 1) > 1): ?>
                <div style="display:flex; gap:6px; align-items:center;">
                    <?php if ($pagination['page'] > 1): ?>
                        <a href="<?= esc($buildAntreanUrl(['page' => $pagination['page'] - 1])) ?>" class="btn btn-sm">← Sebelumnya</a>
                    <?php else: ?>
                        <span class="btn btn-sm" style="opacity:0.45; pointer-events:none;">← Sebelumnya</span>
                    <?php endif; ?>
                    <span style="font-size:12.5px; font-weight:700; padding:0 4px;">
                        Hal <?= (int) $pagination['page'] ?> / <?= (int) $pagination['totalPages'] ?>
                    </span>
                    <?php if ($pagination['page'] < $pagination['totalPages']): ?>
                        <a href="<?= esc($buildAntreanUrl(['page' => $pagination['page'] + 1])) ?>" class="btn btn-sm btn-primary">Berikutnya →</a>
                    <?php else: ?>
                        <span class="btn btn-sm" style="opacity:0.45; pointer-events:none;">Berikutnya →</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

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
<?php endif; ?>

<script>
let posCart = [];
let posKategoriAktif = 'SEMUA';

function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function filterPosMenu(btn, kat) {
    posKategoriAktif = kat;
    document.querySelectorAll('.pos-kat-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    applyPosMenuFilter();
}

function applyPosMenuFilter() {
    const q = (document.getElementById('pos-menu-search')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.pos-menu-item').forEach(el => {
        const nama = el.getAttribute('data-nama') || '';
        const kat = el.getAttribute('data-kategori') || '';
        const matchKat = posKategoriAktif === 'SEMUA' || kat === posKategoriAktif;
        const matchQ = q === '' || nama.includes(q);
        el.style.display = (matchKat && matchQ) ? 'flex' : 'none';
    });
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
    const listEl = document.getElementById('pos-cart-list');
    const qtyEl  = document.getElementById('pos-total-qty');
    const rpEl   = document.getElementById('pos-total-rp');
    const jsonEl = document.getElementById('pos-items-json');
    if (!listEl || !qtyEl || !rpEl || !jsonEl) return;

    if (posCart.length === 0) {
        listEl.innerHTML = '<div style="font-size:13px; color:var(--text-muted); padding:10px 0;">Belum ada item dipilih. Klik menu di sebelah kiri.</div>';
        qtyEl.textContent = 'Total · 0 cup';
        rpEl.textContent = 'Rp 0';
        jsonEl.value = '[]';
        return;
    }

    let totalQty = 0;
    let totalRp = 0;
    let html = '';
    posCart.forEach(item => {
        totalQty += item.qty;
        totalRp += item.qty * item.harga;
        html += `<div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid var(--border); font-size:13px;">
            <div>
                <div style="font-weight:700;">${escHtml(item.nama)}</div>
                <div style="font-size:12px; color:var(--text-muted);">Rp ${(item.qty * item.harga).toLocaleString('id-ID')}</div>
            </div>
            <div style="display:flex; align-items:center; gap:6px;">
                <button type="button" class="btn btn-sm" style="padding:2px 8px;" onclick="changePosQty(${item.id}, -1)">−</button>
                <span style="font-weight:700; min-width:18px; text-align:center;">${item.qty}</span>
                <button type="button" class="btn btn-sm" style="padding:2px 8px;" onclick="changePosQty(${item.id}, 1)">+</button>
            </div>
        </div>`;
    });
    listEl.innerHTML = html;
    qtyEl.textContent = 'Total · ' + totalQty + ' cup';
    rpEl.textContent = 'Rp ' + totalRp.toLocaleString('id-ID');
    jsonEl.value = JSON.stringify(posCart);
}

// Countdown live untuk pesanan belum dibayar di tab Antrean Masuk
(function () {
    const badges = Array.from(document.querySelectorAll('.js-pos-countdown'));
    if (badges.length === 0) return;
    setInterval(() => {
        let expired = false;
        badges.forEach(el => {
            let rem = parseInt(el.getAttribute('data-sisa-detik') || '0', 10);
            if (rem > 0) rem--;
            el.setAttribute('data-sisa-detik', String(rem));
            const mm = String(Math.floor(rem / 60)).padStart(2, '0');
            const ss = String(rem % 60).padStart(2, '0');
            el.textContent = 'Sisa ' + mm + ':' + ss;
            if (rem <= 180) {
                el.classList.remove('badge-orange');
                el.classList.add('badge-red');
            }
            if (rem <= 0) expired = true;
        });
        if (expired) setTimeout(() => window.location.reload(), 500);
    }, 1000);
})();
</script>
<?= $this->endSection() ?>
