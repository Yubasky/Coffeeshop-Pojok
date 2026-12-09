<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
    <div>
        <h1 style="font-size:26px; font-weight:800; margin:0;">Katalog Menu &amp; Resep Bahan</h1>
        <p style="font-size:13px; color:var(--text-muted); margin:2px 0 0;">Kelola daftar menu, foto produk, harga, dan takaran bahan baku per porsi.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" onclick="openAddMenuModal()">+ Tambah Menu Baru</button>
</div>

<!-- Filter & Search -->
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
    <div class="pill-group">
        <a href="<?= site_url('owner/menu?kategori=SEMUA&q=' . urlencode($search)) ?>" class="pill <?= $kategori === 'SEMUA' ? 'active' : '' ?>">Semua (<?= esc($totalAllMenus ?? count($menus)) ?>)</a>
        <a href="<?= site_url('owner/menu?kategori=KOPI&q=' . urlencode($search)) ?>" class="pill <?= $kategori === 'KOPI' ? 'active' : '' ?>">Kopi</a>
        <a href="<?= site_url('owner/menu?kategori=NON_KOPI&q=' . urlencode($search)) ?>" class="pill <?= $kategori === 'NON_KOPI' ? 'active' : '' ?>">Non-Kopi</a>
    </div>
    <form action="<?= site_url('owner/menu') ?>" method="get" style="min-width:260px;">
        <input type="hidden" name="kategori" value="<?= esc($kategori) ?>">
        <div class="input-search-wrap">
            <span class="input-search-icon"><?= \App\Services\UiHelper::iconSvg('search') ?></span>
            <input type="text" name="q" class="input" placeholder="Cari nama menu…" value="<?= esc($search) ?>">
        </div>
    </form>
</div>

<?php
$modalPayload = [];
foreach ($menus as $m) {
    $mId             = (int) $m['id'];
    $resepItems      = $resepByMenu[$mId] ?? [];
    $currentImgUrl   = \App\Services\UiHelper::menuImageUrl($m['foto_url'] ?? null);
    $modalPayload[$mId] = [
        'id'            => $mId,
        'nama'          => (string) $m['nama'],
        'kategori'      => (string) $m['kategori'],
        'harga'         => (int) $m['harga'],
        'deskripsi'     => (string) ($m['deskripsi'] ?? ''),
        'imgUrl'        => $currentImgUrl,
        'updateUrl'     => site_url('owner/menu/' . $mId . '/update'),
        'deleteUrl'     => site_url('owner/menu/' . $mId . '/hapus'),
        'addResepUrl'   => site_url('owner/menu/' . $mId . '/resep/tambah'),
        'resep'         => array_map(static function (array $r) use ($mId): array {
            return [
                'id'        => (int) $r['resep_menu_id'],
                'nama'      => (string) $r['nama_bahan'],
                'satuan'    => (string) $r['satuan'],
                'jumlah'    => (float) $r['jumlah_dibutuhkan'],
                'updateUrl' => site_url('owner/menu/' . $mId . '/resep/' . (int) $r['resep_menu_id'] . '/update'),
                'deleteUrl' => site_url('owner/menu/' . $mId . '/resep/' . (int) $r['resep_menu_id'] . '/hapus'),
            ];
        }, $resepItems),
    ];
}
$bahanPayload = array_map(static function (array $b): array {
    return [
        'id'     => (int) $b['bahan_baku_id'],
        'nama'   => (string) $b['nama'],
        'satuan' => (string) $b['satuan'],
    ];
}, $daftarBahan ?? []);
?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nama Menu</th>
                <th>Kategori</th>
                <th>Komposisi Resep</th>
                <th>Harga</th>
                <th>Status</th>
                <th style="text-align:center; width:72px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($menus)): ?>
                <tr>
                    <td colspan="6" style="text-align:center; color:var(--text-muted); padding:28px;">
                        Tidak ada menu yang cocok dengan filter saat ini.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($menus as $m): ?>
                    <?php
                    $menuId    = (int) $m['id'];
                    $resepList = $resepByMenu[$menuId] ?? [];
                    ?>
                    <tr id="resep-<?= $menuId ?>">
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div style="width:46px; height:46px; border-radius:10px; overflow:hidden; border:1px solid var(--border); background:var(--surface-muted); flex:0 0 auto; display:flex; align-items:center; justify-content:center;">
                                    <?= \App\Services\UiHelper::menuThumbHtml($m) ?>
                                </div>
                                <div>
                                    <div style="font-weight:700;"><?= esc($m['nama']) ?></div>
                                    <?php if (! empty($m['deskripsi'])): ?>
                                        <div style="font-size:12px; font-weight:400; color:var(--text-muted);"><?= esc($m['deskripsi']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-gray"><?= esc($m['kategori']) ?></span></td>
                        <td>
                            <?php if (empty($resepList)): ?>
                                <span style="font-size:12.5px; color:var(--amber-text, #b45309);">Belum ada resep</span>
                            <?php else: ?>
                                <div style="font-size:12.5px; color:var(--text-muted); line-height:1.55;">
                                    <?php foreach ($resepList as $r): ?>
                                        <?php $bahanKurang = (float) ($r['stok_terkini'] ?? 0) < (float) ($r['jumlah_dibutuhkan'] ?? 0); ?>
                                        <div>
                                            • <strong style="color:var(--text);"><?= esc($r['nama_bahan']) ?></strong>:
                                            <?= esc(rtrim(rtrim(number_format((float) $r['jumlah_dibutuhkan'], 2, '.', ''), '0'), '.')) ?> <?= esc($r['satuan']) ?>
                                            <?php if ($bahanKurang): ?>
                                                <span class="badge badge-red" style="font-size:10.5px; padding:1px 6px; margin-left:4px;">Stok kurang</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:700; white-space:nowrap;">
                            Rp <?= number_format((int) $m['harga'], 0, ',', '.') ?>
                        </td>
                        <td>
                            <form action="<?= site_url('owner/menu/' . $menuId . '/toggle') ?>" method="post" class="switch-wrap">
                                <?= csrf_field() ?>
                                <label class="switch" title="<?= $m['aktif'] ? 'Aktif — klik untuk menonaktifkan' : 'Nonaktif — klik untuk mengaktifkan' ?>">
                                    <input type="checkbox" <?= $m['aktif'] ? 'checked' : '' ?> aria-label="Toggle status <?= esc($m['nama']) ?>" onchange="this.form.submit()">
                                    <span class="switch-slider"></span>
                                </label>
                                <span style="font-size:12px; font-weight:600; color:<?= $m['aktif'] ? 'var(--green-text)' : ((! ($m['stok_tersedia'] ?? true)) ? 'var(--red-text)' : 'var(--text-muted)') ?>;">
                                    <?= $m['aktif'] ? 'Aktif' : ((! ($m['stok_tersedia'] ?? true)) ? 'Nonaktif (Stok Habis)' : 'Nonaktif') ?>
                                </span>
                            </form>
                        </td>
                        <td style="text-align:center;">
                            <button type="button" class="btn-icon" title="Edit Menu &amp; Resep" aria-label="Edit Menu &amp; Resep <?= esc($m['nama']) ?>" onclick="openEditMenuModal(<?= $menuId ?>)">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?= view('partials/pagination', [
    'pagination' => $pagination ?? null,
    'basePath'   => 'owner/menu',
    'query'      => [
        'kategori' => $kategori !== 'SEMUA' ? $kategori : '',
        'q'        => $search,
    ],
]) ?>

<!-- Modal Minimalis Tambah Menu Baru -->
<div id="menu-add-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-add-menu-title" onclick="if (event.target === this) closeAddMenuModal()">
    <div class="modal-dialog modal-dialog-minimal" style="max-width:560px;">
        <div class="modal-header" style="padding-bottom:12px;">
            <div class="modal-title-row" style="margin-bottom:0;">
                <div>
                    <h2 id="modal-add-menu-title" style="margin:0; font-size:18px; font-weight:800;">Tambah Menu Baru</h2>
                    <div style="font-size:12.5px; color:var(--text-muted); margin-top:2px;">Lengkapi detail menu dan komposisi resep bahan baku per porsi.</div>
                </div>
                <button type="button" class="modal-close" aria-label="Tutup modal" onclick="closeAddMenuModal()">&times;</button>
            </div>
        </div>

        <div class="modal-body">
            <form id="form-tambah-menu" action="<?= site_url('owner/menu/tambah') ?>" method="post" enctype="multipart/form-data" class="minimal-form-grid">
                <?= csrf_field() ?>

                <div>
                    <label class="form-label" for="add-menu-nama">Nama Menu</label>
                    <input type="text" id="add-menu-nama" name="nama" class="input" placeholder="Mis. Kopi Susu Gading" required>
                </div>

                <div class="minimal-form-row-2">
                    <div>
                        <label class="form-label" for="add-menu-kategori">Kategori</label>
                        <select id="add-menu-kategori" name="kategori" class="input">
                            <option value="KOPI">Kopi</option>
                            <option value="NON_KOPI">Non-Kopi</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="add-menu-harga">Harga (Rp)</label>
                        <input type="number" id="add-menu-harga" name="harga" class="input" placeholder="18000" min="1000" step="500" required>
                    </div>
                </div>

                <div>
                    <label class="form-label" for="add-menu-deskripsi">Deskripsi Singkat <span style="font-weight:400;">(Opsional)</span></label>
                    <textarea id="add-menu-deskripsi" name="deskripsi" class="input" rows="2" placeholder="Penjelasan singkat rasa atau racikan menu" style="resize:vertical;"></textarea>
                </div>

                <div>
                    <label class="form-label" for="add-menu-gambar">Foto Menu <span style="font-weight:400;">(Opsional)</span></label>
                    <div class="minimal-upload-box">
                        <div class="minimal-upload-thumb" id="add-menu-thumb">
                            <svg id="add-menu-thumb-placeholder" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="3"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="m21 15-5-5L5 21"/>
                            </svg>
                            <img id="preview-tambah-menu" src="" alt="Preview" style="display:none;">
                        </div>
                        <div class="minimal-upload-meta">
                            <div id="add-menu-filename" class="minimal-upload-filename">Belum ada foto dipilih</div>
                            <div class="minimal-upload-hint">JPG, PNG, WEBP, GIF · Maks. 5 MB</div>
                        </div>
                        <div class="minimal-upload-actions">
                            <input type="file" id="add-menu-gambar" name="gambar" accept="image/jpeg,image/png,image/webp,image/gif" hidden onchange="handleAddMenuImage(this)">
                            <button type="button" class="btn btn-sm" onclick="document.getElementById('add-menu-gambar').click()">Pilih Foto</button>
                            <button type="button" id="add-menu-clear-img" class="btn btn-sm btn-danger-soft" style="display:none;" onclick="clearAddMenuImage()" aria-label="Hapus foto">&times;</button>
                        </div>
                    </div>
                </div>

                <div style="border-top:1px solid var(--border); padding-top:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px;">
                        <div>
                            <label class="form-label" style="margin-bottom:0;">Komposisi Resep <span style="font-weight:400;">(Opsional)</span></label>
                            <div style="font-size:11.5px; color:var(--text-muted);">Takaran bahan baku per 1 porsi menu untuk pemotongan stok otomatis.</div>
                        </div>
                        <button type="button" class="btn btn-sm" id="btn-add-menu-resep-row" onclick="addNewMenuResepRow()">+ Tambah Bahan</button>
                    </div>
                    <div id="add-menu-resep-rows" style="display:grid; gap:8px; margin-top:8px;"></div>
                </div>
            </form>
        </div>

        <div class="modal-footer" style="justify-content:flex-end;">
            <button type="button" class="btn" onclick="closeAddMenuModal()">Batal</button>
            <button type="submit" form="form-tambah-menu" class="btn btn-primary">Simpan Menu</button>
        </div>
    </div>
</div>

<!-- Modal Edit Menu & Komposisi Resep -->
<div id="menu-edit-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-menu-title" onclick="if (event.target === this) closeEditMenuModal()">
    <div class="modal-dialog">
        <div class="modal-header">
            <div class="modal-title-row">
                <h2 id="modal-menu-title" style="margin:0; font-size:18px; font-weight:800;">Edit Menu</h2>
                <button type="button" class="modal-close" aria-label="Tutup modal" onclick="closeEditMenuModal()">&times;</button>
            </div>
            <div class="modal-tabs" role="tablist">
                <button type="button" id="tab-btn-detail" class="modal-tab active" role="tab" aria-selected="true" onclick="switchEditModalTab('detail')">Detail Menu</button>
                <button type="button" id="tab-btn-resep" class="modal-tab" role="tab" aria-selected="false" onclick="switchEditModalTab('resep')">Komposisi Resep (<span id="tab-resep-count">0</span>)</button>
            </div>
        </div>

        <div class="modal-body">
            <!-- Tab 1: Detail Menu -->
            <div id="tab-panel-detail">
                <form id="edit-menu-detail-form" method="post" enctype="multipart/form-data" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px;">
                    <?= csrf_field() ?>
                    <div>
                        <label class="form-label" for="edit-menu-nama">Nama Menu</label>
                        <input type="text" id="edit-menu-nama" name="nama" class="input" required>
                    </div>
                    <div>
                        <label class="form-label" for="edit-menu-kategori">Kategori</label>
                        <select id="edit-menu-kategori" name="kategori" class="input">
                            <option value="KOPI">Kopi</option>
                            <option value="NON_KOPI">Non-Kopi</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="edit-menu-harga">Harga (Rp)</label>
                        <input type="number" id="edit-menu-harga" name="harga" min="1" class="input" required>
                    </div>
                    <div>
                        <label class="form-label" for="edit-menu-deskripsi">Deskripsi Singkat</label>
                        <input type="text" id="edit-menu-deskripsi" name="deskripsi" class="input" placeholder="Opsional: penjelasan racikan">
                    </div>
                    <div style="grid-column:1 / -1;">
                        <label class="form-label" for="edit-menu-gambar">Foto Menu</label>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <img id="preview-edit-menu-modal" src="" alt="Preview Menu" style="display:none; width:56px; height:56px; border-radius:10px; object-fit:cover; border:1px solid var(--border); flex:0 0 auto;">
                            <input type="file" id="edit-menu-gambar" name="gambar" class="input" accept="image/jpeg,image/png,image/webp,image/gif" style="flex:1; min-width:220px; padding:7px 10px;" onchange="previewMenuImage(this, 'preview-edit-menu-modal')">
                        </div>
                        <div style="font-size:11.5px; color:var(--text-muted); margin-top:4px;">JPG, PNG, WEBP, GIF · Maks. 5 MB</div>
                        <label id="edit-menu-hapus-gambar-wrap" style="display:none; align-items:center; gap:6px; font-size:12.5px; color:var(--red-text); margin-top:8px; cursor:pointer;">
                            <input type="checkbox" id="edit-menu-hapus-gambar" name="hapus_gambar" value="1">
                            Hapus gambar saat ini
                        </label>
                    </div>
                </form>
            </div>

            <!-- Tab 2: Komposisi Resep -->
            <div id="tab-panel-resep" style="display:none;">
                <div id="modal-resep-content"></div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-danger-soft" onclick="openDeleteMenuModal()">Hapus Menu</button>
            <div style="display:flex; gap:8px; align-items:center;">
                <button type="button" class="btn" id="edit-menu-cancel-btn" onclick="closeEditMenuModal()">Batal</button>
                <button type="submit" form="edit-menu-detail-form" id="edit-menu-save-btn" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Peringatan Konfirmasi Hapus Menu -->
<div id="menu-delete-modal" class="modal-backdrop" role="alertdialog" aria-modal="true" aria-labelledby="modal-delete-menu-title" onclick="if (event.target === this) closeDeleteMenuModal()">
    <div class="modal-dialog modal-dialog-minimal">
        <div class="modal-header" style="padding-bottom:12px;">
            <div class="modal-title-row" style="margin-bottom:0;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="width:36px; height:36px; border-radius:10px; background:var(--red-bg); color:var(--red-text); display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="modal-delete-menu-title" style="margin:0; font-size:17px; font-weight:800;">Peringatan Hapus Menu</h2>
                        <div style="font-size:12.5px; color:var(--text-muted); margin-top:2px;">Tindakan ini bersifat permanen dan tidak dapat dibatalkan.</div>
                    </div>
                </div>
                <button type="button" class="modal-close" aria-label="Tutup peringatan" onclick="closeDeleteMenuModal()">&times;</button>
            </div>
        </div>

        <div class="modal-body" style="display:grid; gap:12px;">
            <div style="font-size:13.5px; color:var(--text);">
                Apakah Anda yakin ingin menghapus menu <strong id="delete-menu-nama">-</strong> dari katalog?
            </div>
            <div id="delete-menu-warning-box" class="alert alert-error" style="margin:0; font-size:12.5px; line-height:1.55;">
                Menu ini akan dihapus secara permanen beserta komposisi resepnya.
            </div>
        </div>

        <div class="modal-footer" style="justify-content:flex-end;">
            <button type="button" class="btn" onclick="closeDeleteMenuModal()">Batal</button>
            <form id="delete-menu-form" method="post" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger">Ya, Hapus Permanen</button>
            </form>
        </div>
    </div>
</div>

<script>
const MENUS_MODAL_DATA = <?= json_encode($modalPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const DAFTAR_BAHAN_DATA = <?= json_encode($bahanPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const CSRF_NAME = <?= json_encode(csrf_token()) ?>;
const CSRF_HASH = <?= json_encode(csrf_hash()) ?>;

let activeEditMenuId = null;
let activeEditMenuName = '';

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function csrfInputHtml() {
    return '<input type="hidden" name="' + escHtml(CSRF_NAME) + '" value="' + escHtml(CSRF_HASH) + '">';
}

function openAddMenuModal() {
    const modal = document.getElementById('menu-add-modal');
    if (!modal) return;
    initAddMenuResepRows();
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    setTimeout(function () {
        document.getElementById('add-menu-nama')?.focus();
    }, 40);
}

function initAddMenuResepRows() {
    const container = document.getElementById('add-menu-resep-rows');
    const addBtn = document.getElementById('btn-add-menu-resep-row');
    if (!container) return;

    if (!DAFTAR_BAHAN_DATA || DAFTAR_BAHAN_DATA.length === 0) {
        container.innerHTML = '<div style="font-size:12.5px; color:var(--text-muted); padding:10px 12px; background:var(--surface-subtle); border:1px solid var(--border); border-radius:var(--radius-md);">Belum ada data bahan baku. Tambahkan bahan di halaman <strong>Stok Bahan Baku</strong> terlebih dahulu jika ingin mengisi resep.</div>';
        if (addBtn) addBtn.style.display = 'none';
        return;
    }

    if (addBtn) addBtn.style.display = 'inline-flex';
    if (container.querySelectorAll('.add-resep-row').length === 0) {
        container.innerHTML = '';
        addNewMenuResepRow();
    }
}

function addNewMenuResepRow() {
    const container = document.getElementById('add-menu-resep-rows');
    if (!container || !DAFTAR_BAHAN_DATA || DAFTAR_BAHAN_DATA.length === 0) return;

    const row = document.createElement('div');
    row.className = 'add-resep-row';
    row.style.cssText = 'display:flex; gap:8px; align-items:center; flex-wrap:wrap;';

    let optionsHtml = '<option value="">— Pilih bahan baku —</option>';
    DAFTAR_BAHAN_DATA.forEach(function (b) {
        optionsHtml += '<option value="' + escHtml(b.id) + '">' + escHtml(b.nama) + ' (' + escHtml(b.satuan) + ')</option>';
    });

    row.innerHTML = '<select name="resep_bahan_id[]" class="input" style="flex:1; min-width:200px; padding:7px 10px;" onchange="syncAddResepRowValidity(this)">'
        + optionsHtml
        + '</select>'
        + '<input type="number" name="resep_jumlah[]" step="0.01" min="0.01" class="input" style="width:115px; padding:7px 10px;" placeholder="Takaran" oninput="syncAddResepRowValidity(this)">'
        + '<button type="button" class="btn-icon-danger" style="width:32px; height:32px; border-radius:var(--radius-sm);" title="Hapus baris bahan" aria-label="Hapus baris bahan" onclick="removeAddMenuResepRow(this)">&times;</button>';

    container.appendChild(row);
}

function syncAddResepRowValidity(el) {
    const row = el.closest('.add-resep-row');
    if (!row) return;
    const select = row.querySelector('select[name="resep_bahan_id[]"]');
    const input = row.querySelector('input[name="resep_jumlah[]"]');
    if (!select || !input) return;

    const hasBahan = select.value !== '';
    const hasJumlah = input.value !== '';
    select.required = hasJumlah;
    input.required = hasBahan;
}

function removeAddMenuResepRow(btn) {
    const row = btn.closest('.add-resep-row');
    if (row) row.remove();
}

function closeAddMenuModal() {
    const modal = document.getElementById('menu-add-modal');
    if (!modal) return;
    modal.classList.remove('open');
    document.body.style.overflow = '';
}

function handleAddMenuImage(input) {
    const file = input.files && input.files[0];
    const preview = document.getElementById('preview-tambah-menu');
    const placeholder = document.getElementById('add-menu-thumb-placeholder');
    const filenameEl = document.getElementById('add-menu-filename');
    const clearBtn = document.getElementById('add-menu-clear-img');
    if (!file) {
        clearAddMenuImage();
        return;
    }
    filenameEl.textContent = file.name;
    clearBtn.style.display = 'inline-flex';
    const reader = new FileReader();
    reader.onload = function (e) {
        preview.src = e.target.result;
        preview.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
    };
    reader.readAsDataURL(file);
}

function clearAddMenuImage() {
    const input = document.getElementById('add-menu-gambar');
    const preview = document.getElementById('preview-tambah-menu');
    const placeholder = document.getElementById('add-menu-thumb-placeholder');
    const filenameEl = document.getElementById('add-menu-filename');
    const clearBtn = document.getElementById('add-menu-clear-img');
    if (input) input.value = '';
    if (preview) {
        preview.src = '';
        preview.style.display = 'none';
    }
    if (placeholder) placeholder.style.display = 'block';
    if (filenameEl) filenameEl.textContent = 'Belum ada foto dipilih';
    if (clearBtn) clearBtn.style.display = 'none';
}

function previewMenuImage(input, previewId) {
    const img = document.getElementById(previewId);
    if (!img || !input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        img.src = e.target.result;
        img.style.display = 'block';
    };
    reader.readAsDataURL(input.files[0]);
}

function openEditMenuModal(menuId, initialTab = 'detail') {
    const menu = MENUS_MODAL_DATA[menuId];
    if (!menu) return;

    activeEditMenuId = menuId;
    activeEditMenuName = menu.nama;
    document.getElementById('modal-menu-title').textContent = 'Edit Menu: ' + menu.nama;
    document.getElementById('tab-resep-count').textContent = String((menu.resep || []).length);

    const detailForm = document.getElementById('edit-menu-detail-form');
    detailForm.action = menu.updateUrl;
    document.getElementById('edit-menu-nama').value = menu.nama;
    document.getElementById('edit-menu-kategori').value = menu.kategori;
    document.getElementById('edit-menu-harga').value = menu.harga;
    document.getElementById('edit-menu-deskripsi').value = menu.deskripsi || '';

    const fileInput = document.getElementById('edit-menu-gambar');
    fileInput.value = '';
    const previewImg = document.getElementById('preview-edit-menu-modal');
    const hapusWrap = document.getElementById('edit-menu-hapus-gambar-wrap');
    const hapusCheck = document.getElementById('edit-menu-hapus-gambar');
    hapusCheck.checked = false;

    if (menu.imgUrl) {
        previewImg.src = menu.imgUrl;
        previewImg.style.display = 'block';
        hapusWrap.style.display = 'inline-flex';
    } else {
        previewImg.src = '';
        previewImg.style.display = 'none';
        hapusWrap.style.display = 'none';
    }

    renderModalResepTab(menu);
    switchEditModalTab(initialTab);

    document.getElementById('menu-edit-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeEditMenuModal() {
    document.getElementById('menu-edit-modal').classList.remove('open');
    document.body.style.overflow = '';
}

function switchEditModalTab(tab) {
    const isDetail = tab !== 'resep';
    document.getElementById('tab-panel-detail').style.display = isDetail ? 'block' : 'none';
    document.getElementById('tab-panel-resep').style.display = isDetail ? 'none' : 'block';
    document.getElementById('tab-btn-detail').classList.toggle('active', isDetail);
    document.getElementById('tab-btn-resep').classList.toggle('active', !isDetail);
    document.getElementById('tab-btn-detail').setAttribute('aria-selected', isDetail ? 'true' : 'false');
    document.getElementById('tab-btn-resep').setAttribute('aria-selected', isDetail ? 'false' : 'true');

    document.getElementById('edit-menu-save-btn').style.display = isDetail ? 'inline-flex' : 'none';
    document.getElementById('edit-menu-cancel-btn').textContent = isDetail ? 'Batal' : 'Tutup';
}

function renderModalResepTab(menu) {
    const container = document.getElementById('modal-resep-content');
    if (!DAFTAR_BAHAN_DATA || DAFTAR_BAHAN_DATA.length === 0) {
        container.innerHTML = '<div class="alert alert-amber" style="margin:0;">Data bahan baku belum tersedia. Tambahkan bahan baku terlebih dahulu untuk mengatur komposisi resep.</div>';
        return;
    }

    let html = '';
    if (menu.resep && menu.resep.length > 0) {
        html += '<div style="display:flex; flex-direction:column; gap:8px; margin-bottom:16px;">';
        menu.resep.forEach(function (r) {
            html += '<div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; padding:8px 10px; border:1px solid var(--border); border-radius:var(--radius-md); background:var(--surface-subtle);">'
                + '<span style="font-size:13px; font-weight:700; min-width:170px;">' + escHtml(r.nama) + ' <span style="font-weight:500; color:var(--text-muted);">(' + escHtml(r.satuan) + ')</span></span>'
                + '<div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">'
                + '<form action="' + escHtml(r.updateUrl) + '" method="post" style="display:flex; gap:6px; align-items:center;">'
                + csrfInputHtml()
                + '<input type="number" step="0.01" min="0.01" name="jumlah_dibutuhkan" value="' + escHtml(r.jumlah) + '" class="input" style="width:92px; padding:5px 8px;" required>'
                + '<button type="submit" class="btn btn-sm">Simpan Takaran</button>'
                + '</form>'
                + '<form action="' + escHtml(r.deleteUrl) + '" method="post">'
                + csrfInputHtml()
                + '<button type="submit" class="btn btn-sm btn-danger-soft">Hapus</button>'
                + '</form>'
                + '</div>'
                + '</div>';
        });
        html += '</div>';
    } else {
        html += '<div style="font-size:13px; color:var(--text-muted); margin-bottom:14px;">Belum ada bahan baku pada resep menu ini. Tambahkan bahan di bawah.</div>';
    }

    let optionsHtml = '<option value="">— Tambah bahan baku ke resep —</option>';
    DAFTAR_BAHAN_DATA.forEach(function (b) {
        optionsHtml += '<option value="' + escHtml(b.id) + '">' + escHtml(b.nama) + ' (' + escHtml(b.satuan) + ')</option>';
    });

    html += '<div style="border-top:1px solid var(--border); padding-top:14px;">'
        + '<div style="font-size:13px; font-weight:700; margin-bottom:8px;">Tambah Bahan Baru ke Resep</div>'
        + '<form action="' + escHtml(menu.addResepUrl) + '" method="post" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">'
        + csrfInputHtml()
        + '<select name="bahan_baku_id" class="input" style="flex:1; min-width:200px; padding:7px 10px;" required>' + optionsHtml + '</select>'
        + '<input type="number" step="0.01" min="0.01" name="jumlah_dibutuhkan" class="input" style="width:115px; padding:7px 10px;" placeholder="Takaran" required>'
        + '<button type="submit" class="btn btn-sm btn-primary">+ Tambah Bahan</button>'
        + '</form>'
        + '</div>';

    container.innerHTML = html;
}

function openDeleteMenuModal() {
    const menu = activeEditMenuId !== null ? MENUS_MODAL_DATA[activeEditMenuId] : null;
    const modal = document.getElementById('menu-delete-modal');
    if (!menu || !modal) return;

    closeEditMenuModal();

    document.getElementById('delete-menu-nama').textContent = menu.nama;
    document.getElementById('delete-menu-form').action = menu.deleteUrl;

    const resepCount = (menu.resep || []).length;
    const warnItems = [];
    if (resepCount > 0) {
        warnItems.push('Komposisi resep menu ini (<strong>' + resepCount + ' bahan baku</strong>) akan ikut terhapus secara permanen.');
    } else {
        warnItems.push('Data menu ini akan dihapus secara permanen dari katalog dan tidak dapat dikembalikan.');
    }
    warnItems.push('Jika menu ini sudah pernah tercatat pada riwayat pesanan, penghapusan akan ditolak otomatis oleh sistem (gunakan tombol Nonaktifkan).');

    document.getElementById('delete-menu-warning-box').innerHTML = '<strong>Perhatian sebelum menghapus:</strong><ul style="margin:6px 0 0; padding-left:18px;">'
        + warnItems.map(function (w) { return '<li>' + w + '</li>'; }).join('')
        + '</ul>';

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeDeleteMenuModal() {
    const modal = document.getElementById('menu-delete-modal');
    if (!modal) return;
    modal.classList.remove('open');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeDeleteMenuModal();
        closeAddMenuModal();
        closeEditMenuModal();
    }
});

(function () {
    const params = new URLSearchParams(window.location.search);
    const editId = parseInt(params.get('edit') || '0', 10);
    const tab = params.get('tab') || 'detail';
    if (editId > 0 && MENUS_MODAL_DATA[editId]) {
        openEditMenuModal(editId, tab);
    }
})();
</script>
<?= $this->endSection() ?>
