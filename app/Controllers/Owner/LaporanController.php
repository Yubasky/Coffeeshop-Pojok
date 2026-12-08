<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\RingkasanShiftModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\NavStatsService;
use Config\Database;

class LaporanController extends BaseController
{
    public function index()
    {
        $periode    = (string) ($this->request->getGet('periode') ?? 'Harian');
        if (! in_array($periode, ['Shift', 'Harian', 'Bulanan'], true)) {
            $periode = 'Harian';
        }

        $alertBahan = NavStatsService::getAlertBahan();

        if (! DbHelper::isReady()) {
            MockDataService::initSession();

            return view('owner/dashboard', [
                'title'      => 'Dashboard Pemasukan — Owner Pojok UKM',
                'activeNav'  => 'dashboard',
                'periode'    => $periode,
                'tanggal'    => date('Y-m-d'),
                'bulan'      => date('Y-m'),
                'alertBahan' => $alertBahan,
                'ownerNama'  => (string) (session()->get('user')['nama'] ?? 'Owner'),
                'summary'    => [
                    'total_penjualan'        => 0,
                    'jumlah_transaksi'       => 0,
                    'jumlah_transaksi_qris'  => 0,
                    'jumlah_transaksi_tunai' => 0,
                    'rata_rata'              => 0,
                    'total_qris'             => 0,
                    'total_tunai'            => 0,
                    'qris_persen'            => 0,
                    'tunai_persen'           => 0,
                    'batal_sudah_bayar'      => 0,
                    'nominal_batal_bayar'    => 0,
                    'batal_belum_bayar'      => 0,
                    'menu_terlaris_utama'    => '-',
                ],
                'hourlyBuckets' => ['08–11' => 0, '11–14' => 0, '14–18' => 0, '18–22' => 0],
                'rekapShifts'   => [],
                'topMenus'      => [],
            ]);
        }

        $db           = Database::connect();
        $tanggalParam = trim((string) $this->request->getGet('tanggal'));
        $bulanParam   = trim((string) $this->request->getGet('bulan'));

        // Default tanggal ke tanggal transaksi/shift terbaru jika hari ini belum ada transaksi
        $today = date('Y-m-d');
        if ($tanggalParam === '') {
            $todayCount = (int) $db->table('shift')->where('tanggal', $today)->countAllResults();
            if ($todayCount > 0) {
                $tanggalParam = $today;
            } else {
                $latest = $db->table('shift')->selectMax('tanggal')->get()->getRowArray();
                $tanggalParam = $latest['tanggal'] ?? $today;
            }
        }
        if ($bulanParam === '') {
            $bulanParam = substr($tanggalParam, 0, 7);
        }

        $shiftModel = new RingkasanShiftModel();
        if ($periode === 'Shift') {
            $active = $shiftModel->where('status', 'AKTIF')->orderBy('shift_id', 'DESC')->findAll(1);
            $rekapShifts = ! empty($active) ? $active : $shiftModel->orderBy('shift_id', 'DESC')->findAll(1);
        } elseif ($periode === 'Bulanan') {
            $rekapShifts = $shiftModel
                ->where("TO_CHAR(tanggal, 'YYYY-MM') =", $bulanParam)
                ->orderBy('shift_id', 'DESC')
                ->findAll();
        } else {
            $rekapShifts = $shiftModel
                ->where('tanggal', $tanggalParam)
                ->orderBy('shift_id', 'ASC')
                ->findAll();
        }

        $totalPenjualan        = 0;
        $jumlahTransaksi       = 0;
        $jumlahTransaksiQris   = 0;
        $jumlahTransaksiTunai  = 0;
        $totalQris             = 0;
        $totalTunai            = 0;
        $batalSudahBayar       = 0;
        $nominalBatal          = 0;
        $batalBelumBayar       = 0;
        $shiftIds              = [];

        foreach ($rekapShifts as $rs) {
            $shiftIds[]            = (int) $rs['shift_id'];
            $totalPenjualan       += (int) ($rs['total_penjualan'] ?? 0);
            $jumlahTransaksi      += (int) ($rs['jumlah_transaksi_lunas'] ?? 0);
            $jumlahTransaksiQris  += (int) ($rs['jumlah_transaksi_qris'] ?? 0);
            $jumlahTransaksiTunai += (int) ($rs['jumlah_transaksi_tunai'] ?? 0);
            $totalQris            += (int) ($rs['total_qris'] ?? 0);
            $totalTunai           += (int) ($rs['total_tunai'] ?? 0);
            $batalSudahBayar      += (int) ($rs['jumlah_dibatalkan_sudah_bayar'] ?? 0);
            $nominalBatal         += (int) ($rs['nominal_dibatalkan_sudah_bayar'] ?? 0);
            $batalBelumBayar      += (int) ($rs['jumlah_dibatalkan_belum_bayar'] ?? 0);
        }

        $rataRata    = $jumlahTransaksi > 0 ? (int) round($totalPenjualan / $jumlahTransaksi) : 0;
        $qrisPersen  = $totalPenjualan > 0 ? (int) round(($totalQris / $totalPenjualan) * 100) : 0;
        $tunaiPersen = $totalPenjualan > 0 ? (100 - $qrisPersen) : 0;

        $hourlyBuckets = ['08–11' => 0, '11–14' => 0, '14–18' => 0, '18–22' => 0];
        $topMenus      = [];

        if (! empty($shiftIds)) {
            $placeholders = implode(',', array_fill(0, count($shiftIds), '?'));

            $hourlyRows = $db->query(
                "SELECT EXTRACT(HOUR FROM (pb.waktu_bayar AT TIME ZONE 'Asia/Jakarta'))::INTEGER AS jam,
                        COALESCE(SUM(pb.jumlah_dibayar), 0)::BIGINT AS total_rp
                 FROM pembayaran pb
                 INNER JOIN pesanan p ON p.pesanan_id = pb.pesanan_id
                 WHERE p.shift_id IN ($placeholders)
                   AND p.status_pembayaran = 'LUNAS'
                   AND p.status_pesanan <> 'DIBATALKAN'
                 GROUP BY jam",
                $shiftIds
            )->getResultArray();

            foreach ($hourlyRows as $hr) {
                $jam = (int) $hr['jam'];
                $rp  = (int) $hr['total_rp'];
                if ($jam < 11) {
                    $hourlyBuckets['08–11'] += $rp;
                } elseif ($jam < 14) {
                    $hourlyBuckets['11–14'] += $rp;
                } elseif ($jam < 18) {
                    $hourlyBuckets['14–18'] += $rp;
                } else {
                    $hourlyBuckets['18–22'] += $rp;
                }
            }

            $topMenus = $db->query(
                "SELECT m.nama, m.kategori,
                        SUM(dp.jumlah)::INTEGER AS qty_terjual,
                        SUM(dp.jumlah * dp.harga_satuan)::BIGINT AS total_omzet
                 FROM detail_pesanan dp
                 INNER JOIN pesanan p ON p.pesanan_id = dp.pesanan_id
                 INNER JOIN menu m ON m.menu_id = dp.menu_id
                 WHERE p.shift_id IN ($placeholders)
                   AND p.status_pembayaran = 'LUNAS'
                   AND p.status_pesanan <> 'DIBATALKAN'
                 GROUP BY m.menu_id, m.nama, m.kategori
                 ORDER BY qty_terjual DESC, total_omzet DESC
                 LIMIT 5",
                $shiftIds
            )->getResultArray();
        }

        return view('owner/dashboard', [
            'title'         => 'Dashboard Pemasukan — Owner Pojok UKM',
            'activeNav'     => 'dashboard',
            'periode'       => $periode,
            'tanggal'       => $tanggalParam,
            'bulan'         => $bulanParam,
            'alertBahan'    => $alertBahan,
            'ownerNama'     => (string) (session()->get('user')['nama'] ?? 'Owner'),
            'summary'       => [
                'total_penjualan'        => $totalPenjualan,
                'jumlah_transaksi'       => $jumlahTransaksi,
                'jumlah_transaksi_qris'  => $jumlahTransaksiQris,
                'jumlah_transaksi_tunai' => $jumlahTransaksiTunai,
                'rata_rata'              => $rataRata,
                'total_qris'             => $totalQris,
                'total_tunai'            => $totalTunai,
                'qris_persen'            => $qrisPersen,
                'tunai_persen'           => $tunaiPersen,
                'batal_sudah_bayar'      => $batalSudahBayar,
                'nominal_batal_bayar'    => $nominalBatal,
                'batal_belum_bayar'      => $batalBelumBayar,
                'menu_terlaris_utama'    => $topMenus[0]['nama'] ?? '-',
            ],
            'hourlyBuckets' => $hourlyBuckets,
            'rekapShifts'   => $rekapShifts,
            'topMenus'      => $topMenus,
        ]);
    }
}
