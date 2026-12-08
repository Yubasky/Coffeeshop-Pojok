<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Services\DbHelper;
use App\Services\MockDataService;
use App\Services\UiHelper;
use Config\Database;

class AuditController extends BaseController
{
    private const PER_PAGE = 10;

    public function index()
    {
        $tab       = (string) ($this->request->getGet('tab') ?? 'aktivitas');
        if (! in_array($tab, ['aktivitas', 'pesanan', 'stok'], true)) {
            $tab = 'aktivitas';
        }
        $jenisAksi = strtoupper(trim((string) ($this->request->getGet('aksi') ?? 'SEMUA')));
        $dari      = $this->normalizeDate((string) ($this->request->getGet('dari') ?? ''));
        $sampai    = $this->normalizeDate((string) ($this->request->getGet('sampai') ?? ''));
        $page      = max(1, (int) ($this->request->getGet('page') ?? 1));

        if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $startBound = $dari !== '' ? ($dari . ' 00:00:00+07:00') : null;
        $endBound   = $sampai !== '' ? ($sampai . ' 23:59:59+07:00') : null;

        $logs           = [];
        $riwayatPesanan = [];
        $riwayatStok    = [];
        $pagination     = UiHelper::buildPaginationMeta(0, $page, self::PER_PAGE);

        if (DbHelper::isReady()) {
            $db = Database::connect();

            if ($tab === 'aktivitas') {
                $builder = $db->table('log_aktivitas la')
                    ->select('la.*, u.nama AS nama_pengguna, u.peran AS peran_pengguna')
                    ->join('pengguna u', 'u.pengguna_id = la.pengguna_id', 'left');

                if ($jenisAksi !== 'SEMUA') {
                    $builder->where('UPPER(la.jenis_aksi)', $jenisAksi);
                }
                if ($startBound !== null) {
                    $builder->where('la.waktu_dibuat >=', $startBound);
                }
                if ($endBound !== null) {
                    $builder->where('la.waktu_dibuat <=', $endBound);
                }

                $total      = (int) $builder->countAllResults(false);
                $pagination = UiHelper::buildPaginationMeta($total, $page, self::PER_PAGE);

                $rows = $builder
                    ->orderBy('la.waktu_dibuat', 'DESC')
                    ->orderBy('la.log_aktivitas_id', 'DESC')
                    ->limit($pagination['perPage'], $pagination['offset'])
                    ->get()
                    ->getResultArray();

                foreach ($rows as $r) {
                    $pelaku = $r['nama_pengguna']
                        ? ($r['nama_pengguna'] . ' / ' . ($r['peran_pengguna'] ?? '-'))
                        : 'Sistem';

                    $logs[] = [
                        'waktu'      => date('d M Y · H.i', strtotime((string) $r['waktu_dibuat'])) . ' WIB',
                        'pelaku'     => $pelaku,
                        'jenis_aksi' => $r['jenis_aksi'],
                        'entitas'    => $this->formatEntitasLabel($r['entitas'] ?? null, $r['entitas_id'] ?? null),
                        'keterangan' => $r['keterangan'] ?? ($r['detail_json'] ?? '-'),
                    ];
                }
            } elseif ($tab === 'pesanan') {
                $builder = $db->table('riwayat_pesanan rp')
                    ->select('rp.*, p.nomor_pesanan, u.nama AS nama_pengguna, u.peran AS peran_pengguna')
                    ->join('pesanan p', 'p.pesanan_id = rp.pesanan_id', 'left')
                    ->join('pengguna u', 'u.pengguna_id = rp.diubah_oleh_id', 'left');

                if ($startBound !== null) {
                    $builder->where('rp.waktu_dibuat >=', $startBound);
                }
                if ($endBound !== null) {
                    $builder->where('rp.waktu_dibuat <=', $endBound);
                }

                $total      = (int) $builder->countAllResults(false);
                $pagination = UiHelper::buildPaginationMeta($total, $page, self::PER_PAGE);

                $rpRows = $builder
                    ->orderBy('rp.waktu_dibuat', 'DESC')
                    ->orderBy('rp.riwayat_pesanan_id', 'DESC')
                    ->limit($pagination['perPage'], $pagination['offset'])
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
                $builder = $db->table('riwayat_stok rs')
                    ->select('rs.*, b.nama AS nama_bahan, b.satuan, u.nama AS nama_pengguna')
                    ->join('bahan_baku b', 'b.bahan_baku_id = rs.bahan_baku_id', 'left')
                    ->join('pengguna u', 'u.pengguna_id = rs.pengguna_id', 'left');

                if ($startBound !== null) {
                    $builder->where('rs.waktu_dibuat >=', $startBound);
                }
                if ($endBound !== null) {
                    $builder->where('rs.waktu_dibuat <=', $endBound);
                }

                $total      = (int) $builder->countAllResults(false);
                $pagination = UiHelper::buildPaginationMeta($total, $page, self::PER_PAGE);

                $rsRows = $builder
                    ->orderBy('rs.waktu_dibuat', 'DESC')
                    ->orderBy('rs.riwayat_stok_id', 'DESC')
                    ->limit($pagination['perPage'], $pagination['offset'])
                    ->get()
                    ->getResultArray();

                foreach ($rsRows as $rs) {
                    $delta = (float) $rs['jumlah_perubahan'];
                    $sign  = $delta > 0 ? '+' : '';
                    $riwayatStok[] = [
                        'waktu'      => date('d M Y · H.i', strtotime((string) $rs['waktu_dibuat'])) . ' WIB',
                        'bahan'      => $rs['nama_bahan'] ?? '-',
                        'jenis'      => $rs['jenis_perubahan'],
                        'perubahan'  => $sign . number_format($delta, 2, ',', '.') . ' ' . ($rs['satuan'] ?? ''),
                        'pelaku'     => $rs['nama_pengguna'] ?? 'Sistem',
                        'keterangan' => $rs['keterangan'] ?? '-',
                    ];
                }
            }
        } else {
            MockDataService::initSession();
            if ($tab === 'aktivitas') {
                $allLogs = [];
                foreach (MockDataService::getAudit() as $a) {
                    $akt = strtoupper((string) ($a['aktivitas'] ?? ''));
                    if ($jenisAksi !== 'SEMUA' && ! str_contains($akt, str_replace('_', ' ', $jenisAksi)) && ! str_contains($akt, $jenisAksi)) {
                        continue;
                    }
                    $allLogs[] = [
                        'waktu'      => $a['waktu'],
                        'pelaku'     => $a['pelaku'],
                        'jenis_aksi' => $a['aktivitas'],
                        'entitas'    => '-',
                        'keterangan' => $a['objek'],
                    ];
                }
                $paginated  = UiHelper::paginateArray($allLogs, $page, self::PER_PAGE);
                $logs       = $paginated['items'];
                $pagination = $paginated['pagination'];
            } elseif ($tab === 'stok') {
                $allStok = array_map(static fn(array $m): array => [
                    'waktu'      => $m['waktu'],
                    'bahan'      => '-',
                    'jenis'      => $m['sumber'],
                    'perubahan'  => $m['keterangan'],
                    'pelaku'     => $m['pelaku'],
                    'keterangan' => $m['keterangan'],
                ], MockDataService::getMutasi());
                $paginated   = UiHelper::paginateArray($allStok, $page, self::PER_PAGE);
                $riwayatStok = $paginated['items'];
                $pagination  = $paginated['pagination'];
            }
        }

        return view('owner/audit', [
            'title'          => 'Audit Log Sistem — Owner Pojok UKM',
            'activeNav'      => 'audit',
            'tab'            => $tab,
            'logs'           => $logs,
            'riwayatPesanan' => $riwayatPesanan,
            'riwayatStok'    => $riwayatStok,
            'pagination'     => $pagination,
            'jenisAksi'      => $jenisAksi,
            'dari'           => $dari,
            'sampai'         => $sampai,
        ]);
    }

    private function formatEntitasLabel(?string $entitas, mixed $entitasId): string
    {
        $raw = strtolower(trim((string) $entitas));
        if ($raw === '') {
            return '-';
        }

        $labelMap = [
            'pengguna'        => 'Akun',
            'pesanan'         => 'Pesanan',
            'menu'            => 'Menu',
            'resep_menu'      => 'Resep Menu',
            'bahan_baku'      => 'Bahan Baku',
            'shift'           => 'Shift',
            'pembayaran'      => 'Pembayaran',
            'riwayat_stok'    => 'Mutasi Stok',
            'riwayat_pesanan' => 'Riwayat Pesanan',
        ];
        $label = $labelMap[$raw] ?? ucwords(str_replace('_', ' ', $raw));

        return ! empty($entitasId) ? ($label . ' #' . $entitasId) : $label;
    }

    private function normalizeDate(string $value): string
    {
        $clean = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean) !== 1) {
            return '';
        }
        [$y, $m, $d] = array_map('intval', explode('-', $clean));
        return checkdate($m, $d, $y) ? $clean : '';
    }
}
