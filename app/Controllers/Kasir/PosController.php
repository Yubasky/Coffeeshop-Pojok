<?php

namespace App\Controllers\Kasir;

use App\Controllers\BaseController;
use App\Models\MenuModel;
use App\Services\DbHelper;
use App\Services\JamOperasionalService;
use App\Services\MockDataService;
use App\Services\NavStatsService;
use App\Services\PesananService;
use App\Services\StokService;
use App\Services\UiHelper;
use Throwable;

class PosController extends BaseController
{
    public function index()
    {
        $kanalFilter  = (string) ($this->request->getGet('kanal') ?? 'Semua');
        $statusFilter = (string) ($this->request->getGet('status') ?? 'Semua');
        $search       = trim((string) $this->request->getGet('q'));
        $tanggalRaw   = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $tanggal      = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1) ? $tanggalRaw : '';
        $page         = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage      = 5;

        $viewParam = strtolower(trim((string) ($this->request->getGet('view') ?? '')));
        $hasQueueFilter = $this->request->getGet('tanggal') !== null
            || $this->request->getGet('kanal') !== null
            || $this->request->getGet('status') !== null
            || $this->request->getGet('q') !== null
            || $this->request->getGet('page') !== null;
        $viewMode = ($viewParam === 'antrean' || ($viewParam === '' && $hasQueueFilter)) ? 'antrean' : 'pos';

        if (DbHelper::isReady()) {
            $stokService = new StokService();
            $stokService->sinkronkanKetersediaanMenu(null, null, false);
            $shift    = NavStatsService::getActiveShiftSummary();
            $pesanan  = (new PesananService())->getDaftarPesananKasir($kanalFilter, $statusFilter, $search, $tanggal);
            $paged    = UiHelper::paginateArray($pesanan['orders'], $page, $perPage);
            $menuRows = (new MenuModel())->filterMenus(true, 'SEMUA', '');
            $stokMap  = $stokService->getStatusKetersediaanMenuMap();
            $menus    = [];
            foreach ($menuRows as $m) {
                $mid = (int) $m['menu_id'];
                if (isset($stokMap[$mid]) && ! $stokMap[$mid]['tersedia']) {
                    continue;
                }
                $menus[] = [
                    'id'       => $mid,
                    'nama'     => $m['nama'],
                    'kategori' => $m['kategori'],
                    'harga'    => (int) $m['harga'],
                    'foto_url' => $m['foto_url'] ?? null,
                    'aktif'    => true,
                ];
            }

            return view('kasir/pos', [
                'title'        => ($viewMode === 'antrean' ? 'Antrean Masuk' : 'POS Kasir') . ' — Pojok UKM Tanjung Gading',
                'staffTab'     => $viewMode === 'antrean' ? 'antrean' : 'pos',
                'viewMode'     => $viewMode,
                'shift'        => $shift,
                'orders'       => $paged['items'],
                'pagination'   => $paged['pagination'],
                'totalOrders'  => $pesanan['totalOrders'],
                'todayOrders'  => $pesanan['todayOrders'],
                'unpaidCount'  => NavStatsService::getUnpaidOrderCount(),
                'onlineCount'  => $pesanan['onlineCount'],
                'offlineCount' => $pesanan['offlineCount'],
                'kanalFilter'  => $kanalFilter,
                'statusFilter' => $statusFilter,
                'search'       => $search,
                'tanggal'      => $tanggal,
                'menus'        => $menus,
            ]);
        }

        MockDataService::initSession();

        $allOrders    = MockDataService::getOrders();
        $onlineCount  = count(array_filter($allOrders, static fn($o) => $o['kanal'] === 'Online'));
        $offlineCount = count(array_filter($allOrders, static fn($o) => $o['kanal'] === 'Offline'));

        $orders = array_values(array_filter($allOrders, static function ($o) use ($kanalFilter, $statusFilter, $search) {
            if ($kanalFilter !== 'Semua' && $o['kanal'] !== $kanalFilter) {
                return false;
            }
            if ($statusFilter !== 'Semua' && $o['status_bayar'] !== $statusFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = $o['nomor_pendek'] . ' ' . $o['kode'] . ' ' . $o['pelanggan'];
                if (stripos($haystack, $search) === false) {
                    return false;
                }
            }
            return true;
        }));

        $paged = UiHelper::paginateArray($orders, $page, $perPage);
        $shift = MockDataService::getShift();
        $menus = array_values(array_filter(MockDataService::getMenus(), static fn($m) => $m['aktif']));

        return view('kasir/pos', [
            'title'        => ($viewMode === 'antrean' ? 'Antrean Masuk' : 'POS Kasir') . ' — Pojok UKM Tanjung Gading',
            'staffTab'     => $viewMode === 'antrean' ? 'antrean' : 'pos',
            'viewMode'     => $viewMode,
            'shift'        => $shift,
            'orders'       => $paged['items'],
            'pagination'   => $paged['pagination'],
            'totalOrders'  => count($allOrders),
            'todayOrders'  => count($allOrders),
            'unpaidCount'  => NavStatsService::getUnpaidOrderCount(),
            'onlineCount'  => $onlineCount,
            'offlineCount' => $offlineCount,
            'kanalFilter'  => $kanalFilter,
            'statusFilter' => $statusFilter,
            'search'       => $search,
            'tanggal'      => $tanggal,
            'menus'        => $menus,
        ]);
    }

    public function storeOffline()
    {
        $jamOps = JamOperasionalService::getStatus();
        if (! $jamOps['buka']) {
            return redirect()->back()->with('error', $jamOps['pesan']);
        }

        $pelanggan = trim((string) $this->request->getPost('pelanggan'));
        if ($pelanggan === '') {
            $pelanggan = 'Pelanggan langsung';
        }
        $layanan = (string) ($this->request->getPost('layanan') ?? 'Minum di Tempat');
        if (! in_array($layanan, ['Minum di Tempat', 'Take Away'], true)) {
            $layanan = 'Minum di Tempat';
        }
        $catatan   = trim((string) $this->request->getPost('catatan'));
        $itemsJson = (string) $this->request->getPost('items_json');
        $items     = json_decode($itemsJson, true);

        if (! is_array($items) || empty($items)) {
            return redirect()->back()->with('error', 'Pilih minimal 1 minuman untuk membuat pesanan offline.');
        }

        if (mb_strlen($catatan) > 100) {
            return redirect()->back()->with('error', 'Catatan racikan maksimal 100 karakter.');
        }

        if (DbHelper::isReady()) {
            $user    = session()->get('user');
            $kasirId = (int) ($user['id'] ?? 0);

            try {
                $hasil = (new PesananService())->buatPesananKasir($kasirId, $pelanggan, $items, $catatan, $layanan, 'Tunai');
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->to('/kasir/pembayaran/' . $hasil['pesanan_id'])
                ->with('success', 'Pesanan langsung ' . $hasil['nomor_pesanan'] . ' dibuat. Silakan lanjutkan pembayaran.');
        }

        MockDataService::initSession();

        $total = 0;
        foreach ($items as $it) {
            $total += ((int) $it['qty']) * ((int) $it['harga']);
        }

        $orders = MockDataService::getOrders();
        $nextId = count($orders) + 1;
        $kode   = 'ORD-' . date('Ymd') . '-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);

        $createdTs = time();
        $batasTs   = $createdTs + PesananService::UNPAID_TIMEOUT_SECONDS;
        $newOrder  = [
            'id'               => $nextId,
            'kode'             => $kode,
            'nomor_pendek'     => '#' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT),
            'pelanggan'        => $pelanggan,
            'kanal'            => 'Offline',
            'layanan'          => $layanan,
            'status_bayar'     => 'Belum Dibayar',
            'metode'           => 'Tunai',
            'status_bar'       => 'Menunggu',
            'dikirim_barista'  => false,
            'waktu'            => date('H.i', $createdTs) . ' WIB',
            'waktu_dibuat_ts'  => $createdTs,
            'batas_bayar_ts'   => $batasTs,
            'batas_bayar_wib'  => date('H.i', $batasTs) . ' WIB',
            'sisa_detik_bayar' => PesananService::UNPAID_TIMEOUT_SECONDS,
            'durasi'           => '00:00',
            'total'            => $total,
            'catatan'          => $catatan,
            'items'            => $items,
        ];

        array_unshift($orders, $newOrder);
        session()->set('mock_orders', $orders);

        return redirect()->to('/kasir/pembayaran/' . $nextId)
            ->with('success', 'Pesanan offline ' . $newOrder['nomor_pendek'] . ' dibuat. Silakan lanjutkan pembayaran.');
    }
}
