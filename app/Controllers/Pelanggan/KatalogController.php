<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\MenuModel;
use App\Services\DbHelper;
use App\Services\JamOperasionalService;
use App\Services\MockDataService;
use App\Services\PesananService;
use App\Services\StokService;
use App\Services\UiHelper;

class KatalogController extends BaseController
{
    public function index()
    {
        $search   = trim((string) $this->request->getGet('q'));
        $kategori = strtoupper((string) ($this->request->getGet('kategori') ?? 'SEMUA'));

        if (DbHelper::isReady()) {
            $stokService = new StokService();
            $stokService->sinkronkanKetersediaanMenu(null, null, false);
            $stokMap = $stokService->getStatusKetersediaanMenuMap();
            $rows    = (new MenuModel())->filterMenus(null, $kategori, $search);

            $tersediaList      = [];
            $tidakTersediaList = [];
            foreach ($rows as $m) {
                $mid        = (int) $m['menu_id'];
                $aktif      = DbHelper::toBool($m['aktif']);
                $stokInfo   = $stokMap[$mid] ?? ['tersedia' => true, 'bahan_kurang' => [], 'estimasi_porsi' => null];
                $bisaDipesan = $aktif && $stokInfo['tersedia'];

                $item = [
                    'id'             => $mid,
                    'nama'           => $m['nama'],
                    'kategori'       => $m['kategori'],
                    'harga'          => (int) $m['harga'],
                    'deskripsi'      => (string) ($m['deskripsi'] ?? ''),
                    'foto_url'       => $m['foto_url'] ?? null,
                    'aktif'          => $aktif,
                    'tersedia'       => $bisaDipesan,
                    'estimasi_porsi' => $stokInfo['estimasi_porsi'],
                ];

                if ($bisaDipesan) {
                    $tersediaList[] = $item;
                } else {
                    $tidakTersediaList[] = $item;
                }
            }
            $menus = array_merge($tersediaList, $tidakTersediaList);
        } else {
            MockDataService::initSession();
            $tersediaList      = [];
            $tidakTersediaList = [];
            foreach (MockDataService::getMenus() as $m) {
                if ($kategori !== 'SEMUA' && $m['kategori'] !== $kategori) {
                    continue;
                }
                if ($search !== '' && stripos($m['nama'], $search) === false) {
                    continue;
                }
                $m['tersedia'] = ! empty($m['aktif']);
                if ($m['tersedia']) {
                    $tersediaList[] = $m;
                } else {
                    $tidakTersediaList[] = $m;
                }
            }
            $menus = array_merge($tersediaList, $tidakTersediaList);
        }

        $cart     = session()->get('mock_cart') ?? [];
        $totalQty = 0;
        $totalRp  = 0;
        foreach ($cart as $item) {
            $totalQty += (int) ($item['qty'] ?? 0);
            $totalRp  += (int) ($item['qty'] ?? 0) * (int) ($item['harga'] ?? 0);
        }

        return view('pelanggan/katalog', [
            'title'          => 'Katalog Menu — Pojok UKM Tanjung Gading',
            'topbarRight'    => 'Tanjung Gading',
            'activeTab'      => 'beranda',
            'menus'          => $menus,
            'search'         => $search,
            'kategori'       => $kategori,
            'cart'           => $cart,
            'totalQty'       => $totalQty,
            'totalRp'        => $totalRp,
            'maxCartQty'     => PesananService::MAX_TOTAL_CUPS_PER_ORDER,
            'jamOperasional' => JamOperasionalService::getStatus(),
        ]);
    }

    public function detail(int $id)
    {
        $menu = null;

        if (DbHelper::isReady()) {
            $stokService = new StokService();
            $stokService->sinkronkanKetersediaanMenu(null, null, false);
            $row      = (new MenuModel())->find($id);
            $stokMap  = $stokService->getStatusKetersediaanMenuMap();
            $stokInfo = $stokMap[$id] ?? ['tersedia' => true, 'estimasi_porsi' => null];
            if ($row && DbHelper::toBool($row['aktif']) && $stokInfo['tersedia']) {
                $menu = [
                    'id'             => (int) $row['menu_id'],
                    'nama'           => $row['nama'],
                    'kategori'       => $row['kategori'],
                    'harga'          => (int) $row['harga'],
                    'deskripsi'      => (string) ($row['deskripsi'] ?? ''),
                    'foto_url'       => $row['foto_url'] ?? null,
                    'aktif'          => true,
                    'estimasi_porsi' => $stokInfo['estimasi_porsi'],
                ];
            }
        } else {
            MockDataService::initSession();
            foreach (MockDataService::getMenus() as $m) {
                if ((int) $m['id'] === $id && $m['aktif']) {
                    $menu = [
                        'id'        => (int) $m['id'],
                        'nama'      => $m['nama'],
                        'kategori'  => $m['kategori'],
                        'harga'     => (int) $m['harga'],
                        'deskripsi' => (string) ($m['deskripsi'] ?? ''),
                        'foto_url'  => $m['foto_url'] ?? null,
                        'aktif'     => true,
                    ];
                    break;
                }
            }
        }

        if (! $menu) {
            return redirect()->to('/pelanggan/katalog')->with('error', 'Menu sedang tidak tersedia atau bahan bakunya habis.');
        }

        if (trim($menu['deskripsi']) === '') {
            $menu['deskripsi'] = $menu['kategori'] === 'KOPI'
                ? 'Racikan kopi segar pilihan Pojok UKM Tanjung Gading.'
                : 'Minuman non-kopi segar pilihan Pojok UKM Tanjung Gading.';
        }

        $cart         = session()->get('mock_cart') ?? [];
        $inCart       = 0;
        $cartTotalQty = 0;
        foreach ($cart as $item) {
            $q = (int) ($item['qty'] ?? 0);
            $cartTotalQty += $q;
            if ((int) ($item['menu_id'] ?? 0) === $id) {
                $inCart += $q;
            }
        }

        return view('pelanggan/detail', [
            'title'          => $menu['nama'] . ' — Pojok UKM Tanjung Gading',
            'activeTab'      => 'beranda',
            'hideBottomNav'  => true,
            'menu'           => $menu,
            'inCart'         => $inCart,
            'cartTotalQty'   => $cartTotalQty,
            'maxCartQty'     => PesananService::MAX_TOTAL_CUPS_PER_ORDER,
            'jamOperasional' => JamOperasionalService::getStatus(),
            'bahanUtama'     => UiHelper::bahanUtamaForMenu($menu['nama'], $menu['kategori']),
        ]);
    }

    public function addToCart()
    {
        $jamOps = JamOperasionalService::getStatus();
        if (! $jamOps['buka']) {
            return redirect()->back()->with('error', $jamOps['pesan']);
        }

        $maxQty    = PesananService::MAX_TOTAL_CUPS_PER_ORDER;
        $menuId    = (int) $this->request->getPost('menu_id');
        $qty       = max(1, (int) ($this->request->getPost('qty') ?? 1));
        $action    = (string) $this->request->getPost('action');
        $foundMenu = null;

        if ($qty > $maxQty) {
            return redirect()->back()->with('error', 'Maksimal ' . $maxQty . ' minuman per pesanan pelanggan.');
        }

        if (DbHelper::isReady()) {
            $stokService = new StokService();
            $stokService->sinkronkanKetersediaanMenu(null, null, false);
            $row      = (new MenuModel())->find($menuId);
            $stokMap  = $stokService->getStatusKetersediaanMenuMap();
            $stokInfo = $stokMap[$menuId] ?? ['tersedia' => true, 'estimasi_porsi' => null];
            if ($row && DbHelper::toBool($row['aktif']) && $stokInfo['tersedia']) {
                $foundMenu = [
                    'id'             => (int) $row['menu_id'],
                    'nama'           => $row['nama'],
                    'harga'          => (int) $row['harga'],
                    'estimasi_porsi' => $stokInfo['estimasi_porsi'],
                ];
            }
        } else {
            MockDataService::initSession();
            foreach (MockDataService::getMenus() as $m) {
                if ($m['id'] === $menuId && $m['aktif']) {
                    $foundMenu = $m;
                    break;
                }
            }
        }

        if (! $foundMenu) {
            return redirect()->to('/pelanggan/katalog')->with('error', 'Menu sedang tidak tersedia atau bahan bakunya habis.');
        }

        $estimasiPorsi = $foundMenu['estimasi_porsi'] ?? null;

        if ($action === 'buy_now') {
            if ($estimasiPorsi !== null && $qty > $estimasiPorsi) {
                return redirect()->back()->with('error', 'Stok bahan untuk "' . $foundMenu['nama'] . '" saat ini hanya cukup untuk ' . $estimasiPorsi . ' cup.');
            }
            session()->set('buy_now_item', [
                'menu_id' => $foundMenu['id'],
                'nama'    => $foundMenu['nama'],
                'harga'   => $foundMenu['harga'],
                'qty'     => min($maxQty, $qty),
                'catatan' => '',
            ]);

            return redirect()->to('/pelanggan/checkout?mode=buy_now');
        }

        $cart         = session()->get('mock_cart') ?? [];
        $currentTotal = 0;
        $currentMenu  = 0;
        foreach ($cart as $ci) {
            $q = (int) ($ci['qty'] ?? 0);
            $currentTotal += $q;
            if ((int) ($ci['menu_id'] ?? 0) === $menuId) {
                $currentMenu += $q;
            }
        }

        if (($currentTotal + $qty) > $maxQty) {
            $sisa = max(0, $maxQty - $currentTotal);
            $msg  = $sisa === 0
                ? 'Keranjang sudah mencapai batas maksimal ' . $maxQty . ' minuman per pesanan. Silakan checkout atau kurangi item di keranjang.'
                : 'Maksimal ' . $maxQty . ' minuman per pesanan pelanggan. Sisa kuota keranjang Anda tinggal ' . $sisa . ' minuman.';
            return redirect()->back()->with('error', $msg);
        }

        if ($estimasiPorsi !== null && ($currentMenu + $qty) > $estimasiPorsi) {
            return redirect()->back()->with('error', 'Stok bahan untuk "' . $foundMenu['nama'] . '" saat ini hanya mencukupi maksimal ' . $estimasiPorsi . ' cup.');
        }

        $updated = false;
        foreach ($cart as &$item) {
            if ((int) ($item['menu_id'] ?? 0) === $menuId) {
                $item['qty'] = min($maxQty, (int) ($item['qty'] ?? 0) + $qty);
                $updated     = true;
                break;
            }
        }
        unset($item);

        if (! $updated) {
            $cart[] = [
                'menu_id' => $foundMenu['id'],
                'nama'    => $foundMenu['nama'],
                'harga'   => $foundMenu['harga'],
                'qty'     => $qty,
                'catatan' => '',
            ];
        }

        session()->set('mock_cart', $cart);

        return redirect()->to('/pelanggan/menu/' . $foundMenu['id'])
            ->with('success', $foundMenu['nama'] . ($qty > 1 ? ' (' . $qty . '×)' : '') . ' ditambahkan ke keranjang (' . ($currentTotal + $qty) . '/' . $maxQty . ' cup).');
    }

    public function updateCart()
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
        }

        $maxQty = PesananService::MAX_TOTAL_CUPS_PER_ORDER;
        $menuId = (int) $this->request->getPost('menu_id');
        $delta  = (int) $this->request->getPost('delta');
        $mode   = (string) ($this->request->getPost('mode') ?? 'cart') === 'buy_now' ? 'buy_now' : 'cart';
        $remove = (string) ($this->request->getPost('remove') ?? '') === '1';

        if ($mode === 'buy_now') {
            $buyNow = session()->get('buy_now_item');
            if (! is_array($buyNow) || (int) ($buyNow['menu_id'] ?? 0) !== $menuId) {
                return redirect()->to('/pelanggan/katalog');
            }

            if ($remove) {
                session()->remove('buy_now_item');
                return redirect()->to('/pelanggan/katalog');
            }

            $newQty = (int) ($buyNow['qty'] ?? 1) + $delta;
            if ($newQty <= 0) {
                session()->remove('buy_now_item');
                return redirect()->to('/pelanggan/katalog');
            }

            if ($newQty > $maxQty) {
                return redirect()->to('/pelanggan/checkout?mode=buy_now')
                    ->with('error', 'Maksimal ' . $maxQty . ' minuman per pesanan pelanggan.');
            }

            $buyNow['qty'] = $newQty;
            session()->set('buy_now_item', $buyNow);

            return redirect()->to('/pelanggan/checkout?mode=buy_now');
        }

        $cart         = session()->get('mock_cart') ?? [];
        $currentTotal = 0;
        foreach ($cart as $ci) {
            $currentTotal += (int) ($ci['qty'] ?? 0);
        }

        if (! $remove && $delta > 0 && ($currentTotal + $delta) > $maxQty) {
            return redirect()->to('/pelanggan/checkout')
                ->with('error', 'Maksimal ' . $maxQty . ' minuman di keranjang per pesanan pelanggan.');
        }

        $newCart = [];
        foreach ($cart as $item) {
            if ((int) ($item['menu_id'] ?? 0) === $menuId) {
                if ($remove) {
                    continue;
                }
                $item['qty'] = min($maxQty, (int) ($item['qty'] ?? 1) + $delta);
            }
            if ((int) ($item['qty'] ?? 0) > 0) {
                $newCart[] = $item;
            }
        }

        session()->set('mock_cart', $newCart);
        return redirect()->to('/pelanggan/checkout');
    }
}
