<?php

namespace App\Controllers\Kasir;

use App\Controllers\BaseController;
use App\Models\MenuModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\NavStatsService;
use App\Services\PembayaranService;
use App\Services\PesananService;
use Throwable;

class PembayaranController extends BaseController
{
    public function detail(int $id)
    {
        if (DbHelper::isReady()) {
            $order = (new PesananService())->getPesananById($id);
            if (! $order) {
                return redirect()->to('/kasir/pos')->with('error', 'Pesanan tidak ditemukan.');
            }

            $menuRows = (new MenuModel())->filterMenus(true, 'SEMUA', '');
            $menus    = array_map(static fn(array $m): array => [
                'id'    => (int) $m['menu_id'],
                'nama'  => $m['nama'],
                'harga' => (int) $m['harga'],
            ], $menuRows);

            return view('kasir/pembayaran', [
                'title'    => 'Verifikasi Bayar & Struk — Pojok UKM Tanjung Gading',
                'staffTab' => 'pos',
                'shift'    => NavStatsService::getActiveShiftSummary(),
                'order'    => $order,
                'menus'    => $menus,
            ]);
        }

        MockDataService::initSession();
        $order = $this->findOrder($id);

        if (! $order) {
            return redirect()->to('/kasir/pos')->with('error', 'Pesanan tidak ditemukan.');
        }

        return view('kasir/pembayaran', [
            'title'    => 'Verifikasi Bayar & Struk — Pojok UKM Tanjung Gading',
            'staffTab' => 'pos',
            'shift'    => MockDataService::getShift(),
            'order'    => $order,
            'menus'    => [],
        ]);
    }

    public function updateItem(int $id)
    {
        $menuId = (int) $this->request->getPost('menu_id');
        $delta  = (int) $this->request->getPost('delta');

        if (! DbHelper::isReady()) {
            return redirect()->back()->with('error', 'Fitur ubah item pesanan saat ini belum tersedia.');
        }

        $user    = session()->get('user');
        $kasirId = (int) ($user['id'] ?? 0);

        try {
            (new PesananService())->ubahItemPesananBelumDibayar($id, $kasirId, $menuId, $delta);
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/kasir/pembayaran/' . $id)->with('success', 'Item pesanan berhasil diperbarui.');
    }

    public function bayar(int $id)
    {
        $metode = (string) ($this->request->getPost('metode') ?? 'QRIS');

        if (DbHelper::isReady()) {
            $shift = NavStatsService::getActiveShiftSummary();
            if (empty($shift['aktif']) || empty($shift['shift_id'])) {
                return redirect()->back()->with('error', 'Tidak ada shift AKTIF. Buka shift terlebih dahulu sebelum menerima pembayaran.');
            }

            $existingOrder = (new PesananService())->getPesananById($id);
            if ($existingOrder && (($existingOrder['kanal'] ?? '') === 'Online' || strtoupper((string) ($existingOrder['dipesan_oleh'] ?? '')) === 'MANDIRI')) {
                $metode = strtoupper((string) ($existingOrder['metode'] ?? 'QRIS')) === 'TUNAI' ? 'TUNAI' : 'QRIS';
            }

            $user         = session()->get('user');
            $kasirId      = (int) ($user['id'] ?? 0);
            $uangRaw      = $this->request->getPost('uang_diterima');
            $uangDiterima = $uangRaw !== null && $uangRaw !== '' ? (int) $uangRaw : null;

            try {
                (new PembayaranService())->konfirmasiPembayaran(
                    $id,
                    $kasirId,
                    (int) $shift['shift_id'],
                    $metode,
                    $uangDiterima
                );
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->to('/kasir/pembayaran/' . $id)
                ->with('success', 'Pembayaran Lunas! Stok bahan baku otomatis dipotong & pesanan masuk ke Antrean Seduh.');
        }

        MockDataService::initSession();
        $orders = MockDataService::getOrders();

        foreach ($orders as &$o) {
            if ($o['id'] === $id) {
                if (($o['status_bar'] ?? '') === 'Dibatalkan') {
                    return redirect()->to('/kasir/pembayaran/' . $id)
                        ->with('error', $o['alasan_pembatalan'] ?? 'Pesanan yang sudah dibatalkan tidak dapat dibayar.');
                }
                $o['status_bayar']    = 'Lunas';
                $o['metode']          = $metode;
                $o['dikirim_barista'] = true;
                break;
            }
        }
        unset($o);

        session()->set('mock_orders', $orders);

        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' (Staf Shift)', 'KONFIRMASI_BAYAR', 'Order #' . $id . ' (' . $metode . ' → otomatis ke Antrean Seduh)');

        return redirect()->to('/kasir/pembayaran/' . $id)
            ->with('success', 'Pembayaran Lunas! Pesanan otomatis masuk ke Antrean Seduh.');
    }

    public function struk(int $id)
    {
        if (DbHelper::isReady()) {
            $order = (new PesananService())->getPesananById($id);
            if (! $order) {
                return redirect()->to('/kasir/pos')->with('error', 'Pesanan tidak ditemukan.');
            }

            return view('kasir/struk', [
                'title'    => 'Struk Pembayaran — Pojok UKM Tanjung Gading',
                'staffTab' => 'pos',
                'order'    => $order,
            ]);
        }

        MockDataService::initSession();
        $order = $this->findOrder($id);

        if (! $order) {
            return redirect()->to('/kasir/pos')->with('error', 'Pesanan tidak ditemukan.');
        }

        return view('kasir/struk', [
            'title'    => 'Struk Pembayaran — Pojok UKM Tanjung Gading',
            'staffTab' => 'pos',
            'order'    => $order,
        ]);
    }

    public function kirimBarista(int $id)
    {
        if (DbHelper::isReady()) {
            $order = (new PesananService())->getPesananById($id);
            if (! $order || $order['status_bayar'] !== 'Lunas') {
                return redirect()->back()->with('error', 'Pesanan harus Lunas sebelum masuk antrean Barista.');
            }

            return redirect()->to('/barista/antrean')
                ->with('success', 'Pesanan ' . $order['kode'] . ' sudah aktif di Antrean Seduh.');
        }

        MockDataService::initSession();
        $orders = MockDataService::getOrders();

        foreach ($orders as &$o) {
            if ($o['id'] === $id) {
                if ($o['status_bayar'] !== 'Lunas') {
                    return redirect()->back()->with('error', 'Pesanan harus Lunas sebelum dikirim ke Barista.');
                }
                $o['dikirim_barista'] = true;
                break;
            }
        }
        unset($o);

        session()->set('mock_orders', $orders);

        return redirect()->to('/kasir/pembayaran/' . $id)
            ->with('success', 'Info pesanan telah dikirim ke Antrean Barista.');
    }

    public function updatePelanggan(int $id)
    {
        if (DbHelper::isReady()) {
            return redirect()->to('/kasir/pembayaran/' . $id)
                ->with('success', 'Status pelanggan mengikuti progres Barista secara otomatis.');
        }

        $status = (string) $this->request->getPost('status_bar');
        $orders = MockDataService::getOrders();

        foreach ($orders as &$o) {
            if ($o['id'] === $id) {
                $o['status_bar'] = $status;
                break;
            }
        }
        unset($o);
        session()->set('mock_orders', $orders);

        return redirect()->to('/kasir/pembayaran/' . $id)
            ->with('success', 'Status pelanggan diperbarui menjadi: ' . $status . '.');
    }

    public function batal(int $id)
    {
        $alasan = trim((string) $this->request->getPost('alasan'));
        if ($alasan === '') {
            return redirect()->back()->with('error', 'Alasan pembatalan wajib diisi.');
        }

        if (DbHelper::isReady()) {
            $user    = session()->get('user');
            $kasirId = (int) ($user['id'] ?? 0);
            $shift   = NavStatsService::getActiveShiftSummary();
            $shiftId = ! empty($shift['shift_id']) ? (int) $shift['shift_id'] : null;

            try {
                (new PembayaranService())->batalkanPesanan($id, $kasirId, $alasan, $shiftId);
            } catch (Throwable $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }

            return redirect()->to('/kasir/pos')
                ->with('success', 'Pesanan #' . $id . ' dibatalkan, stok dikembalikan (jika lunas), dan dicatat ke Audit Log.');
        }

        $orders = array_values(array_filter(MockDataService::getOrders(), static fn($o) => $o['id'] !== $id));
        session()->set('mock_orders', $orders);

        $user = session()->get('user');
        MockDataService::addAudit($user['nama'] . ' / KASIR', 'Batalkan Pesanan', 'Order #' . $id . ' (' . $alasan . ')');

        return redirect()->to('/kasir/pos')
            ->with('success', 'Pesanan #' . $id . ' dibatalkan dan dicatat ke Audit Log.');
    }

    private function findOrder(int $id): ?array
    {
        foreach (MockDataService::getOrders() as $o) {
            if ($o['id'] === $id) {
                return $o;
            }
        }
        return null;
    }
}
