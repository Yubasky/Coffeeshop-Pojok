<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\BahanBakuModel;
use App\Models\DetailPesananModel;
use App\Models\LogAktivitasModel;
use App\Models\MenuModel;
use App\Models\ResepMenuModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\UiHelper;
use Config\Database;

class MenuController extends BaseController
{
    private const GAMBAR_DIR      = 'Gambar_Menu';
    private const MAX_IMAGE_BYTES = 5242880; // 5 MB
    private const MIME_TO_EXT     = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    public function index()
    {
        $search   = trim((string) $this->request->getGet('q'));
        $kategori = strtoupper((string) ($this->request->getGet('kategori') ?? 'SEMUA'));

        if (DbHelper::isReady()) {
            $menuModel     = new MenuModel();
            $rows          = $menuModel->filterMenus(null, $kategori, $search);
            $totalAllMenus = $menuModel->countAllResults();
            $resepByMenu   = (new ResepMenuModel())->getAllGroupedByMenu();
            $daftarBahan   = (new BahanBakuModel())->orderBy('nama', 'ASC')->findAll();

            $menus = array_map(static function (array $m): array {
                return [
                    'id'        => (int) $m['menu_id'],
                    'nama'      => $m['nama'],
                    'kategori'  => $m['kategori'],
                    'harga'     => (int) $m['harga'],
                    'deskripsi' => $m['deskripsi'] ?? '',
                    'foto_url'  => $m['foto_url'] ?? null,
                    'aktif'     => DbHelper::toBool($m['aktif']),
                ];
            }, $rows);

            return view('owner/menu', [
                'title'         => 'Katalog Menu & Resep — Owner Pojok UKM',
                'activeNav'     => 'menu',
                'menus'         => $menus,
                'totalAllMenus' => $totalAllMenus,
                'resepByMenu'   => $resepByMenu,
                'daftarBahan'   => $daftarBahan,
                'search'        => $search,
                'kategori'      => $kategori,
            ]);
        }

        MockDataService::initSession();
        $allMenus = MockDataService::getMenus();

        $menus = array_filter($allMenus, static function ($m) use ($search, $kategori) {
            if ($kategori !== 'SEMUA' && $m['kategori'] !== $kategori) {
                return false;
            }
            if ($search !== '' && stripos($m['nama'], $search) === false) {
                return false;
            }
            return true;
        });

        return view('owner/menu', [
            'title'         => 'Katalog Menu — Owner Pojok UKM',
            'activeNav'     => 'menu',
            'menus'         => array_values($menus),
            'totalAllMenus' => count($allMenus),
            'resepByMenu'   => [],
            'daftarBahan'   => [],
            'search'        => $search,
            'kategori'      => $kategori,
        ]);
    }

    public function store()
    {
        $nama      = trim((string) $this->request->getPost('nama'));
        $kategori  = strtoupper((string) ($this->request->getPost('kategori') ?? 'KOPI'));
        $harga     = (int) $this->request->getPost('harga');
        $deskripsi = trim((string) $this->request->getPost('deskripsi'));
        $katValid  = $kategori === 'NON_KOPI' ? 'NON_KOPI' : 'KOPI';

        if ($nama === '' || $harga <= 0) {
            return redirect()->back()->with('error', 'Nama menu dan harga valid (> 0) wajib diisi.');
        }

        if (DbHelper::isReady()) {
            $menuModel = new MenuModel();
            $existing  = $menuModel->where('LOWER(nama) =', strtolower($nama))->first();
            if ($existing) {
                return redirect()->back()->with('error', 'Menu "' . $nama . '" sudah terdaftar.');
            }

            $upload = $this->uploadMenuImage($nama);
            if ($upload['error'] !== null) {
                return redirect()->back()->with('error', $upload['error']);
            }

            $now    = date('Y-m-d H:i:sP');
            $menuId = (int) $menuModel->insert([
                'nama'             => $nama,
                'kategori'         => $katValid,
                'harga'            => $harga,
                'deskripsi'        => $deskripsi !== '' ? $deskripsi : null,
                'foto_url'         => $upload['foto_url'],
                'aktif'            => 'true',
                'waktu_dibuat'     => $now,
                'waktu_diperbarui' => $now,
            ], true);

            if ($menuId <= 0) {
                $this->removeMenuImageFile($upload['foto_url']);
                return redirect()->back()->with('error', 'Gagal menyimpan menu baru.');
            }

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'TAMBAH_MENU',
                'menu',
                $menuId,
                ['nama' => $nama, 'kategori' => $katValid, 'harga' => $harga, 'foto_url' => $upload['foto_url']],
                'Menambah menu baru "' . $nama . '" (Rp ' . number_format($harga, 0, ',', '.') . ')'
            );

            return redirect()->to('/owner/menu')->with('success', 'Menu "' . $nama . '" berhasil ditambahkan. Silakan atur komposisi resepnya.');
        }

        MockDataService::initSession();
        $menus = MockDataService::getMenus();
        foreach ($menus as $existing) {
            if (strtolower((string) ($existing['nama'] ?? '')) === strtolower($nama)) {
                return redirect()->back()->with('error', 'Menu "' . $nama . '" sudah terdaftar.');
            }
        }

        $upload = $this->uploadMenuImage($nama);
        if ($upload['error'] !== null) {
            return redirect()->back()->with('error', $upload['error']);
        }

        $maxId      = empty($menus) ? 0 : max(array_map(static fn($m) => (int) ($m['id'] ?? 0), $menus));
        $newId      = $maxId + 1;
        $bahanUtama = UiHelper::bahanUtamaForMenu($nama, $katValid);

        array_unshift($menus, [
            'id'          => $newId,
            'nama'        => $nama,
            'kategori'    => $katValid,
            'harga'       => $harga,
            'deskripsi'   => $deskripsi,
            'foto_url'    => $upload['foto_url'],
            'aktif'       => true,
            'bahan_utama' => $bahanUtama,
        ]);

        session()->set('mock_menus', $menus);
        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Tambah Menu Baru', $nama . ' (Rp ' . number_format($harga, 0, ',', '.') . ')');

        return redirect()->to('/owner/menu')->with('success', 'Menu "' . $nama . '" berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $harga       = (int) $this->request->getPost('harga');
        $hasFullEdit = $this->request->getPost('nama') !== null;

        if (! $hasFullEdit) {
            return $this->updateHargaSaja($id, $harga);
        }

        $nama        = trim((string) $this->request->getPost('nama'));
        $kategori    = strtoupper((string) ($this->request->getPost('kategori') ?? 'KOPI'));
        $katValid    = $kategori === 'NON_KOPI' ? 'NON_KOPI' : 'KOPI';
        $deskripsi   = trim((string) $this->request->getPost('deskripsi'));
        $hapusGambar = $this->request->getPost('hapus_gambar') === '1';

        if ($nama === '' || $harga <= 0) {
            return redirect()->back()->with('error', 'Nama menu dan harga valid (> 0) wajib diisi.');
        }

        if (DbHelper::isReady()) {
            $menuModel = new MenuModel();
            $menu      = $menuModel->find($id);
            if (! $menu) {
                return redirect()->back()->with('error', 'Menu tidak ditemukan.');
            }

            $duplicate = $menuModel
                ->where('LOWER(nama) =', strtolower($nama))
                ->where('menu_id !=', $id)
                ->first();
            if ($duplicate) {
                return redirect()->back()->with('error', 'Nama menu "' . $nama . '" sudah digunakan oleh menu lain.');
            }

            $upload = $this->uploadMenuImage($nama);
            if ($upload['error'] !== null) {
                return redirect()->back()->with('error', $upload['error']);
            }

            $fotoLama = $menu['foto_url'] ?? null;
            if ($upload['uploaded']) {
                $fotoBaru = $upload['foto_url'];
            } elseif ($hapusGambar) {
                $fotoBaru = null;
            } else {
                $fotoBaru = $fotoLama;
            }

            $menuModel->update($id, [
                'nama'             => $nama,
                'kategori'         => $katValid,
                'harga'            => $harga,
                'deskripsi'        => $deskripsi !== '' ? $deskripsi : null,
                'foto_url'         => $fotoBaru,
                'waktu_diperbarui' => date('Y-m-d H:i:sP'),
            ]);

            if (($upload['uploaded'] || $hapusGambar) && $fotoLama && $fotoLama !== $fotoBaru) {
                $this->removeMenuImageFile($fotoLama, $id);
            }

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'UBAH_MENU',
                'menu',
                $id,
                [
                    'nama_lama' => $menu['nama'],
                    'nama_baru' => $nama,
                    'kategori'  => $katValid,
                    'harga'     => $harga,
                    'foto_url'  => $fotoBaru,
                ],
                'Memperbarui detail menu "' . $nama . '" (Rp ' . number_format($harga, 0, ',', '.') . ')'
            );

            return redirect()->to('/owner/menu')->with('success', 'Menu "' . $nama . '" berhasil diperbarui.');
        }

        MockDataService::initSession();
        $menus   = MockDataService::getMenus();
        $foundIx = null;
        foreach ($menus as $ix => $m) {
            if ((int) $m['id'] === $id) {
                $foundIx = $ix;
                continue;
            }
            if (strtolower((string) ($m['nama'] ?? '')) === strtolower($nama)) {
                return redirect()->back()->with('error', 'Nama menu "' . $nama . '" sudah digunakan oleh menu lain.');
            }
        }

        if ($foundIx === null) {
            return redirect()->back()->with('error', 'Menu tidak ditemukan.');
        }

        $upload = $this->uploadMenuImage($nama);
        if ($upload['error'] !== null) {
            return redirect()->back()->with('error', $upload['error']);
        }

        $fotoLama = $menus[$foundIx]['foto_url'] ?? null;
        if ($upload['uploaded']) {
            $fotoBaru = $upload['foto_url'];
        } elseif ($hapusGambar) {
            $fotoBaru = null;
        } else {
            $fotoBaru = $fotoLama;
        }

        $menus[$foundIx]['nama']        = $nama;
        $menus[$foundIx]['kategori']    = $katValid;
        $menus[$foundIx]['harga']       = $harga;
        $menus[$foundIx]['deskripsi']   = $deskripsi;
        $menus[$foundIx]['foto_url']    = $fotoBaru;
        $menus[$foundIx]['bahan_utama'] = UiHelper::bahanUtamaForMenu($nama, $katValid);

        session()->set('mock_menus', $menus);

        if (($upload['uploaded'] || $hapusGambar) && $fotoLama && $fotoLama !== $fotoBaru) {
            $this->removeMenuImageFile($fotoLama, $id);
        }

        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Ubah Menu', $nama . ' (Rp ' . number_format($harga, 0, ',', '.') . ')');

        return redirect()->to('/owner/menu')->with('success', 'Menu "' . $nama . '" berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (DbHelper::isReady()) {
            $menuModel = new MenuModel();
            $menu      = $menuModel->find($id);
            if (! $menu) {
                return redirect()->back()->with('error', 'Menu tidak ditemukan.');
            }

            $pernahDipesan = (new DetailPesananModel())
                ->where('menu_id', $id)
                ->countAllResults();

            if ($pernahDipesan > 0) {
                return redirect()->back()->with(
                    'error',
                    'Menu "' . $menu['nama'] . '" tidak dapat dihapus karena sudah pernah dipesan dan tercatat pada riwayat transaksi. Gunakan tombol Nonaktifkan agar menu tidak tampil di katalog.'
                );
            }

            $db = Database::connect();
            $db->transBegin();
            (new ResepMenuModel())->where('menu_id', $id)->delete();
            $menuModel->delete($id);

            if (! $db->transStatus()) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal menghapus menu "' . $menu['nama'] . '".');
            }
            $db->transCommit();

            $this->removeMenuImageFile($menu['foto_url'] ?? null, $id);

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'HAPUS_MENU',
                'menu',
                $id,
                ['nama' => $menu['nama'], 'kategori' => $menu['kategori'], 'harga' => (int) $menu['harga']],
                'Menghapus menu "' . $menu['nama'] . '" dari katalog'
            );

            return redirect()->to('/owner/menu')->with('success', 'Menu "' . $menu['nama'] . '" berhasil dihapus.');
        }

        MockDataService::initSession();
        $menus   = MockDataService::getMenus();
        $deleted = null;
        $sisa    = [];

        foreach ($menus as $m) {
            if ((int) $m['id'] === $id) {
                $deleted = $m;
                continue;
            }
            $sisa[] = $m;
        }

        if (! $deleted) {
            return redirect()->back()->with('error', 'Menu tidak ditemukan.');
        }

        session()->set('mock_menus', $sisa);

        $cart = session()->get('mock_cart') ?? [];
        $cart = array_values(array_filter($cart, static fn($c) => (int) ($c['menu_id'] ?? 0) !== $id));
        session()->set('mock_cart', $cart);

        $this->removeMenuImageFile($deleted['foto_url'] ?? null, $id);

        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Hapus Menu', (string) $deleted['nama']);

        return redirect()->to('/owner/menu')->with('success', 'Menu "' . $deleted['nama'] . '" berhasil dihapus.');
    }

    public function toggleStatus(int $id)
    {
        if (DbHelper::isReady()) {
            $menuModel = new MenuModel();
            $menu      = $menuModel->find($id);
            if (! $menu) {
                return redirect()->back()->with('error', 'Menu tidak ditemukan.');
            }

            $statusBaru = ! DbHelper::toBool($menu['aktif']);
            $statusText = $statusBaru ? 'Aktif' : 'Nonaktif';

            $menuModel->update($id, [
                'aktif'            => $statusBaru ? 'true' : 'false',
                'waktu_diperbarui' => date('Y-m-d H:i:sP'),
            ]);

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'UBAH_STATUS_MENU',
                'menu',
                $id,
                ['nama' => $menu['nama'], 'aktif' => $statusBaru],
                'Status menu ' . $menu['nama'] . ' diubah menjadi ' . $statusText
            );

            return redirect()->to('/owner/menu')->with('success', 'Status "' . $menu['nama'] . '" diubah menjadi ' . $statusText . '.');
        }

        MockDataService::initSession();
        $menus      = MockDataService::getMenus();
        $namaMenu   = '';
        $statusText = '';

        foreach ($menus as &$m) {
            if ($m['id'] === $id) {
                $m['aktif'] = ! $m['aktif'];
                $namaMenu   = $m['nama'];
                $statusText = $m['aktif'] ? 'Aktif' : 'Nonaktif';
                break;
            }
        }
        unset($m);

        session()->set('mock_menus', $menus);
        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Ubah Status Menu', $namaMenu . ' → ' . $statusText);

        return redirect()->to('/owner/menu')->with('success', 'Status "' . $namaMenu . '" diubah menjadi ' . $statusText . '.');
    }

    public function tambahResep(int $menuId)
    {
        if (! DbHelper::isReady()) {
            return redirect()->back()->with('error', 'Manajemen resep membutuhkan koneksi PostgreSQL aktif.');
        }

        $bahanId = (int) $this->request->getPost('bahan_baku_id');
        $jumlah  = (float) $this->request->getPost('jumlah_dibutuhkan');

        if ($bahanId <= 0 || $jumlah <= 0) {
            return redirect()->back()->with('error', 'Pilih bahan baku dan isi takaran lebih dari 0.');
        }

        $menu  = (new MenuModel())->find($menuId);
        $bahan = (new BahanBakuModel())->find($bahanId);
        if (! $menu || ! $bahan) {
            return redirect()->back()->with('error', 'Menu atau bahan baku tidak ditemukan.');
        }

        $resepModel = new ResepMenuModel();
        $duplikat   = $resepModel
            ->where('menu_id', $menuId)
            ->where('bahan_baku_id', $bahanId)
            ->first();

        if ($duplikat) {
            return redirect()->back()->with('error', 'Bahan "' . $bahan['nama'] . '" sudah ada di resep "' . $menu['nama'] . '". Gunakan ubah takaran.');
        }

        $now     = date('Y-m-d H:i:sP');
        $resepId = (int) $resepModel->insert([
            'menu_id'           => $menuId,
            'bahan_baku_id'     => $bahanId,
            'jumlah_dibutuhkan' => round($jumlah, 2),
            'waktu_dibuat'      => $now,
            'waktu_diperbarui'  => $now,
        ], true);

        $user = session()->get('user');
        (new LogAktivitasModel())->catat(
            isset($user['id']) ? (int) $user['id'] : null,
            'TAMBAH_RESEP_MENU',
            'resep_menu',
            $resepId,
            ['menu' => $menu['nama'], 'bahan' => $bahan['nama'], 'jumlah' => $jumlah],
            'Menambah bahan "' . $bahan['nama'] . '" (' . $jumlah . ' ' . $bahan['satuan'] . ') ke resep ' . $menu['nama']
        );

        return redirect()->to('/owner/menu#resep-' . $menuId)
            ->with('success', 'Bahan "' . $bahan['nama'] . '" ditambahkan ke resep "' . $menu['nama'] . '".');
    }

    public function updateResep(int $menuId, int $resepId)
    {
        if (! DbHelper::isReady()) {
            return redirect()->back()->with('error', 'Manajemen resep membutuhkan koneksi PostgreSQL aktif.');
        }

        $jumlah = (float) $this->request->getPost('jumlah_dibutuhkan');
        if ($jumlah <= 0) {
            return redirect()->back()->with('error', 'Takaran bahan harus lebih dari 0.');
        }

        $resepModel = new ResepMenuModel();
        $resep      = $resepModel->find($resepId);
        if (! $resep || (int) $resep['menu_id'] !== $menuId) {
            return redirect()->back()->with('error', 'Item resep tidak ditemukan.');
        }

        $resepModel->update($resepId, [
            'jumlah_dibutuhkan' => round($jumlah, 2),
            'waktu_diperbarui'  => date('Y-m-d H:i:sP'),
        ]);

        $user = session()->get('user');
        (new LogAktivitasModel())->catat(
            isset($user['id']) ? (int) $user['id'] : null,
            'UBAH_RESEP_MENU',
            'resep_menu',
            $resepId,
            ['menu_id' => $menuId, 'jumlah_lama' => (float) $resep['jumlah_dibutuhkan'], 'jumlah_baru' => round($jumlah, 2)],
            'Mengubah takaran resep #' . $resepId . ' menjadi ' . round($jumlah, 2)
        );

        return redirect()->to('/owner/menu#resep-' . $menuId)
            ->with('success', 'Takaran resep berhasil diperbarui.');
    }

    public function hapusResep(int $menuId, int $resepId)
    {
        if (! DbHelper::isReady()) {
            return redirect()->back()->with('error', 'Manajemen resep membutuhkan koneksi PostgreSQL aktif.');
        }

        $resepModel = new ResepMenuModel();
        $resep      = $resepModel->find($resepId);
        if (! $resep || (int) $resep['menu_id'] !== $menuId) {
            return redirect()->back()->with('error', 'Item resep tidak ditemukan.');
        }

        $resepModel->delete($resepId);

        $user = session()->get('user');
        (new LogAktivitasModel())->catat(
            isset($user['id']) ? (int) $user['id'] : null,
            'HAPUS_RESEP_MENU',
            'resep_menu',
            $resepId,
            ['menu_id' => $menuId, 'bahan_baku_id' => (int) $resep['bahan_baku_id']],
            'Menghapus komponen bahan dari resep menu #' . $menuId
        );

        return redirect()->to('/owner/menu#resep-' . $menuId)
            ->with('success', 'Komponen bahan dihapus dari resep.');
    }

    private function updateHargaSaja(int $id, int $harga)
    {
        if ($harga <= 0) {
            return redirect()->back()->with('error', 'Harga harus lebih dari 0.');
        }

        if (DbHelper::isReady()) {
            $menuModel = new MenuModel();
            $menu      = $menuModel->find($id);
            if (! $menu) {
                return redirect()->back()->with('error', 'Menu tidak ditemukan.');
            }

            $hargaLama = (int) $menu['harga'];
            $menuModel->update($id, [
                'harga'            => $harga,
                'waktu_diperbarui' => date('Y-m-d H:i:sP'),
            ]);

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'UBAH_HARGA_MENU',
                'menu',
                $id,
                ['nama' => $menu['nama'], 'harga_lama' => $hargaLama, 'harga_baru' => $harga],
                'Ubah harga ' . $menu['nama'] . ' dari Rp ' . number_format($hargaLama, 0, ',', '.') . ' ke Rp ' . number_format($harga, 0, ',', '.')
            );

            return redirect()->to('/owner/menu')->with('success', 'Harga menu "' . $menu['nama'] . '" diperbarui dan dicatat ke Audit Log.');
        }

        MockDataService::initSession();
        $menus    = MockDataService::getMenus();
        $namaMenu = '';
        foreach ($menus as &$m) {
            if ($m['id'] === $id) {
                $namaMenu   = $m['nama'];
                $m['harga'] = $harga;
                break;
            }
        }
        unset($m);

        if ($namaMenu === '') {
            return redirect()->back()->with('error', 'Menu tidak ditemukan.');
        }

        session()->set('mock_menus', $menus);
        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Ubah Harga Menu', $namaMenu . ' → Rp ' . number_format($harga, 0, ',', '.'));

        return redirect()->to('/owner/menu')->with('success', 'Harga menu "' . $namaMenu . '" diperbarui dan dicatat ke Audit Log.');
    }

    /**
     * Validasi dan simpan file gambar menu ke folder ROOTPATH/Gambar_Menu.
     *
     * @return array{uploaded: bool, foto_url: ?string, error: ?string}
     */
    private function uploadMenuImage(string $namaMenu): array
    {
        $file = $this->request->getFile('gambar');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['uploaded' => false, 'foto_url' => null, 'error' => null];
        }

        if (! $file->isValid()) {
            return ['uploaded' => false, 'foto_url' => null, 'error' => 'Upload gambar gagal: ' . $file->getErrorString()];
        }

        if ($file->getSize() > self::MAX_IMAGE_BYTES) {
            return ['uploaded' => false, 'foto_url' => null, 'error' => 'Ukuran gambar maksimal 5 MB.'];
        }

        $mime = (string) $file->getMimeType();
        if (! isset(self::MIME_TO_EXT[$mime])) {
            return ['uploaded' => false, 'foto_url' => null, 'error' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.'];
        }

        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $namaMenu), '-'));
        if ($slug === '') {
            $slug = 'menu';
        }
        $slug    = substr($slug, 0, 50);
        $newName = $slug . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . self::MIME_TO_EXT[$mime];

        $targetDir = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::GAMBAR_DIR;
        if (! is_dir($targetDir) && ! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
            return ['uploaded' => false, 'foto_url' => null, 'error' => 'Folder Gambar_Menu tidak dapat dibuat.'];
        }

        $file->move($targetDir, $newName);

        return ['uploaded' => true, 'foto_url' => self::GAMBAR_DIR . '/' . $newName, 'error' => null];
    }

    /**
     * Hapus file gambar di folder Gambar_Menu jika tidak lagi dipakai oleh menu lain.
     */
    private function removeMenuImageFile(?string $fotoUrl, ?int $excludeMenuId = null): void
    {
        $raw = ltrim(str_replace('\\', '/', trim((string) $fotoUrl)), '/');
        if ($raw === '' || ! str_starts_with($raw, self::GAMBAR_DIR . '/')) {
            return;
        }

        if (DbHelper::isReady()) {
            $builder = (new MenuModel())->where('foto_url', $raw);
            if ($excludeMenuId !== null) {
                $builder->where('menu_id !=', $excludeMenuId);
            }
            if ($builder->countAllResults() > 0) {
                return;
            }
        } else {
            foreach (MockDataService::getMenus() as $m) {
                if ($excludeMenuId !== null && (int) ($m['id'] ?? 0) === $excludeMenuId) {
                    continue;
                }
                $other = ltrim(str_replace('\\', '/', trim((string) ($m['foto_url'] ?? ''))), '/');
                if ($other === $raw) {
                    return;
                }
            }
        }

        $file = basename($raw);
        $disk = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::GAMBAR_DIR . DIRECTORY_SEPARATOR . $file;
        if ($file !== '' && is_file($disk)) {
            @unlink($disk);
        }
    }
}
