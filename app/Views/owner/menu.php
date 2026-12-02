<?= $this->extend('layouts/owner') ?>

<?= $this->section('content') ?>
<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
    <div>
        <h1 style="font-size:26px; font-weight:800; margin:0;">Katalog Menu &amp; Resep Bahan</h1>
        <p style="font-size:13px; color:var(--text-muted); margin:2px 0 0;">Kelola katalog menu, gambar menu (<code>Gambar_Menu</code>), dan takaran bahan baku per porsi pada tabel <code>resep_menu</code> (FR-14, FR-15, FR-23).</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('form-tambah-menu').style.display='block'">+ Tambah Menu Baru</button>
</div>

<!-- Form Tambah Menu -->
<div id="form-tambah-menu" class="card" style="display:none; margin-bottom:16px;">
    <h3 style="margin:0 0 12px; font-size:16px; font-weight:800;">Tambah Menu Baru</h3>
    <form action="<?= site_url('owner/menu/tambah') ?>" method="post" enctype="multipart/form-data" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; align-items:end;">
        <?= csrf_field() ?>
        <div>
            <label class="form-label">Nama Menu</label>
            <input type="text" name="nama" class="input" placeholder="Contoh: Kopi Susu Gading" required>
        </div>
        <div>
            <label class="form-label">Kategori</label>
            <select name="kategori" class="input">
                <option value="KOPI">Kopi</option>
                <option value="NON_KOPI">Non-Kopi</option>
            </select>
        </div>
        <div>
            <label class="form-label">Harga (Rp)</label>
            <input type="number" name="harga" class="input" placeholder="18000" min="1000" required>
        </div>
        <div>
            <label class="form-label">Deskripsi Singkat</label>
            <input type="text" name="deskripsi" class="input" placeholder="Opsional: penjelasan racikan menu">
        </div>
        <div>
            <label class="form-label">Gambar Menu (Opsional)</label>
            <div style="display:flex; align-items:center; gap:10px;">
                <img id="preview-tambah-menu" src="" alt="Preview" style="display:none; width:44px; height:44px; border-radius:8px; object-fit:cover; border:1px solid var(--border); flex:0 0 auto;">
                <input type="file" name="gambar" class="input" accept="image/jpeg,image/png,image/webp,image/gif" style="padding:7px 10px;" onchange="previewMenuImage(this, 'preview-tambah-menu')">
            </div>
            <div style="font-size:11.5px; color:var(--text-muted); margin-top:4px;">JPG, PNG, WEBP, GIF · Maks 5 MB · Tersimpan di <code>Gambar_Menu</code></div>
        </div>
        <div style="display:flex; gap:6px;">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn" onclick="document.getElementById('form-tambah-menu').style.display='none'">Batal</button>
        </div>
    </form>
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

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nama Menu</th>
                <th>Kategori</th>
                <th>Komposisi Resep (<code>resep_menu</code>)</th>
                <th>Harga</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($menus as $m): ?>
                <?php
                $menuId        = (int) $m['id'];
                $resepList     = $resepByMenu[$menuId] ?? [];
                $currentImgUrl = \App\Services\UiHelper::menuImageUrl($m['foto_url'] ?? null);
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
                            <div style="font-size:12.5px; color:var(--text-muted); line-height:1.5;">
                                <?php foreach ($resepList as $r): ?>
                                    <div>
                                        • <strong style="color:var(--text);"><?= esc($r['nama_bahan']) ?></strong>:
                                        <?= esc(rtrim(rtrim(number_format((float) $r['jumlah_dibutuhkan'], 2, '.', ''), '0'), '.')) ?> <?= esc($r['satuan']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (! empty($daftarBahan)): ?>
                            <button type="button" class="btn btn-sm" style="margin-top:6px; font-size:12px;" onclick="toggleResepEditor(<?= $menuId ?>)">
                                Kelola Resep (<?= count($resepList) ?>)
                            </button>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form action="<?= site_url('owner/menu/' . $menuId . '/update') ?>" method="post" style="display:flex; gap:6px; align-items:center;">
                            <?= csrf_field() ?>
                            <input type="number" name="harga" value="<?= esc($m['harga']) ?>" min="1" class="input" style="width:105px; padding:6px 10px;">
                            <button type="submit" class="btn btn-sm">Ubah</button>
                        </form>
                    </td>
                    <td>
                        <span class="badge <?= $m['aktif'] ? 'badge-green' : 'badge-red' ?>">
                            <?= $m['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                            <button type="button" class="btn btn-sm" onclick="toggleEditMenu(<?= $menuId ?>)">Edit Menu</button>
                            <form action="<?= site_url('owner/menu/' . $menuId . '/toggle') ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm">
                                    <?= $m['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

                <!-- Panel Edit & Hapus Menu -->
                <tr id="edit-menu-<?= $menuId ?>" style="display:none; background:var(--surface-subtle);">
                    <td colspan="6" style="padding:14px 16px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                            <div style="font-weight:800; font-size:14px;">Edit Menu: <?= esc($m['nama']) ?></div>
                            <form action="<?= site_url('owner/menu/' . $menuId . '/hapus') ?>" method="post" onsubmit="return confirm('Yakin ingin menghapus menu &quot;<?= esc($m['nama'], 'js') ?>&quot;?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-danger-soft">Hapus Menu</button>
                            </form>
                        </div>
                        <form action="<?= site_url('owner/menu/' . $menuId . '/update') ?>" method="post" enctype="multipart/form-data" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(185px, 1fr)); gap:12px; align-items:end;">
                            <?= csrf_field() ?>
                            <div>
                                <label class="form-label">Nama Menu</label>
                                <input type="text" name="nama" value="<?= esc($m['nama']) ?>" class="input" required>
                            </div>
                            <div>
                                <label class="form-label">Kategori</label>
                                <select name="kategori" class="input">
                                    <option value="KOPI" <?= $m['kategori'] === 'KOPI' ? 'selected' : '' ?>>Kopi</option>
                                    <option value="NON_KOPI" <?= $m['kategori'] === 'NON_KOPI' ? 'selected' : '' ?>>Non-Kopi</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Harga (Rp)</label>
                                <input type="number" name="harga" value="<?= esc($m['harga']) ?>" min="1" class="input" required>
                            </div>
                            <div>
                                <label class="form-label">Deskripsi Singkat</label>
                                <input type="text" name="deskripsi" value="<?= esc($m['deskripsi'] ?? '') ?>" class="input" placeholder="Opsional: penjelasan racikan">
                            </div>
                            <div style="grid-column:span 2;">
                                <label class="form-label">Gambar Menu (Simpan ke <code>Gambar_Menu</code>)</label>
                                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                    <img id="preview-edit-menu-<?= $menuId ?>" src="<?= $currentImgUrl !== null ? esc($currentImgUrl) : '' ?>" alt="<?= esc($m['nama']) ?>" style="<?= $currentImgUrl !== null ? 'display:block;' : 'display:none;' ?> width:48px; height:48px; border-radius:8px; object-fit:cover; border:1px solid var(--border); flex:0 0 auto;">
                                    <input type="file" name="gambar" class="input" accept="image/jpeg,image/png,image/webp,image/gif" style="flex:1; min-width:200px; padding:7px 10px;" onchange="previewMenuImage(this, 'preview-edit-menu-<?= $menuId ?>')">
                                </div>
                                <?php if ($currentImgUrl !== null): ?>
                                    <label style="display:inline-flex; align-items:center; gap:6px; font-size:12px; color:var(--red-text); margin-top:6px; cursor:pointer;">
                                        <input type="checkbox" name="hapus_gambar" value="1">
                                        Hapus gambar saat ini
                                    </label>
                                <?php endif; ?>
                            </div>
                            <div style="display:flex; gap:6px;">
                                <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan</button>
                                <button type="button" class="btn btn-sm" onclick="toggleEditMenu(<?= $menuId ?>)">Batal</button>
                            </div>
                        </form>
                    </td>
                </tr>

                <?php if (! empty($daftarBahan)): ?>
                    <tr id="resep-editor-<?= $menuId ?>" style="display:none; background:var(--surface-subtle);">
                        <td colspan="6" style="padding:14px 16px;">
                            <div style="font-weight:700; font-size:13.5px; margin-bottom:10px;">
                                Atur Resep Per Porsi: <?= esc($m['nama']) ?>
                            </div>
                            <?php if (! empty($resepList)): ?>
                                <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:12px;">
                                    <?php foreach ($resepList as $r): ?>
                                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                            <span style="min-width:220px; font-size:13px; font-weight:600;"><?= esc($r['nama_bahan']) ?> (<?= esc($r['satuan']) ?>)</span>
                                            <form action="<?= site_url('owner/menu/' . $menuId . '/resep/' . $r['resep_menu_id'] . '/update') ?>" method="post" style="display:flex; gap:6px; align-items:center;">
                                                <?= csrf_field() ?>
                                                <input type="number" step="0.01" min="0.01" name="jumlah_dibutuhkan" value="<?= esc((float) $r['jumlah_dibutuhkan']) ?>" class="input" style="width:95px; padding:4px 8px;" required>
                                                <button type="submit" class="btn btn-sm">Simpan Takaran</button>
                                            </form>
                                            <form action="<?= site_url('owner/menu/' . $menuId . '/resep/' . $r['resep_menu_id'] . '/hapus') ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-danger-soft">Hapus</button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <form action="<?= site_url('owner/menu/' . $menuId . '/resep/tambah') ?>" method="post" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                <?= csrf_field() ?>
                                <select name="bahan_baku_id" class="input" style="max-width:280px; padding:6px 10px;" required>
                                    <option value="">— Tambah bahan baku ke resep —</option>
                                    <?php foreach ($daftarBahan as $dbItem): ?>
                                        <option value="<?= (int) $dbItem['bahan_baku_id'] ?>"><?= esc($dbItem['nama']) ?> (<?= esc($dbItem['satuan']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" step="0.01" min="0.01" name="jumlah_dibutuhkan" class="input" style="width:120px; padding:6px 10px;" placeholder="Takaran" required>
                                <button type="submit" class="btn btn-sm btn-primary">+ Tambah Bahan</button>
                            </form>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function toggleEditMenu(menuId) {
    const row = document.getElementById('edit-menu-' + menuId);
    if (!row) return;
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}

function toggleResepEditor(menuId) {
    const row = document.getElementById('resep-editor-' + menuId);
    if (!row) return;
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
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
</script>
<?= $this->endSection() ?>
