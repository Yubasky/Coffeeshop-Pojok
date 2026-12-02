<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\BahanBakuModel;
use App\Models\LogAktivitasModel;
use App\Models\MenuModel;
use App\Models\ResepMenuModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\UiHelper;

class MenuController extends BaseController
{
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

            $now    = date('Y-m-d H:i:sP');
            $menuId = (int) $menuModel->insert([
                'nama'             => $nama,
                'kategori'         => $katValid,
                'harga'            => $harga,
                'deskripsi'        => $deskripsi !== '' ? $deskripsi : null,
                'aktif'            => 'true',
                'waktu_dibuat'     => $now,
                'waktu_diperbarui' => $now,
            ], true);

            $user = session()->get('user');
            (new LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'TAMBAH_MENU',
                'menu',
                $menuId,
                ['nama' => $nama, 'kategori' => $katValid, 'harga' => $harga],
                'Menambah menu baru "' . $nama . '" (Rp ' . number_format($harga, 0, ',', '.') . ')'
            );

            return redirect()->to('/owner/menu')->with('success', 'Menu "' . $nama . '" berhasil ditambahkan. Silakan atur komposisi resepnya.');
        }

        MockDataService::initSession();
        $menus      = MockDataService::getMenus();
        $newId      = count($menus) + 1;
        $bahanUtama = UiHelper::bahanUtamaForMenu($nama, $katValid);

        array_unshift($menus, [
            'id'          => $newId,
            'nama'        => $nama,
            'kategori'    => $katValid,
            'harga'       => $harga,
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
        $harga = (int) $this->request->getPost('harga');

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

        session()->set('mock_menus', $menus);
        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / Owner', 'Ubah Harga Menu', $namaMenu . ' → Rp ' . number_format($harga, 0, ',', '.'));

        return redirect()->to('/owner/menu')->with('success', 'Harga menu "' . $namaMenu . '" diperbarui dan dicatat ke Audit Log.');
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
}
