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
use App\Services\StokService;
use App\Services\UiHelper;
use Config\Database;

class MenuController extends BaseController
{
    private const MAX_IMAGE_BYTES = 5242880; // 5 MB
    private const ALLOWED_MIMES   = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function index()
    {
        $search   = trim((string) $this->request->getGet('q'));
        $kategori = strtoupper((string) ($this->request->getGet('kategori') ?? 'SEMUA'));
        $pageRaw  = $this->request->getGet('page');
        $page     = max(1, (int) ($pageRaw ?? 1));
        $editId   = (int) ($this->request->getGet('edit') ?? 0);

        if (DbHelper::isReady()) {
            $stokService   = new StokService();
            $stokService->sinkronkanKetersediaanMenu(null, null, false);
            $menuModel     = new MenuModel();
            $rows          = $menuModel->filterMenus(null, $kategori, $search);
            $totalAllMenus = $menuModel->countAllResults();
            $resepByMenu   = (new ResepMenuModel())->getAllGroupedByMenu();
            $daftarBahan   = (new BahanBakuModel())->orderBy('nama', 'ASC')->findAll();
            $stokStatusMap = $stokService->getStatusKetersediaanMenuMap();

            $allFilteredMenus = array_map(static function (array $m) use ($stokStatusMap): array {
                $mid      = (int) $m['menu_id'];
                $stokInfo = $stokStatusMap[$mid] ?? ['tersedia' => true, 'bahan_kurang' => [], 'estimasi_porsi' => null];
                return [
                    'id'             => $mid,
                    'nama'           => $m['nama'],
                    'kategori'       => $m['kategori'],
                    'harga'          => (int) $m['harga'],
                    'deskripsi'      => $m['deskripsi'] ?? '',
                    'foto_url'       => $m['foto_url'] ?? null,
                    'aktif'          => DbHelper::toBool($m['aktif']),
                    'stok_tersedia'  => $stokInfo['tersedia'],
                    'bahan_kurang'   => $stokInfo['bahan_kurang'],
                    'estimasi_porsi' => $stokInfo['estimasi_porsi'],
                ];
            }, $rows);

            if ($pageRaw === null && $editId > 0) {
                foreach ($allFilteredMenus as $idx => $item) {
                    if ($item['id'] === $editId) {
                        $page = intdiv($idx, 10) + 1;
                        break;
                    }
                }
            }

            $paginated = UiHelper::paginateArray($allFilteredMenus, $page, 10);

            return view('owner/menu', [
                'title'         => 'Katalog Menu & Resep — Owner Pojok UKM',
                'activeNav'     => 'menu',
                'menus'         => $paginated['items'],
                'pagination'    => $paginated['pagination'],
                'totalAllMenus' => $totalAllMenus,
                'resepByMenu'   => $resepByMenu,
                'daftarBahan'   => $daftarBahan,
                'search'        => $search,
                'kategori'      => $kategori,
            ]);
        }

        MockDataService::initSession();
        $allMenus = MockDataService::getMenus();

        $filteredMenus = array_values(array_filter($allMenus, static function ($m) use ($search, $kategori) {
            if ($kategori !== 'SEMUA' && $m['kategori'] !== $kategori) {
                return false;
            }
            if ($search !== '' && stripos($m['nama'], $search) === false) {
                return false;
            }
            return true;
        }));

        if ($pageRaw === null && $editId > 0) {
            foreach ($filteredMenus as $idx => $item) {
                if ((int) ($item['id'] ?? 0) === $editId) {
                    $page = intdiv($idx, 10) + 1;
                    break;
                }
            }
        }

        $paginated = UiHelper::paginateArray($filteredMenus, $page, 10);
        $mockBahan = array_map(static fn(array $b): array => [
            'bahan_baku_id' => (int) ($b['id'] ?? 0),
            'nama'          => (string) ($b['nama'] ?? ''),
            'satuan'        => (string) ($b['satuan'] ?? ''),
        ], MockDataService::getBahan());

        return view('owner/menu', [
            'title'         => 'Katalog Menu — Owner Pojok UKM',
            'activeNav'     => 'menu',
            'menus'         => $paginated['items'],
            'pagination'    => $paginated['pagination'],
            'totalAllMenus' => count($allMenus),
            'resepByMenu'   => [],
            'daftarBahan'   => $mockBahan,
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

        $parsedResep = $this->parseResepInputs();
        if ($parsedResep['error'] !== null) {
            return redirect()->back()->with('error', $parsedResep['error']);
        }
        $resepItems = $parsedResep['items'];

        if (DbHelper::isReady()) {
            $menuModel = new MenuModel();
            $existing  = $menuModel->where('LOWER(nama) =', strtolower($nama))->first();
            if ($existing) {
                return redirect()->back()->with('error', 'Menu "' . $nama . '" sudah terdaftar.');
            }

            if (! empty($resepItems)) {
                $bahanIds      = array_column($resepItems, 'bahan_baku_id');
                $existingBahan = (new BahanBakuModel())
                    ->select('bahan_baku_id')
                    ->whereIn('bahan_baku_id', $bahanIds)
                    ->findAll();
                if (count($existingBahan) !== count($bahanIds)) {
                    return redirect()->back()->with('error', 'Salah satu bahan baku pada komposisi resep tidak ditemukan.');
                }
            }

            $upload = $this->readUploadedMenuImage();
            if ($upload['error'] !== null) {
                return redirect()->back()->with('error', $upload['error']);
            }

            $now        = date('Y-m-d H:i:sP');
            $insertData = [
                'nama'             => $nama,
                'kategori'         => $katValid,
                'harga'            => $harga,
                'deskripsi'        => $deskripsi !== '' ? $deskripsi : null,
                'foto_url'         => null,
                'foto_mime'        => $upload['uploaded'] ? $upload['mime'] : null,
                'foto_data'        => $upload['uploaded'] ? $upload['data'] : null,
                'aktif'            => 'true',
                'waktu_dibuat'     => $now,
                'waktu_diperbarui' => $now,
            ];

            $db = Database::connect();
            $db->transBegin();

            $menuId = (int) $menuModel->insert($insertData, true);
            if ($menuId <= 0) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal menyimpan menu baru.');
            }

            if ($upload['uploaded']) {
                $fotoUrl = 'menu/gambar/' . $menuId . '?v=' . time();
                $menuModel->update($menuId, ['foto_url' => $fotoUrl]);
            }

            if (! empty($resepItems)) {
                $resepModel = new ResepMenuModel();
                foreach ($resepItems as $item) {
                    $resepModel->insert([
                        'menu_id'           => $menuId,
                        'bahan_baku_id'     => $item['bahan_baku_id'],
                        'jumlah_dibutuhkan' => $item['jumlah_dibutuhkan'],
                        'waktu_dibuat'      => $now,
                        'waktu_diperbarui'  => $now,
                    ]);
                }
            }

            if (! $db->transStatus()) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Gagal menyimpan menu baru beserta komposisi resepnya.');
            }
            $db->transCommit();

            $user   = session()->get('user');
            $userId = isset($user['id']) ? (int) $user['id'] : null;
            (new LogAktivitasModel())->catat(
                $userId,
                'TAMBAH_MENU',
                'menu',
                $menuId,
                [
                    'nama'         => $nama,
                    'kategori'     => $katValid,
                    'harga'        => $harga,
                    'ada_gambar'   => $upload['uploaded'],
                    'jumlah_resep' => count($resepItems),
                ],
                'Menambah menu baru "' . $nama . '" (Rp ' . number_format($harga, 0, ',', '.') . ')'
                . (! empty($resepItems) ? ' beserta ' . count($resepItems) . ' komposisi resep' : '')
            );

            if (! empty($resepItems)) {
                (new StokService())->sinkronkanKetersediaanMenu(null, $userId, false);
            }

            $successMsg = ! empty($resepItems)
                ? 'Menu "' . $nama . '" berhasil ditambahkan beserta ' . count($resepItems) . ' komposisi resep.'
                : 'Menu "' . $nama . '" berhasil ditambahkan. Anda dapat mengatur komposisi resepnya kapan saja.';

            return redirect()->to('/owner/menu')->with('success', $successMsg);
        }

        MockDataService::initSession();
        $menus = MockDataService::getMenus();
        foreach ($menus as $existing) {
            if (strtolower((string) ($existing['nama'] ?? '')) === strtolower($nama)) {
                return redirect()->back()->with('error', 'Menu "' . $nama . '" sudah terdaftar.');
            }
        }

        $upload = $this->readUploadedMenuImage();
        if ($upload['error'] !== null) {
            return redirect()->back()->with('error', $upload['error']);
        }

        $maxId      = empty($menus) ? 0 : max(array_map(static fn($m) => (int) ($m['id'] ?? 0), $menus));
        $newId      = $maxId + 1;
        $bahanUtama = UiHelper::bahanUtamaForMenu($nama, $katValid);
        $fotoUrl    = $upload['uploaded'] ? ('data:' . $upload['mime'] . ';base64,' . $upload['data']) : null;

        array_unshift($menus, [
            'id'          => $newId,
            'nama'        => $nama,
            'kategori'    => $katValid,
            'harga'       => $harga,
            'deskripsi'   => $deskripsi,
            'foto_url'    => $fotoUrl,
            'aktif'       => true,
            'bahan_utama' => $bahanUtama,
            'resep'       => $resepItems,
        ]);

        session()->set('mock_menus', $menus);
        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Tambah Menu Baru', $nama . ' (Rp ' . number_format($harga, 0, ',', '.') . ')');

        $successMsg = ! empty($resepItems)
            ? 'Menu "' . $nama . '" berhasil ditambahkan beserta ' . count($resepItems) . ' komposisi resep.'
            : 'Menu "' . $nama . '" berhasil ditambahkan.';

        return redirect()->to('/owner/menu')->with('success', $successMsg);
    }

    /**
     * Memparsing input array komposisi resep dari form Tambah Menu Baru.
     *
     * @return array{items: array<int, array{bahan_baku_id: int, jumlah_dibutuhkan: float}>, error: ?string}
     */
    private function parseResepInputs(): array
    {
        $rawBahanIds = $this->request->getPost('resep_bahan_id');
        $rawJumlahs  = $this->request->getPost('resep_jumlah');

        if (! is_array($rawBahanIds) && ! is_array($rawJumlahs)) {
            return ['items' => [], 'error' => null];
        }

        $bahanList  = is_array($rawBahanIds) ? $rawBahanIds : [];
        $jumlahList = is_array($rawJumlahs) ? $rawJumlahs : [];
        $rowCount   = max(count($bahanList), count($jumlahList));
        $items      = [];
        $seenBahan  = [];

        for ($i = 0; $i < $rowCount; $i++) {
            $rawBahan  = trim((string) ($bahanList[$i] ?? ''));
            $rawJumlah = trim((string) ($jumlahList[$i] ?? ''));

            if ($rawBahan === '' && $rawJumlah === '') {
                continue;
            }

            $bahanId = (int) $rawBahan;
            $jumlah  = (float) $rawJumlah;

            if ($bahanId <= 0 || $jumlah <= 0) {
                return [
                    'items' => [],
                    'error' => 'Pastikan setiap baris komposisi resep memilih bahan baku dan memiliki takaran lebih dari 0.',
                ];
            }

            if (isset($seenBahan[$bahanId])) {
                return [
                    'items' => [],
                    'error' => 'Bahan baku pada komposisi resep tidak boleh duplikat.',
                ];
            }

            $seenBahan[$bahanId] = true;
            $items[]             = [
                'bahan_baku_id'     => $bahanId,
                'jumlah_dibutuhkan' => round($jumlah, 2),
            ];
        }

        return ['items' => $items, 'error' => null];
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

            $upload = $this->readUploadedMenuImage();
            if ($upload['error'] !== null) {
                return redirect()->back()->with('error', $upload['error']);
            }

            $updateData = [
                'nama'             => $nama,
                'kategori'         => $katValid,
                'harga'            => $harga,
                'deskripsi'        => $deskripsi !== '' ? $deskripsi : null,
                'waktu_diperbarui' => date('Y-m-d H:i:sP'),
            ];

            if ($upload['uploaded']) {
                $updateData['foto_mime'] = $upload['mime'];
                $updateData['foto_data'] = $upload['data'];
                $updateData['foto_url']  = 'menu/gambar/' . $id . '?v=' . time();
            } elseif ($hapusGambar) {
                $updateData['foto_mime'] = null;
                $updateData['foto_data'] = null;
                $updateData['foto_url']  = null;
            }

            $menuModel->update($id, $updateData);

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

        $upload = $this->readUploadedMenuImage();
        if ($upload['error'] !== null) {
            return redirect()->back()->with('error', $upload['error']);
        }

        $fotoLama = $menus[$foundIx]['foto_url'] ?? null;
        if ($upload['uploaded']) {
            $fotoBaru = 'data:' . $upload['mime'] . ';base64,' . $upload['data'];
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
            if ($statusBaru) {
                $stokMap  = (new StokService())->getStatusKetersediaanMenuMap();
                $stokInfo = $stokMap[$id] ?? null;
                if ($stokInfo !== null && ! $stokInfo['tersedia']) {
                    return redirect()->to('/owner/menu')->with(
                        'error',
                        'Menu "' . $menu['nama'] . '" tidak dapat diaktifkan karena stok bahan belum mencukupi: '
                        . implode(', ', $stokInfo['bahan_kurang']) . '. Silakan restock di halaman Stok Bahan Baku terlebih dahulu.'
                    );
                }
            }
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
            return redirect()->back()->with('error', 'Manajemen resep saat ini belum tersedia.');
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
        $userId = isset($user['id']) ? (int) $user['id'] : null;
        (new LogAktivitasModel())->catat(
            $userId,
            'TAMBAH_RESEP_MENU',
            'resep_menu',
            $resepId,
            ['menu' => $menu['nama'], 'bahan' => $bahan['nama'], 'jumlah' => $jumlah],
            'Menambah bahan "' . $bahan['nama'] . '" (' . $jumlah . ' ' . $bahan['satuan'] . ') ke resep ' . $menu['nama']
        );
        (new StokService())->sinkronkanKetersediaanMenu(null, $userId, false);

        return redirect()->to('/owner/menu?edit=' . $menuId . '&tab=resep')
            ->with('success', 'Bahan "' . $bahan['nama'] . '" ditambahkan ke resep "' . $menu['nama'] . '".');
    }

    public function updateResep(int $menuId, int $resepId)
    {
        if (! DbHelper::isReady()) {
            return redirect()->back()->with('error', 'Manajemen resep saat ini belum tersedia.');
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

        $user   = session()->get('user');
        $userId = isset($user['id']) ? (int) $user['id'] : null;
        (new LogAktivitasModel())->catat(
            $userId,
            'UBAH_RESEP_MENU',
            'resep_menu',
            $resepId,
            ['menu_id' => $menuId, 'jumlah_lama' => (float) $resep['jumlah_dibutuhkan'], 'jumlah_baru' => round($jumlah, 2)],
            'Mengubah takaran resep #' . $resepId . ' menjadi ' . round($jumlah, 2)
        );
        (new StokService())->sinkronkanKetersediaanMenu(null, $userId, false);

        return redirect()->to('/owner/menu?edit=' . $menuId . '&tab=resep')
            ->with('success', 'Takaran resep berhasil diperbarui.');
    }

    public function hapusResep(int $menuId, int $resepId)
    {
        if (! DbHelper::isReady()) {
            return redirect()->back()->with('error', 'Manajemen resep saat ini belum tersedia.');
        }

        $resepModel = new ResepMenuModel();
        $resep      = $resepModel->find($resepId);
        if (! $resep || (int) $resep['menu_id'] !== $menuId) {
            return redirect()->back()->with('error', 'Item resep tidak ditemukan.');
        }

        $resepModel->delete($resepId);

        $user   = session()->get('user');
        $userId = isset($user['id']) ? (int) $user['id'] : null;
        (new LogAktivitasModel())->catat(
            $userId,
            'HAPUS_RESEP_MENU',
            'resep_menu',
            $resepId,
            ['menu_id' => $menuId, 'bahan_baku_id' => (int) $resep['bahan_baku_id']],
            'Menghapus komponen bahan dari resep menu #' . $menuId
        );
        (new StokService())->sinkronkanKetersediaanMenu(null, $userId, true);

        return redirect()->to('/owner/menu?edit=' . $menuId . '&tab=resep')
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
     * Validasi dan baca konten gambar menu ke base64 untuk disimpan di database (tanpa file lokal).
     *
     * @return array{uploaded: bool, mime: ?string, data: ?string, error: ?string}
     */
    private function readUploadedMenuImage(): array
    {
        $file = $this->request->getFile('gambar');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['uploaded' => false, 'mime' => null, 'data' => null, 'error' => null];
        }

        if (! $file->isValid()) {
            return ['uploaded' => false, 'mime' => null, 'data' => null, 'error' => 'Upload gambar gagal: ' . $file->getErrorString()];
        }

        if ($file->getSize() > self::MAX_IMAGE_BYTES) {
            return ['uploaded' => false, 'mime' => null, 'data' => null, 'error' => 'Ukuran gambar maksimal 5 MB.'];
        }

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            return ['uploaded' => false, 'mime' => null, 'data' => null, 'error' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.'];
        }

        $tmpPath = $file->getTempName();
        $bytes   = $tmpPath !== '' && is_file($tmpPath) ? file_get_contents($tmpPath) : false;
        if ($bytes === false || $bytes === '') {
            return ['uploaded' => false, 'mime' => null, 'data' => null, 'error' => 'File gambar tidak dapat dibaca.'];
        }

        return [
            'uploaded' => true,
            'mime'     => $mime,
            'data'     => base64_encode($bytes),
            'error'    => null,
        ];
    }
}
