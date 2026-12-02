<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\LogAktivitasModel;
use App\Models\MenuModel;
use App\Models\PenggunaModel;
use App\Services\DbHelper;
use App\Services\JamOperasionalService;
use App\Services\MockDataService;
use App\Services\PesananService;
use App\Services\StokService;
use App\Services\UiHelper;
use Throwable;

class PesananController extends BaseController
{
    public function checkout()
    {
        $mode = $this->request->getGet('mode') === 'buy_now' ? 'buy_now' : 'cart';

        if ($mode === 'buy_now') {
            $rawItem = session()->get('buy_now_item');
            $cart    = $this->validateCartItems(is_array($rawItem) ? [$rawItem] : []);
            if (empty($cart)) {
                session()->remove('buy_now_item');
                return redirect()->to('/pelanggan/katalog')->with('error', 'Item Beli Sekarang tidak tersedia.');
            }
            session()->set('buy_now_item', $cart[0]);
        } else {
            if (DbHelper::isReady()) {
                $rawCart = session()->get('mock_cart') ?? [];
                $cart    = $this->validateCartItems($rawCart);
                session()->set('mock_cart', $cart);
            } else {
                MockDataService::initSession();
                $cart = MockDataService::getCart();
            }
        }

        $totalQty = 0;
        $totalRp  = 0;
        foreach ($cart as $item) {
            $totalQty += $item['qty'];
            $totalRp  += $item['qty'] * $item['harga'];
        }

        return view('pelanggan/checkout', [
            'title'          => ($mode === 'buy_now' ? 'Beli Sekarang' : 'Keranjang & Checkout') . ' — Pojok UKM Tanjung Gading',
            'topbarRight'    => 'Checkout',
            'activeTab'      => '',
            'activeTopbar'   => $mode === 'cart' ? 'keranjang' : '',
            'checkoutMode'   => $mode,
            'cart'           => $cart,
            'totalQty'       => $totalQty,
            'totalRp'        => $totalRp,
            'maxCartQty'     => PesananService::MAX_TOTAL_CUPS_PER_ORDER,
            'jamOperasional' => JamOperasionalService::getStatus(),
        ]);
    }

    public function store()
    {
        $jamOps = JamOperasionalService::getStatus();
        if (! $jamOps['buka']) {
            return redirect()->back()->with('error', $jamOps['pesan']);
        }

        $mode    = $this->request->getPost('mode') === 'buy_now' ? 'buy_now' : 'cart';
        $catatan = trim((string) $this->request->getPost('catatan'));
        if (mb_strlen($catatan) > 100) {
            return redirect()->back()->with('error', 'Catatan racikan maksimal 100 karakter.');
        }

        $layanan = (string) ($this->request->getPost('layanan') ?? 'Minum di Tempat');
        if (! in_array($layanan, ['Minum di Tempat', 'Take Away'], true)) {
            $layanan = 'Minum di Tempat';
        }

        $metodeRaw = (string) ($this->request->getPost('metode') ?? 'QRIS');
        $metode    = UiHelper::normalizePaymentMethod($metodeRaw) ?? 'QRIS';

        if (DbHelper::isReady()) {
            if ($mode === 'buy_now') {
                $rawItem = session()->get('buy_now_item');
                $cart    = is_array($rawItem) ? [$rawItem] : [];
            } else {
                $cart = session()->get('mock_cart') ?? [];
            }

            if (empty($cart)) {
                return redirect()->to('/pelanggan/katalog')->with('error', 'Keranjang Anda masih kosong.');
            }

            $user        = session()->get('user');
            $pelangganId = (int) ($user['id'] ?? 0);
            $nama        = (string) ($user['nama'] ?? 'Pelanggan');

            try {
                $hasil = (new PesananService())->buatPesananMandiri($pelangganId, $nama, $cart, $catatan, $layanan, $metode);
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            if ($mode === 'buy_now') {
                session()->remove('buy_now_item');
            } else {
                session()->set('mock_cart', []);
            }

            return redirect()->to('/pelanggan/status/' . $hasil['nomor_pesanan'])
                ->with('success', 'Pesanan ' . $hasil['nomor_pesanan'] . ' berhasil dibuat. Silakan selesaikan pembayaran di kasir.');
        }

        MockDataService::initSession();
        if ($mode === 'buy_now') {
            $rawItem = session()->get('buy_now_item');
            $cart    = is_array($rawItem) ? [$rawItem] : [];
        } else {
            $cart = MockDataService::getCart();
        }

        if (empty($cart)) {
            return redirect()->to('/pelanggan/katalog')->with('error', 'Keranjang Anda masih kosong.');
        }

        $totalCup = 0;
        foreach ($cart as $c) {
            $totalCup += (int) ($c['qty'] ?? 0);
        }
        if ($totalCup > PesananService::MAX_TOTAL_CUPS_PER_ORDER) {
            return redirect()->back()->with(
                'error',
                'Total pesanan mandiri maksimal ' . PesananService::MAX_TOTAL_CUPS_PER_ORDER . ' cup per transaksi. Untuk pesanan lebih besar, silakan pesan langsung di kasir.'
            );
        }

        $orders      = MockDataService::getOrders();
        $unpaidCount = count(array_filter(
            $orders,
            static fn(array $o): bool => ($o['status_bayar'] ?? '') !== 'Lunas' && ($o['status_bar'] ?? '') !== 'Dibatalkan'
        ));
        if ($unpaidCount >= PesananService::MAX_UNPAID_ORDERS_PER_CUSTOMER) {
            return redirect()->back()->with(
                'error',
                'Anda masih memiliki ' . $unpaidCount . ' pesanan yang belum dibayar (maksimal ' . PesananService::MAX_UNPAID_ORDERS_PER_CUSTOMER . '). Selesaikan pembayaran atau batalkan salah satu pesanan terlebih dahulu.'
            );
        }

        $lastOrderTs = (int) (session()->get('last_order_ts') ?? 0);
        if ($lastOrderTs > 0 && (time() - $lastOrderTs) < PesananService::ORDER_COOLDOWN_SECONDS) {
            $sisa = max(1, PesananService::ORDER_COOLDOWN_SECONDS - (time() - $lastOrderTs));
            return redirect()->back()->with('error', 'Mohon tunggu ' . $sisa . ' detik sebelum membuat pesanan baru.');
        }

        $layanan = (string) ($this->request->getPost('layanan') ?? 'Minum di Tempat');
        if (! in_array($layanan, ['Minum di Tempat', 'Take Away'], true)) {
            $layanan = 'Minum di Tempat';
        }

        $metode  = UiHelper::normalizePaymentMethod((string) ($this->request->getPost('metode') ?? 'QRIS')) ?? 'QRIS';
        $totalRp = 0;
        $items   = [];
        foreach ($cart as $c) {
            $totalRp += $c['qty'] * $c['harga'];
            $items[]  = ['nama' => $c['nama'], 'qty' => $c['qty'], 'harga' => $c['harga']];
        }

        $nextId = count($orders) + 1;
        $kode   = 'ORD-' . date('Ymd') . '-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
        $user   = session()->get('user');

        $newOrder = [
            'id'              => $nextId,
            'kode'            => $kode,
            'nomor_pendek'    => '#' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT),
            'pelanggan'       => $user['nama'] ?? 'Pelanggan',
            'kanal'           => 'Online',
            'layanan'         => $layanan,
            'status_bayar'    => 'Belum Dibayar',
            'metode'          => $metode,
            'status_bar'      => 'Menunggu',
            'dikirim_barista' => false,
            'waktu'           => date('H.i') . ' WIB',
            'durasi'          => '00:00',
            'total'           => $totalRp,
            'catatan'         => $catatan,
            'items'           => $items,
        ];

        array_unshift($orders, $newOrder);
        session()->set('mock_orders', $orders);
        session()->set('last_order_ts', time());
        if ($mode === 'buy_now') {
            session()->remove('buy_now_item');
        } else {
            session()->set('mock_cart', []);
        }

        return redirect()->to('/pelanggan/status/' . $kode)
            ->with('success', 'Pesanan ' . $kode . ' berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    public function status(?string $kodePesanan = null)
    {
        $isListMode = ($kodePesanan === null || trim($kodePesanan) === '');

        if ($isListMode) {
            if (DbHelper::isReady()) {
                $user        = session()->get('user');
                $pelangganId = (int) ($user['id'] ?? 0);
                $orders      = (new PesananService())->getPesananPelanggan($pelangganId, 50);
            } else {
                MockDataService::initSession();
                $orders = MockDataService::getOrders();
            }

            $counts = [
                'semua'       => count($orders),
                'belum_bayar' => 0,
                'diproses'    => 0,
                'selesai'     => 0,
                'dibatalkan'  => 0,
            ];
            foreach ($orders as $o) {
                $key = UiHelper::orderStatusMeta($o)['key'];
                if (isset($counts[$key])) {
                    $counts[$key]++;
                }
            }

            $allowedFilters = ['semua', 'belum_bayar', 'diproses', 'selesai', 'dibatalkan'];
            $filter         = strtolower(trim((string) ($this->request->getGet('filter') ?? 'semua')));
            if (! in_array($filter, $allowedFilters, true)) {
                $filter = 'semua';
            }

            $filteredOrders = $filter === 'semua'
                ? $orders
                : array_values(array_filter(
                    $orders,
                    static fn(array $o): bool => UiHelper::orderStatusMeta($o)['key'] === $filter
                ));

            return view('pelanggan/pesanan', [
                'title'     => 'Pesanan Saya — Pojok UKM Tanjung Gading',
                'activeTab' => 'pesanan',
                'orders'    => $filteredOrders,
                'counts'    => $counts,
                'filter'    => $filter,
            ]);
        }

        if (DbHelper::isReady()) {
            $user        = session()->get('user');
            $pelangganId = (int) ($user['id'] ?? 0);
            $order       = (new PesananService())->getPesananByNomor($kodePesanan);

            if (! $order) {
                return redirect()->to('/pelanggan/status')->with('error', 'Pesanan "' . $kodePesanan . '" tidak ditemukan.');
            }

            // BR-09 / FR-11: Pelanggan hanya boleh mengakses pesanannya sendiri
            if ((int) ($order['dibuat_oleh_id'] ?? 0) !== $pelangganId) {
                (new LogAktivitasModel())->catat(
                    $pelangganId,
                    'AKSES_DITOLAK',
                    'pesanan',
                    (int) $order['id'],
                    ['nomor_pesanan' => $kodePesanan, 'peran' => $user['role'] ?? 'PELANGGAN'],
                    'Pelanggan mencoba mengakses pesanan milik akun lain (' . $kodePesanan . ')'
                );

                return $this->response
                    ->setStatusCode(403)
                    ->setBody(view('errors/html/error_403', [
                        'role' => $user['role'] ?? 'PELANGGAN',
                        'path' => 'pelanggan/status/' . $kodePesanan,
                    ]));
            }

            return view('pelanggan/status', [
                'title'       => 'Detail Pesanan — Pojok UKM Tanjung Gading',
                'topbarRight' => 'Detail pesanan',
                'activeTab'   => 'pesanan',
                'order'       => $order,
            ]);
        }

        MockDataService::initSession();
        $orders = MockDataService::getOrders();
        $order  = null;
        foreach ($orders as $o) {
            if ($o['kode'] === $kodePesanan) {
                $order = $o;
                break;
            }
        }

        if (! $order) {
            return redirect()->to('/pelanggan/status')->with('error', 'Pesanan "' . $kodePesanan . '" tidak ditemukan.');
        }

        return view('pelanggan/status', [
            'title'       => 'Detail Pesanan — Pojok UKM Tanjung Gading',
            'topbarRight' => 'Detail pesanan',
            'activeTab'   => 'pesanan',
            'order'       => $order,
        ]);
    }

    public function batal(string $kodePesanan)
    {
        $alasan = trim((string) ($this->request->getPost('alasan') ?? ''));
        if ($alasan === '') {
            $alasan = 'Dibatalkan sendiri oleh pelanggan';
        }

        if (DbHelper::isReady()) {
            $user        = session()->get('user');
            $pelangganId = (int) ($user['id'] ?? 0);
            $service     = new PesananService();
            $order       = $service->getPesananByNomor($kodePesanan);

            if (! $order) {
                return redirect()->to('/pelanggan/status')->with('error', 'Pesanan tidak ditemukan.');
            }

            if ((int) ($order['dibuat_oleh_id'] ?? 0) !== $pelangganId) {
                (new LogAktivitasModel())->catat(
                    $pelangganId,
                    'AKSES_DITOLAK',
                    'pesanan',
                    (int) $order['id'],
                    ['nomor_pesanan' => $kodePesanan, 'peran' => $user['role'] ?? 'PELANGGAN'],
                    'Pelanggan mencoba membatalkan pesanan milik akun lain (' . $kodePesanan . ')'
                );

                return $this->response
                    ->setStatusCode(403)
                    ->setBody(view('errors/html/error_403', [
                        'role' => $user['role'] ?? 'PELANGGAN',
                        'path' => 'pelanggan/status/' . $kodePesanan . '/batal',
                    ]));
            }

            try {
                $service->batalkanPesananPelanggan((int) $order['id'], $pelangganId, $alasan);
            } catch (Throwable $e) {
                return redirect()->to('/pelanggan/status/' . $kodePesanan)->with('error', $e->getMessage());
            }

            return redirect()->to('/pelanggan/status/' . $kodePesanan)
                ->with('success', 'Pesanan ' . $kodePesanan . ' berhasil dibatalkan.');
        }

        MockDataService::initSession();
        $orders = MockDataService::getOrders();
        $found  = false;

        foreach ($orders as &$o) {
            if ($o['kode'] === $kodePesanan) {
                if (($o['status_bayar'] ?? '') === 'Lunas' || ($o['status_bar'] ?? '') === 'Dibatalkan') {
                    return redirect()->to('/pelanggan/status/' . $kodePesanan)
                        ->with('error', 'Pesanan ini tidak dapat dibatalkan.');
                }
                $o['status_bar']        = 'Dibatalkan';
                $o['alasan_pembatalan'] = $alasan;
                $found                  = true;
                break;
            }
        }
        unset($o);

        if (! $found) {
            return redirect()->to('/pelanggan/status')->with('error', 'Pesanan tidak ditemukan.');
        }

        session()->set('mock_orders', $orders);
        $user = session()->get('user');
        MockDataService::addAudit(($user['nama'] ?? 'Pelanggan') . ' / PELANGGAN', 'Batalkan Pesanan Sendiri', $kodePesanan . ' (' . $alasan . ')');

        return redirect()->to('/pelanggan/status/' . $kodePesanan)
            ->with('success', 'Pesanan ' . $kodePesanan . ' berhasil dibatalkan.');
    }

    public function akun()
    {
        if (DbHelper::isReady()) {
            $user        = session()->get('user') ?? ['id' => 0, 'nama' => 'Pelanggan', 'username' => 'pelanggan', 'role' => 'PELANGGAN'];
            $pelangganId = (int) ($user['id'] ?? 0);
            $orders      = (new PesananService())->getPesananPelanggan($pelangganId, 3);

            return view('pelanggan/akun', [
                'title'       => 'Akun Pelanggan — Pojok UKM Tanjung Gading',
                'topbarRight' => 'Akun saya',
                'activeTab'   => 'akun',
                'user'        => $user,
                'orders'      => $orders,
            ]);
        }

        MockDataService::initSession();
        $user   = session()->get('user') ?? ['nama' => 'Pelanggan', 'username' => 'pelanggan', 'role' => 'PELANGGAN'];
        $orders = array_slice(MockDataService::getOrders(), 0, 3);

        return view('pelanggan/akun', [
            'title'       => 'Akun Pelanggan — Pojok UKM Tanjung Gading',
            'topbarRight' => 'Akun saya',
            'activeTab'   => 'akun',
            'user'        => $user,
            'orders'      => $orders,
        ]);
    }

    public function ubahPassword()
    {
        $currentPassword = (string) $this->request->getPost('current_password');
        $newPassword     = (string) $this->request->getPost('new_password');
        $confirmPassword = (string) $this->request->getPost('confirm_password');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            return redirect()->to('/pelanggan/akun')
                ->with('error', 'Semua kolom kata sandi wajib diisi.')
                ->with('password_open', true);
        }

        if (strlen($newPassword) < 8) {
            return redirect()->to('/pelanggan/akun')
                ->with('error', 'Kata sandi baru minimal 8 karakter.')
                ->with('password_open', true);
        }

        if ($newPassword !== $confirmPassword) {
            return redirect()->to('/pelanggan/akun')
                ->with('error', 'Konfirmasi kata sandi baru tidak cocok.')
                ->with('password_open', true);
        }

        if ($newPassword === $currentPassword) {
            return redirect()->to('/pelanggan/akun')
                ->with('error', 'Kata sandi baru harus berbeda dari kata sandi saat ini.')
                ->with('password_open', true);
        }

        if (DbHelper::isReady()) {
            $user        = session()->get('user');
            $pelangganId = (int) ($user['id'] ?? 0);

            $penggunaModel = new PenggunaModel();
            $userRow       = $penggunaModel->find($pelangganId);

            if (! $userRow || ! password_verify($currentPassword, (string) $userRow['password_hash'])) {
                return redirect()->to('/pelanggan/akun')
                    ->with('error', 'Kata sandi saat ini tidak sesuai.')
                    ->with('password_open', true);
            }

            $penggunaModel->update($pelangganId, [
                'password_hash'    => password_hash($newPassword, PASSWORD_BCRYPT),
                'waktu_diperbarui' => date('Y-m-d H:i:sP'),
            ]);

            (new LogAktivitasModel())->catat(
                $pelangganId,
                'UBAH_PASSWORD',
                'pengguna',
                $pelangganId,
                ['username' => $userRow['username'], 'peran' => $userRow['peran']],
                'Pelanggan mengubah kata sandi akun sendiri'
            );

            return redirect()->to('/pelanggan/akun')
                ->with('success', 'Kata sandi berhasil diperbarui.');
        }

        MockDataService::initSession();
        $user = session()->get('user') ?? ['nama' => 'Pelanggan', 'username' => 'pelanggan'];
        MockDataService::addAudit(
            ($user['nama'] ?? 'Pelanggan') . ' / PELANGGAN',
            'UBAH_PASSWORD',
            $user['username'] ?? 'pelanggan'
        );

        return redirect()->to('/pelanggan/akun')
            ->with('success', 'Kata sandi berhasil diperbarui (mode simulasi).');
    }

    private function validateCartItems(array $rawItems): array
    {
        if (empty($rawItems)) {
            return [];
        }

        $maxQty = PesananService::MAX_TOTAL_CUPS_PER_ORDER;
        $valid  = [];
        $used   = 0;
        if (DbHelper::isReady()) {
            $stokService = new StokService();
            $stokService->sinkronkanKetersediaanMenu(null, null, false);
            $stokMap   = $stokService->getStatusKetersediaanMenuMap();
            $menuModel = new MenuModel();
            foreach ($rawItems as $item) {
                $mid      = (int) ($item['menu_id'] ?? 0);
                $m        = $menuModel->find($mid);
                $stokInfo = $stokMap[$mid] ?? ['tersedia' => true];
                if ($m && DbHelper::toBool($m['aktif']) && $stokInfo['tersedia']) {
                    $sisa = $maxQty - $used;
                    if ($sisa <= 0) {
                        break;
                    }
                    $qty = max(1, min($sisa, (int) ($item['qty'] ?? 1)));
                    $used += $qty;
                    $valid[] = [
                        'menu_id' => $mid,
                        'nama'    => $m['nama'],
                        'harga'   => (int) $m['harga'],
                        'qty'     => $qty,
                        'catatan' => (string) ($item['catatan'] ?? ''),
                    ];
                }
            }
            return $valid;
        }

        MockDataService::initSession();
        $menusById = [];
        foreach (MockDataService::getMenus() as $m) {
            if (! empty($m['aktif'])) {
                $menusById[(int) $m['id']] = $m;
            }
        }
        foreach ($rawItems as $item) {
            $m = $menusById[(int) ($item['menu_id'] ?? 0)] ?? null;
            if ($m) {
                $sisa = $maxQty - $used;
                if ($sisa <= 0) {
                    break;
                }
                $qty = max(1, min($sisa, (int) ($item['qty'] ?? 1)));
                $used += $qty;
                $valid[] = [
                    'menu_id' => (int) $m['id'],
                    'nama'    => $m['nama'],
                    'harga'   => (int) $m['harga'],
                    'qty'     => $qty,
                    'catatan' => (string) ($item['catatan'] ?? ''),
                ];
            }
        }
        return $valid;
    }
}
