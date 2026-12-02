<?php

namespace App\Controllers;

use App\Models\BahanBakuModel;
use App\Models\RiwayatStokModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\StokService;
use Throwable;

class StokController extends BaseController
{
    public function index()
    {
        $search  = trim((string) $this->request->getGet('q'));
        $tab     = (string) ($this->request->getGet('tab') ?? 'daftar');
        $mode    = (string) ($this->request->getGet('mode') ?? 'darurat');
        $user    = session()->get('user');
        $isOwner = ($user['role'] ?? '') === 'OWNER';

        if (DbHelper::isReady()) {
            [$bahan, $mutasi] = $this->loadFromDatabase($search);

            return view('stok/index', [
                'title'     => 'Stok Bahan Baku — Pojok UKM Tanjung Gading',
                'activeNav' => 'stok',
                'staffTab'  => 'stok',
                'isOwner'   => $isOwner,
                'bahan'     => $bahan,
                'mutasi'    => $mutasi,
                'search'    => $search,
                'tab'       => $tab,
                'mode'      => $mode,
            ]);
        }

        MockDataService::initSession();

        $bahan = array_filter(MockDataService::getBahan(), static function ($b) use ($search) {
            if ($search !== '' && stripos($b['nama'], $search) === false) {
                return false;
            }
            return true;
        });

        return view('stok/index', [
            'title'     => 'Stok Bahan Baku — Pojok UKM Tanjung Gading',
            'activeNav' => 'stok',
            'staffTab'  => 'stok',
            'isOwner'   => $isOwner,
            'bahan'     => array_values($bahan),
            'mutasi'    => MockDataService::getMutasi(),
            'search'    => $search,
            'tab'       => $tab,
            'mode'      => $mode,
        ]);
    }

    public function riwayat()
    {
        $user    = session()->get('user');
        $isOwner = ($user['role'] ?? '') === 'OWNER';

        if (DbHelper::isReady()) {
            [, $mutasi] = $this->loadFromDatabase('');
        } else {
            MockDataService::initSession();
            $mutasi = MockDataService::getMutasi();
        }

        return view('stok/riwayat', [
            'title'     => 'Riwayat Mutasi Stok — Pojok UKM Tanjung Gading',
            'activeNav' => 'stok',
            'staffTab'  => 'stok',
            'isOwner'   => $isOwner,
            'mutasi'    => $mutasi,
        ]);
    }

    public function laporMenipis(int $id)
    {
        $user   = session()->get('user');
        $pelaku = ($user['nama'] ?? 'Rina') . ' (Petugas Shift)';

        if (DbHelper::isReady()) {
            $b = (new BahanBakuModel())->find($id);
            if (! $b) {
                return redirect()->back()->with('error', 'Bahan baku tidak ditemukan.');
            }
            (new \App\Models\LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'LAPOR_STOK_MENIPIS',
                'bahan_baku',
                $id,
                ['nama' => $b['nama'], 'stok' => (float) $b['stok_terkini'], 'satuan' => $b['satuan']],
                'Laporan stok menipis: ' . $b['nama'] . ' (' . $b['stok_terkini'] . ' ' . $b['satuan'] . ')'
            );
            return redirect()->to('/stok?mode=darurat')->with('success', 'Laporan stok "' . $b['nama'] . '" dicatat & dikirim ke Owner.');
        }

        MockDataService::initSession();
        $bahan     = MockDataService::getBahan();
        $namaBahan = '';
        $satuan    = '';
        $stokNow   = 0;

        foreach ($bahan as &$b) {
            if ($b['id'] === $id) {
                $b['status'] = ($b['stok'] <= ($b['minimum'] * 0.4)) ? 'Kritis' : 'Menipis';
                $namaBahan   = $b['nama'];
                $satuan      = $b['satuan'];
                $stokNow     = $b['stok'];
                break;
            }
        }
        unset($b);
        session()->set('mock_bahan', $bahan);

        $mutasi = MockDataService::getMutasi();
        array_unshift($mutasi, [
            'waktu'      => date('d M · H.i') . ' WIB',
            'keterangan' => $namaBahan . ' dilaporkan Menipis (' . $stokNow . ' ' . $satuan . ')',
            'sumber'     => 'LAPOR_DARURAT',
            'pelaku'     => $pelaku,
        ]);
        session()->set('mock_mutasi', $mutasi);
        MockDataService::addAudit($pelaku, 'LAPOR_STOK_MENIPIS', $namaBahan . ' (' . $stokNow . ' ' . $satuan . ') → Alert dikirim ke Owner');

        return redirect()->to('/stok?mode=darurat')->with('success', 'Laporan stok "' . $namaBahan . '" dikirim ke Dashboard Owner.');
    }

    public function nonaktifkanMenuTerkait(int $id)
    {
        $user   = session()->get('user');
        $pelaku = ($user['nama'] ?? 'Rina') . ' (Petugas Shift)';

        if (DbHelper::isReady()) {
            $b = (new BahanBakuModel())->find($id);
            if (! $b) {
                return redirect()->back()->with('error', 'Bahan baku tidak ditemukan.');
            }
            $menuModel = new \App\Models\MenuModel();
            $menus     = $menuModel->where('aktif', true)->findAll();
            $kw        = self::keywordForBahan($b['nama']);
            $offCount  = 0;
            $now       = date('Y-m-d H:i:sP');
            foreach ($menus as $m) {
                $hay = strtolower($m['nama'] . ' ' . UiHelper::bahanUtamaForMenu($m['nama'], $m['kategori']));
                if (str_contains($hay, $kw)) {
                    $menuModel->update((int) $m['menu_id'], ['aktif' => 'false', 'waktu_diperbarui' => $now]);
                    $offCount++;
                }
            }
            (new \App\Models\LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                'NONAKTIF_MENU_DARURAT',
                'bahan_baku',
                $id,
                ['nama' => $b['nama'], 'menu_dinonaktifkan' => $offCount],
                $offCount . ' menu terkait "' . $b['nama'] . '" dinonaktifkan saat darurat stok'
            );
            return redirect()->to('/stok?mode=darurat')
                ->with('success', $offCount . ' menu terkait "' . $b['nama'] . '" dinonaktifkan di Katalog Pelanggan.');
        }

        MockDataService::initSession();
        $bahan     = MockDataService::getBahan();
        $target    = null;
        foreach ($bahan as &$b) {
            if ($b['id'] === $id) {
                $b['status'] = 'Kritis';
                $target      = $b;
                break;
            }
        }
        unset($b);
        session()->set('mock_bahan', $bahan);

        if (! $target) {
            return redirect()->back()->with('error', 'Bahan baku tidak ditemukan.');
        }

        $keyword = strtolower((string) ($target['keyword'] ?? $target['nama']));
        $menus   = MockDataService::getMenus();
        $offCount = 0;

        foreach ($menus as &$m) {
            $haystack = strtolower($m['nama'] . ' ' . ($m['bahan_utama'] ?? ''));
            if ($m['aktif'] && str_contains($haystack, $keyword)) {
                $m['aktif'] = false;
                $offCount++;
            }
        }
        unset($m);
        session()->set('mock_menus', $menus);

        MockDataService::addAudit($pelaku, 'NONAKTIF_MENU_DARURAT', $offCount . ' menu terkait "' . $target['nama'] . '" dinonaktifkan');

        return redirect()->to('/stok?mode=darurat')
            ->with('success', $offCount . ' menu terkait "' . $target['nama'] . '" otomatis dinonaktifkan di Katalog Pelanggan & alert dikirim ke Owner.');
    }

    public function opnameShift()
    {
        $tahap  = (string) ($this->request->getPost('tahap') ?? 'awal');
        $user   = session()->get('user');
        $pelaku = ($user['nama'] ?? 'Rina') . ' (Petugas Shift)';
        $label  = $tahap === 'tutup' ? 'OPNAME_TUTUP' : 'OPNAME_AWAL';

        if (DbHelper::isReady()) {
            (new \App\Models\LogAktivitasModel())->catat(
                isset($user['id']) ? (int) $user['id'] : null,
                $label . '_SHIFT',
                'shift',
                null,
                ['tahap' => $tahap],
                ($tahap === 'tutup' ? 'Stock Opname Tutup Shift' : 'Cek Stok Awal Shift') . ' oleh ' . $pelaku
            );
            return redirect()->to('/stok?mode=' . ($tahap === 'tutup' ? 'tutup' : 'awal'))
                ->with('success', ($tahap === 'tutup' ? 'Stock Opname Tutup Shift' : 'Cek Stok Awal Shift') . ' berhasil dicatat untuk pantauan Owner.');
        }

        MockDataService::initSession();
        $mutasi = MockDataService::getMutasi();
        array_unshift($mutasi, [
            'waktu'      => date('d M · H.i') . ' WIB',
            'keterangan' => $tahap === 'tutup' ? 'Stock Opname Tutup Shift terverifikasi' : 'Cek Stok Awal Shift terverifikasi',
            'sumber'     => $label,
            'pelaku'     => $pelaku,
        ]);
        session()->set('mock_mutasi', $mutasi);
        MockDataService::addAudit($pelaku, $label . '_SHIFT', 'Verifikasi stok shift pada ' . date('H.i') . ' WIB');

        return redirect()->to('/stok?mode=' . ($tahap === 'tutup' ? 'tutup' : 'awal'))
            ->with('success', ($tahap === 'tutup' ? 'Stock Opname Tutup Shift' : 'Cek Stok Awal Shift') . ' berhasil dicatat untuk pantauan Owner.');
    }

    public function store()
    {
        $nama    = trim((string) $this->request->getPost('nama'));
        $stok    = (float) $this->request->getPost('stok');
        $minimum = (float) $this->request->getPost('minimum');
        $satuan  = trim((string) ($this->request->getPost('satuan') ?? 'pcs'));

        if ($nama === '' || $stok <= 0) {
            return redirect()->back()->with('error', 'Nama bahan dan jumlah stok awal (> 0) wajib diisi.');
        }

        if (DbHelper::isReady()) {
            $user = session()->get('user');
            try {
                (new StokService())->tambahBahanBakuDenganStokAwal(
                    $nama,
                    $satuan,
                    $stok,
                    (int) ($user['id'] ?? 1)
                );
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->to('/stok')->with('success', 'Bahan baku "' . $nama . '" ditambahkan beserta pencatatan STOK_AWAL.');
        }

        MockDataService::initSession();
        $status = $stok <= 0 ? 'Kritis' : ($stok < $minimum ? 'Menipis' : 'Aman');

        $bahan   = MockDataService::getBahan();
        $bahan[] = [
            'id'      => count($bahan) + 1,
            'nama'    => $nama,
            'stok'    => $stok,
            'minimum' => $minimum,
            'satuan'  => $satuan,
            'status'  => $status,
        ];
        session()->set('mock_bahan', $bahan);

        $user   = session()->get('user');
        $mutasi = MockDataService::getMutasi();
        array_unshift($mutasi, [
            'waktu'      => date('d M · H.i') . ' WIB',
            'keterangan' => $nama . ' +' . $stok . ' ' . $satuan,
            'sumber'     => 'STOK_AWAL',
            'pelaku'     => $user['nama'] ?? 'Maya',
        ]);
        session()->set('mock_mutasi', $mutasi);

        MockDataService::addAudit($user['nama'] . ' / ' . $user['role'], 'Tambah Bahan Baku', $nama . ' (+' . $stok . ' ' . $satuan . ')');

        return redirect()->to('/stok')->with('success', 'Bahan baku "' . $nama . '" ditambahkan beserta pencatatan STOK_AWAL.');
    }

    public function koreksi(int $id)
    {
        $delta = (float) $this->request->getPost('delta');

        if (DbHelper::isReady()) {
            $user = session()->get('user');
            try {
                $hasil = (new StokService())->sesuaikanStok(
                    $id,
                    $delta,
                    (int) ($user['id'] ?? 1)
                );
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->to('/stok')->with('success', 'Stok "' . $hasil['nama'] . '" berhasil dikoreksi.');
        }

        MockDataService::initSession();
        $bahan     = MockDataService::getBahan();
        $namaBahan = '';
        $satuan    = '';
        foreach ($bahan as &$b) {
            if ($b['id'] === $id) {
                $b['stok']   = max(0, $b['stok'] + $delta);
                $b['status'] = $b['stok'] <= ($b['minimum'] * 0.4)
                    ? 'Kritis'
                    : ($b['stok'] < $b['minimum'] ? 'Menipis' : 'Aman');
                $namaBahan   = $b['nama'];
                $satuan      = $b['satuan'];
                break;
            }
        }
        unset($b);
        session()->set('mock_bahan', $bahan);

        $user   = session()->get('user');
        $sign   = $delta >= 0 ? '+' : '';
        $mutasi = MockDataService::getMutasi();
        array_unshift($mutasi, [
            'waktu'      => date('d M · H.i') . ' WIB',
            'keterangan' => $namaBahan . ' ' . $sign . $delta . ' ' . $satuan,
            'sumber'     => 'Koreksi / Pembelian',
            'pelaku'     => $user['nama'] ?? 'Maya',
        ]);
        session()->set('mock_mutasi', $mutasi);

        return redirect()->to('/stok')->with('success', 'Stok "' . $namaBahan . '" berhasil dikoreksi.');
    }

    private function loadFromDatabase(string $search): array
    {
        $bahanModel = new BahanBakuModel();
        if ($search !== '') {
            $bahanModel->where('nama ILIKE', '%' . $search . '%');
        }
        $bahanRows = $bahanModel->orderBy('bahan_baku_id', 'ASC')->findAll();

        $bahan = array_map(static function (array $b): array {
            $stok    = (float) $b['stok_terkini'];
            $minimum = $b['satuan'] === 'pcs' ? 100.0 : ($b['satuan'] === 'ml' ? 3000.0 : 1000.0);
            $status  = $stok <= ($minimum * 0.4) ? 'Kritis' : ($stok < $minimum ? 'Menipis' : 'Aman');
            $kw      = self::keywordForBahan($b['nama']);

            return [
                'id'           => (int) $b['bahan_baku_id'],
                'nama'         => $b['nama'],
                'stok'         => $stok,
                'minimum'      => $minimum,
                'satuan'       => $b['satuan'],
                'status'       => $status,
                'menu_terkait' => self::menuTerkaitForBahan($kw),
                'keyword'      => $kw,
            ];
        }, $bahanRows);

        $mutasiRows = (new RiwayatStokModel())->getMutasiTerbaru(25);
        $mutasi     = array_map(static function (array $m): array {
            $delta = (float) $m['jumlah_perubahan'];
            $sign  = $delta > 0 ? '+' : '';
            return [
                'waktu'      => date('d M · H.i', strtotime((string) $m['waktu_dibuat'])) . ' WIB',
                'keterangan' => ($m['nama_bahan'] ?? '-') . ' ' . $sign . $delta . ' ' . ($m['satuan'] ?? ''),
                'sumber'     => $m['jenis_perubahan'] . ($m['keterangan'] ? ' · ' . $m['keterangan'] : ''),
                'pelaku'     => $m['nama_pengguna'] ?? 'Sistem',
            ];
        }, $mutasiRows);

        return [$bahan, $mutasi];
    }

    public static function keywordForBahan(string $nama): string
    {
        $l = strtolower($nama);
        if (str_contains($l, 'susu')) return 'susu';
        if (str_contains($l, 'arabika')) return 'arabika';
        if (str_contains($l, 'kopi') || str_contains($l, 'house blend')) return 'house blend';
        if (str_contains($l, 'aren')) return 'aren';
        if (str_contains($l, 'matcha')) return 'matcha';
        if (str_contains($l, 'chocolate') || str_contains($l, 'cokelat')) return 'chocolate';
        if (str_contains($l, 'cup')) return 'cup';
        if (str_contains($l, 'teh')) return 'teh';
        return $l;
    }

    public static function menuTerkaitForBahan(string $kw): string
    {
        return match ($kw) {
            'susu'        => 'Kopi Susu, Cappuccino, Matcha',
            'arabika'     => 'Americano, V60 Manual Brew',
            'house blend' => 'Kopi Susu Gading, Aren, Latte',
            'aren'        => 'Kopi Susu Aren, Klepon Latte',
            'matcha'      => 'Matcha Latte',
            'chocolate'   => 'Cokelat Susu, Mochaccino',
            'cup'         => 'Semua Menu Take Away',
            'teh'         => 'Thai Tea, Lemon Tea, Lychee Tea',
            default       => 'Menu terkait',
        };
    }
}
