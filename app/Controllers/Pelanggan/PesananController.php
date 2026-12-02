<?php

namespace App\Controllers\Pelanggan;

use App\Controllers\BaseController;
use App\Models\LogAktivitasModel;
use App\Models\MenuModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\PesananService;
use Throwable;

class PesananController extends BaseController
{
    public function checkout()
    {
        if (DbHelper::isReady()) {
            $cart      = session()->get('mock_cart') ?? [];
            $validCart = [];
            if (! empty($cart)) {
                $menuModel = new MenuModel();
                foreach ($cart as $item) {
                    $m = $menuModel->find((int) ($item['menu_id'] ?? 0));
                    if ($m && DbHelper::toBool($m['aktif'])) {
                        $validCart[] = [
                            'menu_id' => (int) $m['menu_id'],
                            'nama'    => $m['nama'],
                            'harga'   => (int) $m['harga'],
                            'qty'     => max(1, min(99, (int) ($item['qty'] ?? 1))),
                            'catatan' => (string) ($item['catatan'] ?? ''),
                        ];
                    }
                }
                session()->set('mock_cart', $validCart);
            }
            $cart = $validCart;
        } else {
            MockDataService::initSession();
            $cart = MockDataService::getCart();
        }

        $totalQty = 0;
        $totalRp  = 0;
        foreach ($cart as $item) {
            $totalQty += $item['qty'];
            $totalRp  += $item['qty'] * $item['harga'];
        }

        return view('pelanggan/checkout', [
            'title'        => 'Checkout — Pojok UKM Tanjung Gading',
            'topbarRight'  => 'Checkout',
            'activeTab'    => 'pesanan',
            'activeTopbar' => 'keranjang',
            'cart'         => $cart,
            'totalQty'     => $totalQty,
            'totalRp'      => $totalRp,
        ]);
    }

    public function store()
    {
        $catatan = trim((string) $this->request->getPost('catatan'));
        if (mb_strlen($catatan) > 100) {
            return redirect()->back()->with('error', 'Catatan racikan maksimal 100 karakter.');
        }

        if (DbHelper::isReady()) {
            $cart = session()->get('mock_cart') ?? [];
            if (empty($cart)) {
                return redirect()->to('/pelanggan/katalog')->with('error', 'Keranjang Anda masih kosong.');
            }

            $user        = session()->get('user');
            $pelangganId = (int) ($user['id'] ?? 0);
            $nama        = (string) ($user['nama'] ?? 'Pelanggan');

            try {
                $hasil = (new PesananService())->buatPesananMandiri($pelangganId, $nama, $cart, $catatan);
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            session()->set('mock_cart', []);

            return redirect()->to('/pelanggan/status/' . $hasil['nomor_pesanan'])
                ->with('success', 'Pesanan ' . $hasil['nomor_pesanan'] . ' berhasil dibuat. Silakan selesaikan pembayaran di kasir.');
        }

        MockDataService::initSession();
        $cart = MockDataService::getCart();

        if (empty($cart)) {
            return redirect()->to('/pelanggan/katalog')->with('error', 'Keranjang Anda masih kosong.');
        }

        $layanan = (string) ($this->request->getPost('layanan') ?? 'Minum di Tempat');
        if (! in_array($layanan, ['Minum di Tempat', 'Take Away'], true)) {
            $layanan = 'Minum di Tempat';
        }

        $metode  = (string) ($this->request->getPost('metode') ?? 'QRIS');
        $totalRp = 0;
        $items   = [];
        foreach ($cart as $c) {
            $totalRp += $c['qty'] * $c['harga'];
            $items[]  = ['nama' => $c['nama'], 'qty' => $c['qty'], 'harga' => $c['harga']];
        }

        $orders = MockDataService::getOrders();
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
        session()->set('mock_cart', []);

        return redirect()->to('/pelanggan/status/' . $kode)
            ->with('success', 'Pesanan ' . $kode . ' berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    public function status(?string $kodePesanan = null)
    {
        if (DbHelper::isReady()) {
            $user        = session()->get('user');
            $pelangganId = (int) ($user['id'] ?? 0);
            $service     = new PesananService();

            if ($kodePesanan !== null && trim($kodePesanan) !== '') {
                $order = $service->getPesananByNomor($kodePesanan);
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
            } else {
                $orders = $service->getPesananPelanggan($pelangganId, 1);
                $order  = $orders[0] ?? null;
            }

            return view('pelanggan/status', [
                'title'       => 'Status Pesanan — Pojok UKM Tanjung Gading',
                'topbarRight' => 'Detail pesanan',
                'activeTab'   => 'pesanan',
                'order'       => $order,
            ]);
        }

        MockDataService::initSession();
        $orders = MockDataService::getOrders();

        $order = $orders[0] ?? null;
        if ($kodePesanan !== null) {
            foreach ($orders as $o) {
                if ($o['kode'] === $kodePesanan) {
                    $order = $o;
                    break;
                }
            }
        }

        return view('pelanggan/status', [
            'title'       => 'Status Pesanan — Pojok UKM Tanjung Gading',
            'topbarRight' => 'Detail pesanan',
            'activeTab'   => 'pesanan',
            'order'       => $order,
        ]);
    }

    public function akun()
    {
        if (DbHelper::isReady()) {
            $user        = session()->get('user') ?? ['id' => 0, 'nama' => 'Pelanggan', 'username' => 'pelanggan', 'role' => 'PELANGGAN'];
            $pelangganId = (int) ($user['id'] ?? 0);
            $orders      = (new PesananService())->getPesananPelanggan($pelangganId, 10);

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
        $orders = array_slice(MockDataService::getOrders(), 0, 5);

        return view('pelanggan/akun', [
            'title'       => 'Akun Pelanggan — Pojok UKM Tanjung Gading',
            'topbarRight' => 'Akun saya',
            'activeTab'   => 'akun',
            'user'        => $user,
            'orders'      => $orders,
        ]);
    }
}
