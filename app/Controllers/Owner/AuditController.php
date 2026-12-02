<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\LogAktivitasModel;
use App\Models\RiwayatStokModel;
use App\Services\DbHelper;
use App\Services\MockDataService;
use Config\Database;

class AuditController extends BaseController
{
    public function index()
    {
        $tab       = (string) ($this->request->getGet('tab') ?? 'aktivitas');
        $jenisAksi = strtoupper(trim((string) ($this->request->getGet('aksi') ?? 'SEMUA')));
        $logs      = [];
        $riwayatPesanan = [];
        $riwayatStok    = [];

        if (DbHelper::isReady()) {
            $rows = (new LogAktivitasModel())->getTerbaru(100);
            foreach ($rows as $r) {
                if ($jenisAksi !== 'SEMUA' && strtoupper((string) $r['jenis_aksi']) !== $jenisAksi) {
                    continue;
                }
                $pelaku = $r['nama_pengguna']
                    ? ($r['nama_pengguna'] . ' / ' . ($r['peran_pengguna'] ?? '-'))
                    : 'Sistem / Guest';

                $logs[] = [
                    'waktu'      => date('d M Y · H.i', strtotime((string) $r['waktu_dibuat'])) . ' WIB',
                    'pelaku'     => $pelaku,
                    'jenis_aksi' => $r['jenis_aksi'],
                    'entitas'    => trim(($r['entitas'] ?? '-') . ($r['entitas_id'] ? ' #' . $r['entitas_id'] : '')),
                    'keterangan' => $r['keterangan'] ?? ($r['detail_json'] ?? '-'),
                ];
            }

            if ($tab === 'pesanan') {
                $rpRows = Database::connect()->table('riwayat_pesanan rp')
                    ->select('rp.*, p.nomor_pesanan, u.nama AS nama_pengguna, u.peran AS peran_pengguna')
                    ->join('pesanan p', 'p.pesanan_id = rp.pesanan_id', 'left')
                    ->join('pengguna u', 'u.pengguna_id = rp.diubah_oleh_id', 'left')
                    ->orderBy('rp.waktu_dibuat', 'DESC')
                    ->orderBy('rp.riwayat_pesanan_id', 'DESC')
                    ->limit(100)
                    ->get()
                    ->getResultArray();

                foreach ($rpRows as $rp) {
                    $riwayatPesanan[] = [
                        'waktu'         => date('d M Y · H.i', strtotime((string) $rp['waktu_dibuat'])) . ' WIB',
                        'nomor_pesanan' => $rp['nomor_pesanan'] ?? ('#' . $rp['pesanan_id']),
                        'status_lama'   => $rp['status_lama'] ?? 'BARU',
                        'status_baru'   => $rp['status_baru'],
                        'pelaku'        => $rp['nama_pengguna'] ? ($rp['nama_pengguna'] . ' / ' . ($rp['peran_pengguna'] ?? '-')) : 'Pelanggan / Sistem',
                        'catatan'       => $rp['catatan'] ?? '-',
                    ];
                }
            } elseif ($tab === 'stok') {
                $rsRows = (new RiwayatStokModel())->getMutasiTerbaru(100);
                foreach ($rsRows as $rs) {
                    $delta = (float) $rs['jumlah_perubahan'];
                    $sign  = $delta > 0 ? '+' : '';
                    $riwayatStok[] = [
                        'waktu'     => date('d M Y · H.i', strtotime((string) $rs['waktu_dibuat'])) . ' WIB',
                        'bahan'     => $rs['nama_bahan'] ?? '-',
                        'jenis'     => $rs['jenis_perubahan'],
                        'perubahan' => $sign . number_format($delta, 2, ',', '.') . ' ' . ($rs['satuan'] ?? ''),
                        'pelaku'    => $rs['nama_pengguna'] ?? 'Sistem',
                        'keterangan'=> $rs['keterangan'] ?? '-',
                    ];
                }
            }
        } else {
            MockDataService::initSession();
            foreach (MockDataService::getAudit() as $a) {
                $akt = strtoupper((string) ($a['aktivitas'] ?? ''));
                if ($jenisAksi !== 'SEMUA' && ! str_contains($akt, str_replace('_', ' ', $jenisAksi)) && ! str_contains($akt, $jenisAksi)) {
                    continue;
                }
                $logs[] = [
                    'waktu'      => $a['waktu'],
                    'pelaku'     => $a['pelaku'],
                    'jenis_aksi' => $a['aktivitas'],
                    'entitas'    => '-',
                    'keterangan' => $a['objek'],
                ];
            }
        }

        return view('owner/audit', [
            'title'          => 'Audit Log Sistem — Owner Pojok UKM',
            'activeNav'      => 'audit',
            'tab'            => $tab,
            'logs'           => $logs,
            'riwayatPesanan' => $riwayatPesanan,
            'riwayatStok'    => $riwayatStok,
            'jenisAksi'      => $jenisAksi,
            'usingDb'        => DbHelper::isReady(),
        ]);
    }
}
