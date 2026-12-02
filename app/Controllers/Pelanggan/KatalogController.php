<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\MenuModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\UiHelper;

class KatalogController extends BaseController
{
    public function index()
    {
        $search   = trim((string) $this->request->getGet('q'));
        $kategori = strtoupper((string) ($this->request->getGet('kategori') ?? 'SEMUA'));

        if (DbHelper::isReady()) {
            $rows  = (new MenuModel())->filterMenus(true, $kategori, $search);
            $menus = array_map(static function (array $m): array {
                return [
                    'id'        => (int) $m['menu_id'],
                    'nama'      => $m['nama'],
                    'kategori'  => $m['kategori'],
                    'harga'     => (int) $m['harga'],
                    'deskripsi' => (string) ($m['deskripsi'] ?? ''),
                    'foto_url'  => $m['foto_url'] ?? null,
                    'aktif'     => DbHelper::toBool($m['aktif']),
                ];
            }, $rows);
        } else {
            MockDataService::initSession();
            $menus = array_values(array_filter(MockDataService::getMenus(), static function ($m) use ($search, $kategori) {
                if (! $m['aktif']) {
                    return false;
                }
                if ($kategori !== 'SEMUA' && $m['kategori'] !== $kategori) {
                    return false;
                }
                if ($search !== '' && stripos($m['nama'], $search) === false) {
                    return false;
                }
                return true;
            }));
        }

        $cart     = session()->get('mock_cart') ?? [];
        $totalQty = 0;
        $totalRp  = 0;
        foreach ($cart as $item) {
            $totalQty += $item['qty'];
            $totalRp  += $item['qty'] * $item['harga'];
        }

        return view('pelanggan/katalog', [
            'title'       => 'Katalog Menu — Pojok UKM Tanjung Gading',
            'topbarRight' => 'Tanjung Gading',
            'activeTab'   => 'beranda',
            'menus'       => $menus,
            'search'      => $search,
            'kategori'    => $kategori,
            'cart'        => $cart,
            'totalQty'    => $totalQty,
            'totalRp'     => $totalRp,
        ]);
    }

    public function detail(int $id)
    {
        $menu = null;

        if (DbHelper::isReady()) {
            $row = (new MenuModel())->find($id);
            if ($row && DbHelper::toBool($row['aktif'])) {
                $menu = [
                    'id'        => (int) $row['menu_id'],
                    'nama'      => $row['nama'],
                    'kategori'  => $row['kategori'],
                    'harga'     => (int) $row['harga'],
                    'deskripsi' => (string) ($row['deskripsi'] ?? ''),
                    'foto_url'  => $row['foto_url'] ?? null,
                    'aktif'     => true,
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
            return redirect()->to('/pelanggan/katalog')->with('error', 'Menu tidak ditemukan atau sedang nonaktif.');
        }

        if (trim($menu['deskripsi']) === '') {
            $menu['deskripsi'] = $menu['kategori'] === 'KOPI'
                ? 'Racikan kopi segar pilihan Pojok UKM Tanjung Gading.'
                : 'Minuman non-kopi segar pilihan Pojok UKM Tanjung Gading.';
        }

        $cart   = session()->get('mock_cart') ?? [];
        $inCart = 0;
        foreach ($cart as $item) {
            if ((int) ($item['menu_id'] ?? 0) === $id) {
                $inCart += (int) ($item['qty'] ?? 0);
            }
        }

        return view('pelanggan/detail', [
            'title'         => $menu['nama'] . ' — Pojok UKM Tanjung Gading',
            'activeTab'     => 'beranda',
            'hideBottomNav' => true,
            'menu'          => $menu,
            'inCart'        => $inCart,
            'bahanUtama'    => UiHelper::bahanUtamaForMenu($menu['nama'], $menu['kategori']),
        ]);
    }

    public function addToCart()
    {
        $menuId    = (int) $this->request->getPost('menu_id');
        $qty       = max(1, min(99, (int) ($this->request->getPost('qty') ?? 1)));
        $action    = (string) $this->request->getPost('action');
        $foundMenu = null;

        if (DbHelper::isReady()) {
            $row = (new MenuModel())->find($menuId);
            if ($row && DbHelper::toBool($row['aktif'])) {
                $foundMenu = [
                    'id'    => (int) $row['menu_id'],
                    'nama'  => $row['nama'],
                    'harga' => (int) $row['harga'],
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
            return redirect()->back()->with('error', 'Menu tidak ditemukan atau sedang nonaktif.');
        }

        if ($action === 'buy_now') {
            session()->set('buy_now_item', [
                'menu_id' => $foundMenu['id'],
                'nama'    => $foundMenu['nama'],
                'harga'   => $foundMenu['harga'],
                'qty'     => $qty,
                'catatan' => '',
            ]);

            return redirect()->to('/pelanggan/checkout?mode=buy_now');
        }

        $cart    = session()->get('mock_cart') ?? [];
        $updated = false;
        foreach ($cart as &$item) {
            if ((int) ($item['menu_id'] ?? 0) === $menuId) {
                $item['qty'] = min(99, (int) ($item['qty'] ?? 0) + $qty);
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
            ->with('success', $foundMenu['nama'] . ($qty > 1 ? ' (' . $qty . '×)' : '') . ' ditambahkan ke keranjang.');
    }

    public function updateCart()
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
        }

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

            $buyNow['qty'] = min(99, $newQty);
            session()->set('buy_now_item', $buyNow);

            return redirect()->to('/pelanggan/checkout?mode=buy_now');
        }

        $cart    = session()->get('mock_cart') ?? [];
        $newCart = [];
        foreach ($cart as $item) {
            if ((int) ($item['menu_id'] ?? 0) === $menuId) {
                if ($remove) {
                    continue;
                }
                $item['qty'] = min(99, (int) ($item['qty'] ?? 1) + $delta);
            }
            if ((int) ($item['qty'] ?? 0) > 0) {
                $newCart[] = $item;
            }
        }

        session()->set('mock_cart', $newCart);
        return redirect()->to('/pelanggan/checkout');
    }
}
