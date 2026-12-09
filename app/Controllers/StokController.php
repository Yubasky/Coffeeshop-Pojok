<?php

namespace App\Controllers;

use App\Models\BahanBakuModel;
use App\Models\LogAktivitasModel;
use App\Models\MenuModel;
use App\Models\ResepMenuModel;
use App\Models\RiwayatStokModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\NavStatsService;
use App\Services\StokService;
use App\Services\UiHelper;
use Throwable;

class StokController extends BaseController
{
    public function index()
    {
        $search  = trim((string) $this->request->getGet('q'));
        $tabRaw  = (string) ($this->request->getGet('tab') ?? 'daftar');
        $tab     = $tabRaw === 'mutasi' ? 'mutasi' : 'daftar';
        $modeRaw = (string) ($this->request->getGet('mode') ?? 'awal');
        $mode    = in_array($modeRaw, ['awal', 'darurat', 'tutup'], true) ? $modeRaw : 'awal';
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $user    = session()->get('user');
        $isOwner = ($user['role'] ?? '') === 'OWNER';

        if (DbHelper::isReady()) {
            $allBahan = $this->loadBahanFromDatabase($tab === 'daftar' ? $search : '');

            if (! $isOwner && $mode === 'darurat') {
                usort($allBahan, static function (array $a, array $b): int {
                    $rank = ['Habis' => 0, 'Kritis' => 1, 'Menipis' => 2, 'Aman' => 3];
                    $ra   = $rank[$a['status']] ?? 4;
                    $rb   = $rank[$b['status']] ?? 4;
                    return $ra !== $rb ? ($ra <=> $rb) : ($a['id'] <=> $b['id']);
                });
            }

            $alertCounts = $this->countAlertStatuses($allBahan);
            $totalBahan  = count($allBahan);

            if ($tab === 'mutasi') {
                $mutasiRes  = $this->loadMutasiPaginatedFromDatabase($search, $page, 10);
                $bahanPage  = [];
                $mutasiPage = $mutasiRes['items'];
                $pagination = $mutasiRes['pagination'];
            } else {
                $paginated  = UiHelper::paginateArray($allBahan, $page, 10);
                $bahanPage  = $paginated['items'];
                $mutasiPage = [];
                $pagination = $paginated['pagination'];
            }

            return view('stok/index', [
                'title'        => 'Stok Bahan Baku — Pojok UKM Tanjung Gading',
                'activeNav'    => 'stok',
                'staffTab'     => 'stok',
                'isOwner'      => $isOwner,
                'shift'        => NavStatsService::getActiveShiftSummary(),
                'bahan'        => $bahanPage,
                'totalBahan'   => $totalBahan,
                'alertCounts'  => $alertCounts,
                'mutasi'       => $mutasiPage,
                'pagination'   => $pagination,
                'search'       => $search,
                'tab'          => $tab,
                'mode'         => $mode,
            ]);
        }

        MockDataService::initSession();

        $rawBahan = MockDataService::getBahan();
        if ($tab === 'daftar' && $search !== '') {
            $rawBahan = array_filter($rawBahan, static fn($b) => stripos($b['nama'], $search) !== false);
        }

        $mockMutasi = MockDataService::getMutasi();
        $bahanEnriched = array_map(static function (array $b) use ($mockMutasi): array {
            $stok = (float) ($b['stok'] ?? 0);
            $min  = (float) ($b['minimum'] ?? 1000);
            $b['status']             = $stok <= 0 ? 'Habis' : ($stok <= ($min * 0.4) ? 'Kritis' : ($stok < $min ? 'Menipis' : 'Aman'));
            $b['menu_list']          = [];
            $b['menu_count']         = 0;
            $b['menu_preview']       = (string) ($b['menu_terkait'] ?? '-');
            $b['estimasi_porsi_min'] = null;
            $b['riwayat_bahan']      = array_values(array_filter(
                $mockMutasi,
                static fn(array $m): bool => stripos((string) ($m['keterangan'] ?? ''), (string) $b['nama']) !== false
            ));
            return $b;
        }, array_values($rawBahan));

        $alertCounts = $this->countAlertStatuses($bahanEnriched);
        $totalBahan  = count($bahanEnriched);

        if ($tab === 'mutasi') {
            $filteredMutasi = $search === ''
                ? $mockMutasi
                : array_values(array_filter(
                    $mockMutasi,
                    static fn(array $m): bool => stripos(($m['keterangan'] ?? '') . ' ' . ($m['sumber'] ?? '') . ' ' . ($m['pelaku'] ?? ''), $search) !== false
                ));
            $paginated  = UiHelper::paginateArray($filteredMutasi, $page, 10);
            $bahanPage  = [];
            $mutasiPage = $paginated['items'];
            $pagination = $paginated['pagination'];
        } else {
            $paginated  = UiHelper::paginateArray($bahanEnriched, $page, 10);
            $bahanPage  = $paginated['items'];
            $mutasiPage = [];
            $pagination = $paginated['pagination'];
        }

        return view('stok/index', [
            'title'        => 'Stok Bahan Baku — Pojok UKM Tanjung Gading',
            'activeNav'    => 'stok',
            'staffTab'     => 'stok',
            'isOwner'      => $isOwner,
            'shift'        => MockDataService::getShift(),
            'bahan'        => $bahanPage,
            'totalBahan'   => $totalBahan,
            'alertCounts'  => $alertCounts,
            'mutasi'       => $mutasiPage,
            'pagination'   => $pagination,
            'search'       => $search,
            'tab'          => $tab,
            'mode'         => $mode,
        ]);
    }

    public function riwayat()
    {
        $user    = session()->get('user');
        $isOwner = ($user['role'] ?? '') === 'OWNER';
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));

        if (DbHelper::isReady()) {
            $mutasiRes  = $this->loadMutasiPaginatedFromDatabase('', $page, 10);
            $mutasi     = $mutasiRes['items'];
            $pagination = $mutasiRes['pagination'];
        } else {
            MockDataService::initSession();
            $paginated  = UiHelper::paginateArray(MockDataService::getMutasi(), $page, 10);
            $mutasi     = $paginated['items'];
            $pagination = $paginated['pagination'];
        }

        return view('stok/riwayat', [
            'title'      => 'Riwayat Mutasi Stok — Pojok UKM Tanjung Gading',
            'activeNav'  => 'stok',
            'staffTab'   => 'stok',
            'isOwner'    => $isOwner,
            'mutasi'     => $mutasi,
            'pagination' => $pagination,
        ]);
    }

    public function laporMenipis(int $id)
    {
        $user   = session()->get('user');
        $pelaku = ($user['nama'] ?? 'Staf') . ' (Petugas Shift)';

        if (DbHelper::isReady()) {
            $b = (new BahanBakuModel())->find($id);
            if (! $b) {
                return redirect()->back()->with('error', 'Bahan baku tidak ditemukan.');
            }
            (new LogAktivitasModel())->catat(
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
        $pelaku = ($user['nama'] ?? 'Staf') . ' (Petugas Shift)';

        if (DbHelper::isReady()) {
            $b = (new BahanBakuModel())->find($id);
            if (! $b) {
                return redirect()->back()->with('error', 'Bahan baku tidak ditemukan.');
            }

            $menuModel   = new MenuModel();
            $logModel    = new LogAktivitasModel();
            $resepMenus  = (new ResepMenuModel())->getMenusByBahan($id);
            $offCount    = 0;
            $now         = date('Y-m-d H:i:sP');
            $userId      = isset($user['id']) ? (int) $user['id'] : null;

            if (! empty($resepMenus)) {
                foreach ($resepMenus as $rm) {
                    if (DbHelper::toBool($rm['aktif'])) {
                        $mid = (int) $rm['menu_id'];
                        $menuModel->update($mid, [
                            'aktif'            => 'false',
                            'waktu_diperbarui' => $now,
                        ]);
                        $logModel->catat(
                            $userId,
                            'NONAKTIF_MENU_DARURAT',
                            'menu',
                            $mid,
                            ['nama' => $rm['nama'], 'bahan' => $b['nama']],
                            'Menu "' . $rm['nama'] . '" dinonaktifkan darurat karena bahan "' . $b['nama'] . '" habis/terkendala'
                        );
                        $offCount++;
                    }
                }
            } else {
                // Fallback pencocokan nama jika bahan belum ada di resep_menu
                $menus = $menuModel->where('aktif', 'TRUE', false)->findAll();
                $kw    = self::keywordForBahan($b['nama']);
                foreach ($menus as $m) {
                    $hay = strtolower($m['nama'] . ' ' . UiHelper::bahanUtamaForMenu($m['nama'], $m['kategori']));
                    if (str_contains($hay, $kw)) {
                        $mid = (int) $m['menu_id'];
                        $menuModel->update($mid, ['aktif' => 'false', 'waktu_diperbarui' => $now]);
                        $logModel->catat(
                            $userId,
                            'NONAKTIF_MENU_DARURAT',
                            'menu',
                            $mid,
                            ['nama' => $m['nama'], 'bahan' => $b['nama']],
                            'Menu "' . $m['nama'] . '" dinonaktifkan darurat karena bahan "' . $b['nama'] . '" habis/terkendala'
                        );
                        $offCount++;
                    }
                }
            }

            $logModel->catat(
                $userId,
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
        $bahan  = MockDataService::getBahan();
        $target = null;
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

        $keyword  = strtolower((string) ($target['keyword'] ?? $target['nama']));
        $menus    = MockDataService::getMenus();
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
        $pelaku = ($user['nama'] ?? 'Staf') . ' (Petugas Shift)';
        $label  = $tahap === 'tutup' ? 'OPNAME_TUTUP' : 'OPNAME_AWAL';

        if (DbHelper::isReady()) {
            (new LogAktivitasModel())->catat(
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
        $minimum = (float) ($this->request->getPost('minimum') ?? 0);
        $satuan  = trim((string) ($this->request->getPost('satuan') ?? 'pcs'));

        if ($nama === '' || $satuan === '' || $stok < 0) {
            return redirect()->back()->with('error', 'Nama bahan, satuan, dan stok awal (>= 0) wajib diisi.');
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

            return redirect()->to('/stok')->with('success', 'Bahan baku "' . $nama . '" berhasil ditambahkan.');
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
            'pelaku'     => $user['nama'] ?? 'Owner',
        ]);
        session()->set('mock_mutasi', $mutasi);

        MockDataService::addAudit($user['nama'] . ' / ' . $user['role'], 'Tambah Bahan Baku', $nama . ' (+' . $stok . ' ' . $satuan . ')');

        return redirect()->to('/stok')->with('success', 'Bahan baku "' . $nama . '" berhasil ditambahkan.');
    }

    public function hapus(int $id)
    {
        $user = session()->get('user');
        if (($user['role'] ?? '') !== 'OWNER') {
            return redirect()->to('/stok')->with('error', 'Hanya Owner yang dapat menghapus bahan baku.');
        }

        if (DbHelper::isReady()) {
            try {
                $hasil = (new StokService())->hapusBahanBaku($id, (int) ($user['id'] ?? 1));
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            $msg = 'Bahan baku "' . $hasil['nama'] . '" berhasil dihapus.';
            if ($hasil['jumlah_resep'] > 0) {
                $msg .= ' Bahan juga telah dilepas dari ' . $hasil['jumlah_resep'] . ' resep menu.';
            }

            return redirect()->to('/stok')->with('success', $msg);
        }

        MockDataService::initSession();
        $bahan   = MockDataService::getBahan();
        $deleted = null;
        $sisa    = [];

        foreach ($bahan as $b) {
            if ((int) ($b['id'] ?? 0) === $id) {
                $deleted = $b;
                continue;
            }
            $sisa[] = $b;
        }

        if (! $deleted) {
            return redirect()->back()->with('error', 'Bahan baku tidak ditemukan.');
        }

        session()->set('mock_bahan', $sisa);
        MockDataService::addAudit(
            ($user['nama'] ?? 'Owner') . ' / OWNER',
            'Hapus Bahan Baku',
            (string) $deleted['nama'] . ' (sisa stok ' . (float) ($deleted['stok'] ?? 0) . ' ' . ($deleted['satuan'] ?? '') . ')'
        );

        return redirect()->to('/stok')->with('success', 'Bahan baku "' . $deleted['nama'] . '" berhasil dihapus.');
    }

    public function koreksi(int $id)
    {
        $delta        = (float) $this->request->getPost('delta');
        $jenis        = strtoupper(trim((string) ($this->request->getPost('jenis_perubahan') ?? 'PENYESUAIAN')));
        $keterangan   = trim((string) $this->request->getPost('keterangan'));
        $redirectMode = (string) ($this->request->getPost('redirect_mode') ?? '');
        $redirectUrl  = in_array($redirectMode, ['awal', 'darurat', 'tutup'], true)
            ? '/stok?mode=' . $redirectMode
            : '/stok';

        if (DbHelper::isReady()) {
            $user = session()->get('user');
            try {
                $hasil = (new StokService())->sesuaikanStok(
                    $id,
                    $delta,
                    (int) ($user['id'] ?? 1),
                    $jenis,
                    $keterangan !== '' ? $keterangan : null
                );
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            $msg = 'Stok "' . $hasil['nama'] . '" diperbarui menjadi '
                . number_format((float) $hasil['stok_baru'], 2, ',', '.') . ' ' . $hasil['satuan'] . '.';
            if (! empty($hasil['menu_dinonaktifkan'])) {
                $msg .= ' Menu otomatis dinonaktifkan karena stok kurang: ' . implode(', ', $hasil['menu_dinonaktifkan']) . '.';
            }
            if (! empty($hasil['menu_diaktifkan'])) {
                $msg .= ' Menu otomatis tersedia kembali setelah restock: ' . implode(', ', $hasil['menu_diaktifkan']) . '.';
            }

            return redirect()->to($redirectUrl)->with('success', $msg);
        }

        MockDataService::initSession();
        $bahan     = MockDataService::getBahan();
        $namaBahan = '';
        $satuan    = '';
        foreach ($bahan as &$b) {
            if ($b['id'] === $id) {
                $b['stok']   = max(0, $b['stok'] + $delta);
                $b['status'] = $b['stok'] <= 0
                    ? 'Habis'
                    : ($b['stok'] <= ($b['minimum'] * 0.4)
                        ? 'Kritis'
                        : ($b['stok'] < $b['minimum'] ? 'Menipis' : 'Aman'));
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
            'sumber'     => $jenis . ($keterangan !== '' ? ' · ' . $keterangan : ''),
            'pelaku'     => $user['nama'] ?? 'Owner',
        ]);
        session()->set('mock_mutasi', $mutasi);

        return redirect()->to($redirectUrl)->with('success', 'Stok "' . $namaBahan . '" berhasil diperbarui.');
    }

    public function opnameFisik(int $id)
    {
        $stokFisik  = (float) $this->request->getPost('stok_fisik');
        $keterangan = trim((string) $this->request->getPost('keterangan'));

        if ($stokFisik < 0) {
            return redirect()->to('/stok?mode=tutup')->with('error', 'Jumlah stok fisik tidak boleh negatif.');
        }

        if (DbHelper::isReady()) {
            $user = session()->get('user');
            try {
                $hasil = (new StokService())->opnameFisik(
                    $id,
                    $stokFisik,
                    (int) ($user['id'] ?? 1),
                    $keterangan !== '' ? $keterangan : null
                );
            } catch (Throwable $e) {
                return redirect()->to('/stok?mode=tutup')->with('error', $e->getMessage());
            }

            if ((float) $hasil['selisih'] == 0.0) {
                $msg = 'Opname fisik "' . $hasil['nama'] . '" sesuai dengan stok sistem ('
                    . number_format((float) $hasil['stok_baru'], 2, ',', '.') . ' ' . $hasil['satuan'] . ').';
            } else {
                $sign = $hasil['selisih'] > 0 ? '+' : '';
                $msg  = 'Opname fisik "' . $hasil['nama'] . '" dicatat (selisih ' . $sign
                    . number_format((float) $hasil['selisih'], 2, ',', '.') . ' ' . $hasil['satuan']
                    . ', stok kini ' . number_format((float) $hasil['stok_baru'], 2, ',', '.') . ' ' . $hasil['satuan'] . ').';
            }
            if (! empty($hasil['menu_dinonaktifkan'])) {
                $msg .= ' Menu otomatis dinonaktifkan: ' . implode(', ', $hasil['menu_dinonaktifkan']) . '.';
            }
            if (! empty($hasil['menu_diaktifkan'])) {
                $msg .= ' Menu otomatis aktif kembali: ' . implode(', ', $hasil['menu_diaktifkan']) . '.';
            }

            return redirect()->to('/stok?mode=tutup')->with('success', $msg);
        }

        MockDataService::initSession();
        $bahan     = MockDataService::getBahan();
        $namaBahan = '';
        $satuan    = '';
        $selisih   = 0.0;
        foreach ($bahan as &$b) {
            if ($b['id'] === $id) {
                $selisih     = round($stokFisik - (float) $b['stok'], 2);
                $b['stok']   = round($stokFisik, 2);
                $b['status'] = $b['stok'] <= 0 ? 'Habis' : ($b['stok'] <= ($b['minimum'] * 0.4) ? 'Kritis' : ($b['stok'] < $b['minimum'] ? 'Menipis' : 'Aman'));
                $namaBahan   = $b['nama'];
                $satuan      = $b['satuan'];
                break;
            }
        }
        unset($b);
        session()->set('mock_bahan', $bahan);

        $user   = session()->get('user');
        $mutasi = MockDataService::getMutasi();
        array_unshift($mutasi, [
            'waktu'      => date('d M · H.i') . ' WIB',
            'keterangan' => $namaBahan . ' opname fisik -> ' . $stokFisik . ' ' . $satuan . ' (selisih ' . ($selisih >= 0 ? '+' : '') . $selisih . ')',
            'sumber'     => 'PENYESUAIAN · Opname Tutup Shift' . ($keterangan !== '' ? ' · ' . $keterangan : ''),
            'pelaku'     => $user['nama'] ?? 'Staf',
        ]);
        session()->set('mock_mutasi', $mutasi);

        return redirect()->to('/stok?mode=tutup')->with('success', 'Opname fisik "' . $namaBahan . '" berhasil dicatat.');
    }

    private function countAlertStatuses(array $bahanList): array
    {
        $habis   = 0;
        $kritis  = 0;
        $menipis = 0;
        foreach ($bahanList as $b) {
            $status = (string) ($b['status'] ?? '');
            if ($status === 'Habis') {
                $habis++;
            } elseif ($status === 'Kritis') {
                $kritis++;
            } elseif ($status === 'Menipis') {
                $menipis++;
            }
        }

        return [
            'total'   => $habis + $kritis + $menipis,
            'habis'   => $habis,
            'kritis'  => $kritis,
            'menipis' => $menipis,
        ];
    }

    private function loadBahanFromDatabase(string $search): array
    {
        (new StokService())->sinkronkanKetersediaanMenu(null, null, false);

        $bahanModel = new BahanBakuModel();
        if ($search !== '') {
            $bahanModel->like('nama', $search, 'both', null, true);
        }
        $bahanRows       = $bahanModel->orderBy('bahan_baku_id', 'ASC')->findAll();
        $resepDetailMap  = (new ResepMenuModel())->getResepDetailGroupedByBahan();
        $mutasiByBahanDb = (new RiwayatStokModel())->getMutasiGroupedByBahan(10);

        return array_map(static function (array $b) use ($resepDetailMap, $mutasiByBahanDb): array {
            $bid     = (int) $b['bahan_baku_id'];
            $stok    = (float) $b['stok_terkini'];
            $minimum = NavStatsService::ambangMinimum((string) $b['satuan']);
            $status  = $stok <= 0
                ? 'Habis'
                : ($stok <= ($minimum * 0.4) ? 'Kritis' : ($stok < $minimum ? 'Menipis' : 'Aman'));
            $kw      = self::keywordForBahan($b['nama']);

            $rawMenus        = $resepDetailMap[$bid] ?? [];
            $menuList        = [];
            $menuNames       = [];
            $estimasiMin     = null;
            $adaMenuKurang   = false;

            foreach ($rawMenus as $rm) {
                $takaran = (float) $rm['jumlah_dibutuhkan'];
                $porsi   = $takaran > 0 ? (int) floor($stok / $takaran) : null;
                $cukup   = $takaran <= 0 || $stok >= $takaran;
                if (! $cukup) {
                    $adaMenuKurang = true;
                }
                if ($porsi !== null) {
                    $estimasiMin = $estimasiMin === null ? $porsi : min($estimasiMin, $porsi);
                }
                $menuNames[] = $rm['nama'];
                $menuList[]  = [
                    'menu_id'        => (int) $rm['menu_id'],
                    'nama'           => $rm['nama'],
                    'kategori'       => $rm['kategori'],
                    'aktif'          => (bool) $rm['aktif'],
                    'takaran'        => $takaran,
                    'estimasi_porsi' => $porsi,
                    'stok_cukup'     => $cukup,
                ];
            }

            if ($adaMenuKurang && $status !== 'Habis') {
                $status = 'Kritis';
            }

            $menuCount = count($menuNames);
            if ($menuCount === 0) {
                $menuPreview = 'Belum terhubung ke resep';
            } elseif ($menuCount <= 2) {
                $menuPreview = implode(', ', $menuNames);
            } else {
                $menuPreview = implode(', ', array_slice($menuNames, 0, 2)) . ', +' . ($menuCount - 2) . ' lainnya';
            }

            $riwayatBahan = array_map(static function (array $rm): array {
                $delta = (float) $rm['jumlah_perubahan'];
                $sign  = $delta > 0 ? '+' : '';
                return [
                    'waktu'      => date('d M · H.i', strtotime((string) $rm['waktu_dibuat'])) . ' WIB',
                    'jenis'      => (string) $rm['jenis_perubahan'],
                    'delta'      => $delta,
                    'delta_text' => $sign . rtrim(rtrim(number_format($delta, 2, ',', '.'), '0'), ',') . ' ' . ($rm['satuan'] ?? ''),
                    'keterangan' => (string) ($rm['keterangan'] ?? '-'),
                    'pelaku'     => (string) ($rm['nama_pengguna'] ?? 'Sistem'),
                ];
            }, $mutasiByBahanDb[$bid] ?? []);

            return [
                'id'                 => $bid,
                'nama'               => $b['nama'],
                'stok'               => $stok,
                'minimum'            => $minimum,
                'satuan'             => $b['satuan'],
                'status'             => $status,
                'menu_terkait'       => ! empty($menuNames) ? implode(', ', $menuNames) : '-',
                'menu_preview'       => $menuPreview,
                'menu_count'         => $menuCount,
                'menu_list'          => $menuList,
                'estimasi_porsi_min' => $estimasiMin,
                'riwayat_bahan'      => $riwayatBahan,
                'keyword'            => $kw,
            ];
        }, $bahanRows);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, pagination: array<string, int>}
     */
    private function loadMutasiPaginatedFromDatabase(string $search, int $page, int $perPage = 10): array
    {
        $db      = \Config\Database::connect();
        $builder = $db->table('riwayat_stok rs')
            ->select('rs.*, b.nama AS nama_bahan, b.satuan, u.nama AS nama_pengguna')
            ->join('bahan_baku b', 'b.bahan_baku_id = rs.bahan_baku_id', 'left')
            ->join('pengguna u', 'u.pengguna_id = rs.pengguna_id', 'left');

        if ($search !== '') {
            $builder->groupStart()
                ->like('b.nama', $search, 'both', null, true)
                ->orLike('rs.keterangan', $search, 'both', null, true)
                ->groupEnd();
        }

        $total = (int) $builder->countAllResults(false);
        $meta  = UiHelper::buildPaginationMeta($total, $page, $perPage);

        $rows = $builder
            ->orderBy('rs.waktu_dibuat', 'DESC')
            ->orderBy('rs.riwayat_stok_id', 'DESC')
            ->limit($meta['perPage'], $meta['offset'])
            ->get()
            ->getResultArray();

        $mutasi = array_map(static function (array $m): array {
            $delta = (float) $m['jumlah_perubahan'];
            $sign  = $delta > 0 ? '+' : '';
            return [
                'waktu'      => date('d M · H.i', strtotime((string) $m['waktu_dibuat'])) . ' WIB',
                'keterangan' => ($m['nama_bahan'] ?? '-') . ' ' . $sign . rtrim(rtrim(number_format($delta, 2, ',', '.'), '0'), ',') . ' ' . ($m['satuan'] ?? ''),
                'sumber'     => $m['jenis_perubahan'] . ($m['keterangan'] ? ' · ' . $m['keterangan'] : ''),
                'pelaku'     => $m['nama_pengguna'] ?? 'Sistem',
            ];
        }, $rows);

        return [
            'items'      => $mutasi,
            'pagination' => $meta,
        ];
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
}
