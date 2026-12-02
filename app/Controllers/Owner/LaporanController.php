<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\BahanBakuModel;
use App\Services\DbHelper;
use App\Services\MockDataService;

class LaporanController extends BaseController
{
    public function index()
    {
        $periode    = (string) ($this->request->getGet('periode') ?? 'Harian');
        $alertBahan = [];

        if (DbHelper::isReady()) {
            $rows = (new BahanBakuModel())->orderBy('bahan_baku_id', 'ASC')->findAll();
            foreach ($rows as $b) {
                $stok    = (float) $b['stok_terkini'];
                $minimum = $b['satuan'] === 'pcs' ? 100.0 : ($b['satuan'] === 'ml' ? 3000.0 : 1000.0);
                if ($stok < $minimum) {
                    $alertBahan[] = [
                        'nama'   => $b['nama'],
                        'stok'   => $stok,
                        'satuan' => $b['satuan'],
                        'status' => $stok <= ($minimum * 0.4) ? 'Kritis' : 'Menipis',
                    ];
                }
            }
        } else {
            MockDataService::initSession();
            $alertBahan = MockDataService::getAlertBahan();
        }

        return view('owner/dashboard', [
            'title'        => 'Dashboard Pemasukan — Owner Pojok UKM',
            'activeNav'    => 'dashboard',
            'periode'      => $periode,
            'alertBahan'   => $alertBahan,
            'riwayatShift' => MockDataService::getRiwayatShift(),
        ]);
    }
}
