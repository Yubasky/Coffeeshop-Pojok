<?php

namespace App\Controllers\Barista;

use App\Controllers\BaseController;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\NavStatsService;
use App\Services\PesananService;
use Throwable;

class AntreanController extends BaseController
{
    public function index()
    {
        if (DbHelper::isReady()) {
            $antrean = (new PesananService())->getAntreanBarista();

            return view('barista/antrean', [
                'title'    => 'Antrean Seduh — Pojok UKM Tanjung Gading',
                'staffTab' => 'bar',
                'shift'    => NavStatsService::getActiveShiftSummary(),
                'menunggu' => $antrean['menunggu'],
                'diproses' => $antrean['diproses'],
            ]);
        }

        MockDataService::initSession();

        $orders = array_filter(MockDataService::getOrders(), static function ($o) {
            return $o['status_bayar'] === 'Lunas' && ! empty($o['dikirim_barista']);
        });

        $menunggu = array_values(array_filter($orders, static fn($o) => $o['status_bar'] === 'Menunggu'));
        $diproses = array_values(array_filter($orders, static fn($o) => $o['status_bar'] === 'Diproses'));

        return view('barista/antrean', [
            'title'    => 'Antrean Seduh — Pojok UKM Tanjung Gading',
            'staffTab' => 'bar',
            'shift'    => MockDataService::getShift(),
            'menunggu' => $menunggu,
            'diproses' => $diproses,
        ]);
    }

    public function mulai(int $id)
    {
        if (DbHelper::isReady()) {
            $user   = session()->get('user');
            $stafId = (int) ($user['id'] ?? 0);

            try {
                (new PesananService())->transisiStatusBarista($id, $stafId, 'DIPROSES');
            } catch (Throwable $e) {
                return redirect()->to('/barista/antrean')->with('error', $e->getMessage());
            }

            return redirect()->to('/barista/antrean')->with('success', 'Pesanan #' . $id . ' mulai diseduh.');
        }

        MockDataService::initSession();
        $orders = MockDataService::getOrders();

        foreach ($orders as &$o) {
            if ($o['id'] === $id) {
                $o['status_bar'] = 'Diproses';
                $o['durasi']     = '00:01';
                break;
            }
        }
        unset($o);
        session()->set('mock_orders', $orders);

        return redirect()->to('/barista/antrean')->with('success', 'Pesanan #' . $id . ' mulai diseduh.');
    }

    public function selesai(int $id)
    {
        if (DbHelper::isReady()) {
            $user   = session()->get('user');
            $stafId = (int) ($user['id'] ?? 0);

            try {
                $hasil = (new PesananService())->transisiStatusBarista($id, $stafId, 'SELESAI');
            } catch (Throwable $e) {
                return redirect()->to('/barista/antrean')->with('error', $e->getMessage());
            }

            $msg = 'Pesanan #' . $id . ' selesai! Status di HP Pelanggan otomatis diperbarui.';
            if (! empty($hasil['pemakaian'])) {
                $ringkas = array_map(
                    static fn(array $p): string => $p['nama'] . ' -' . rtrim(rtrim(number_format((float) $p['jumlah'], 2, '.', ''), '0'), '.') . ' ' . $p['satuan'],
                    array_slice($hasil['pemakaian'], 0, 4)
                );
                $msg .= ' Pemakaian resep tercatat: ' . implode(', ', $ringkas) . '.';
            }
            if (! empty($hasil['dinonaktifkan'])) {
                $msg .= ' Menu otomatis dinonaktifkan karena stok bahan habis: ' . implode(', ', $hasil['dinonaktifkan']) . '.';
            }

            return redirect()->to('/barista/antrean')->with('success', $msg);
        }

        MockDataService::initSession();
        $orders = MockDataService::getOrders();

        foreach ($orders as &$o) {
            if ($o['id'] === $id) {
                $o['status_bar'] = 'Selesai';
                break;
            }
        }
        unset($o);
        session()->set('mock_orders', $orders);

        $user = session()->get('user');
        MockDataService::addAudit(($user['nama'] ?? 'Staf') . ' (Staf Shift)', 'SELESAI_SEDUH', 'Order #' . $id . ' → status pelanggan otomatis diperbarui ke Selesai');

        return redirect()->to('/barista/antrean')->with('success', 'Pesanan #' . $id . ' selesai! Status di HP Pelanggan otomatis diperbarui.');
    }
}
