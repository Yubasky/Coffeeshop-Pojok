<?php

namespace App\Services;

use App\Models\BahanBakuModel;
use App\Models\LogAktivitasModel;
use App\Models\ResepMenuModel;
use App\Models\RiwayatStokModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;

/**
 * Layanan bisnis untuk pengelolaan bahan baku, mutasi stok atomik,
 * serta sinkronisasi otomatis ketersediaan menu berdasarkan resep.
 */
class StokService
{
    /**
     * Menambahkan bahan baku baru beserta pencatatan STOK_AWAL ke riwayat_stok
     * dan audit log dalam satu transaksi database.
     */
    public function tambahBahanBakuDenganStokAwal(
        string $nama,
        string $satuan,
        float $stokAwal,
        int $penggunaId
    ): int {
        $nama   = trim($nama);
        $satuan = trim($satuan);

        if ($nama === '' || $satuan === '' || $stokAwal < 0) {
            throw new RuntimeException('Nama bahan, satuan, dan stok awal (>= 0) wajib diisi.');
        }

        $db           = Database::connect();
        $bahanModel   = new BahanBakuModel($db);
        $riwayatModel = new RiwayatStokModel($db);
        $logModel     = new LogAktivitasModel($db);

        if ($bahanModel->findByNamaInsensitive($nama) !== null) {
            throw new RuntimeException('Bahan baku dengan nama "' . $nama . '" sudah terdaftar.');
        }

        $now = date('Y-m-d H:i:sP');
        $db->transException(true)->transStart();

        $bahanId = (int) $bahanModel->insert([
            'nama'             => $nama,
            'satuan'           => $satuan,
            'stok_terkini'     => $stokAwal,
            'waktu_dibuat'     => $now,
            'waktu_diperbarui' => $now,
        ], true);

        if ($stokAwal > 0) {
            $riwayatModel->insert([
                'bahan_baku_id'    => $bahanId,
                'pesanan_id'       => null,
                'pengguna_id'      => $penggunaId,
                'jenis_perubahan'  => 'STOK_AWAL',
                'jumlah_perubahan' => $stokAwal,
                'keterangan'       => 'Stok awal bahan baku ' . $nama,
                'waktu_dibuat'     => $now,
            ]);
        }

        $logModel->catat(
            $penggunaId,
            'STOK_AWAL_BAHAN',
            'bahan_baku',
            $bahanId,
            ['nama' => $nama, 'stok_awal' => $stokAwal, 'satuan' => $satuan],
            'Menambah bahan baku baru "' . $nama . '" dengan stok awal ' . $stokAwal . ' ' . $satuan
        );

        $db->transComplete();

        return $bahanId;
    }

    /**
     * Menghapus bahan baku beserta relasi resep_menu dan riwayat_stok terkait dalam satu transaksi,
     * lalu mencatat jejak penghapusan secara permanen ke log_aktivitas.
     *
     * @return array{nama: string, satuan: string, stok_terakhir: float, jumlah_resep: int, jumlah_riwayat: int, menu_terdampak: string[]}
     */
    public function hapusBahanBaku(int $bahanBakuId, int $penggunaId): array
    {
        $db       = Database::connect();
        $logModel = new LogAktivitasModel($db);

        $db->transException(true)->transStart();

        $row = $db->query(
            'SELECT bahan_baku_id, nama, satuan, stok_terkini FROM bahan_baku WHERE bahan_baku_id = ? FOR UPDATE',
            [$bahanBakuId]
        )->getRowArray();

        if (! $row) {
            throw new RuntimeException('Bahan baku tidak ditemukan.');
        }

        $resepMenus = $db->table('resep_menu rm')
            ->select('m.nama')
            ->join('menu m', 'm.menu_id = rm.menu_id', 'inner')
            ->where('rm.bahan_baku_id', $bahanBakuId)
            ->orderBy('m.nama', 'ASC')
            ->get()
            ->getResultArray();

        $menuTerdampak = array_values(array_map(static fn(array $r): string => (string) $r['nama'], $resepMenus));
        $jumlahResep   = count($menuTerdampak);
        $jumlahRiwayat = (int) $db->table('riwayat_stok')
            ->where('bahan_baku_id', $bahanBakuId)
            ->countAllResults();

        if ($jumlahResep > 0) {
            $db->table('resep_menu')->where('bahan_baku_id', $bahanBakuId)->delete();
        }
        if ($jumlahRiwayat > 0) {
            $db->table('riwayat_stok')->where('bahan_baku_id', $bahanBakuId)->delete();
        }

        $db->table('bahan_baku')->where('bahan_baku_id', $bahanBakuId)->delete();

        $keterangan = 'Menghapus bahan baku "' . $row['nama'] . '" (sisa stok ' . (float) $row['stok_terkini'] . ' ' . $row['satuan'] . ')';
        if ($jumlahResep > 0) {
            $keterangan .= '; dilepas dari ' . $jumlahResep . ' resep menu (' . implode(', ', $menuTerdampak) . ')';
        }

        $logModel->catat(
            $penggunaId,
            'HAPUS_BAHAN_BAKU',
            'bahan_baku',
            $bahanBakuId,
            [
                'nama'           => $row['nama'],
                'satuan'         => $row['satuan'],
                'stok_terakhir'  => (float) $row['stok_terkini'],
                'jumlah_resep'   => $jumlahResep,
                'jumlah_riwayat' => $jumlahRiwayat,
                'menu_terdampak' => $menuTerdampak,
            ],
            $keterangan
        );

        $this->sinkronkanKetersediaanMenu($db, $penggunaId, true);

        $db->transComplete();

        return [
            'nama'           => (string) $row['nama'],
            'satuan'         => (string) $row['satuan'],
            'stok_terakhir'  => (float) $row['stok_terkini'],
            'jumlah_resep'   => $jumlahResep,
            'jumlah_riwayat' => $jumlahRiwayat,
            'menu_terdampak' => $menuTerdampak,
        ];
    }

    /**
     * Melakukan mutasi stok (MASUK atau PENYESUAIAN) menggunakan SELECT ... FOR UPDATE.
     */
    public function sesuaikanStok(
        int $bahanBakuId,
        float $delta,
        int $penggunaId,
        string $jenisPerubahan = 'PENYESUAIAN',
        ?string $keterangan = null
    ): array {
        if ($delta == 0.0) {
            throw new RuntimeException('Nilai perubahan stok tidak boleh 0.');
        }

        $jenisUpper = strtoupper($jenisPerubahan);
        if (! in_array($jenisUpper, ['MASUK', 'PENYESUAIAN'], true)) {
            $jenisUpper = 'PENYESUAIAN';
        }
        if ($jenisUpper === 'MASUK' && $delta < 0) {
            $jenisUpper = 'PENYESUAIAN';
        }

        $db           = Database::connect();
        $riwayatModel = new RiwayatStokModel($db);
        $logModel     = new LogAktivitasModel($db);
        $now          = date('Y-m-d H:i:sP');

        $db->transException(true)->transStart();

        $row = $db->query(
            'SELECT bahan_baku_id, nama, satuan, stok_terkini FROM bahan_baku WHERE bahan_baku_id = ? FOR UPDATE',
            [$bahanBakuId]
        )->getRowArray();

        if (! $row) {
            throw new RuntimeException('Bahan baku tidak ditemukan.');
        }

        $stokBaru = round((float) $row['stok_terkini'] + $delta, 2);
        if ($stokBaru < 0) {
            throw new RuntimeException('Stok akhir tidak boleh negatif.');
        }

        $db->table('bahan_baku')
            ->where('bahan_baku_id', $bahanBakuId)
            ->update([
                'stok_terkini'     => $stokBaru,
                'waktu_diperbarui' => $now,
            ]);

        $riwayatModel->insert([
            'bahan_baku_id'    => $bahanBakuId,
            'pesanan_id'       => null,
            'pengguna_id'      => $penggunaId,
            'jenis_perubahan'  => $jenisUpper,
            'jumlah_perubahan' => $delta,
            'keterangan'       => $keterangan ?? ($delta > 0 ? 'Penambahan / koreksi stok masuk' : 'Penyesuaian stok berkurang'),
            'waktu_dibuat'     => $now,
        ]);

        $logModel->catat(
            $penggunaId,
            'PENYESUAIAN_STOK',
            'bahan_baku',
            $bahanBakuId,
            [
                'nama'       => $row['nama'],
                'stok_lama'  => (float) $row['stok_terkini'],
                'perubahan'  => $delta,
                'stok_baru'  => $stokBaru,
                'satuan'     => $row['satuan'],
            ],
            'Mutasi stok ' . $row['nama'] . ' (' . ($delta > 0 ? '+' : '') . $delta . ' ' . $row['satuan'] . ')'
        );

        $syncResult = $this->sinkronkanKetersediaanMenu($db, $penggunaId, $delta > 0);

        $db->transComplete();

        return [
            'nama'               => $row['nama'],
            'satuan'             => $row['satuan'],
            'stok_baru'          => $stokBaru,
            'menu_dinonaktifkan' => $syncResult['dinonaktifkan'],
            'menu_diaktifkan'    => $syncResult['diaktifkan'],
        ];
    }

    /**
     * Stock Opname Fisik (Tutup Shift / Cek Awal Shift):
     * Menghitung selisih antara stok fisik aktual dan stok sistem, lalu mencatat PENYESUAIAN bila ada selisih.
     */
    public function opnameFisik(
        int $bahanBakuId,
        float $stokFisik,
        int $penggunaId,
        ?string $keterangan = null
    ): array {
        if ($stokFisik < 0) {
            throw new RuntimeException('Stok fisik aktual tidak boleh kurang dari 0.');
        }

        $db  = Database::connect();
        $row = $db->table('bahan_baku')
            ->select('bahan_baku_id, nama, satuan, stok_terkini')
            ->where('bahan_baku_id', $bahanBakuId)
            ->get()
            ->getRowArray();

        if (! $row) {
            throw new RuntimeException('Bahan baku tidak ditemukan.');
        }

        $stokSistem = round((float) $row['stok_terkini'], 2);
        $stokFisik  = round($stokFisik, 2);
        $delta      = round($stokFisik - $stokSistem, 2);

        if ($delta == 0.0) {
            (new LogAktivitasModel($db))->catat(
                $penggunaId,
                'OPNAME_FISIK_SESUAI',
                'bahan_baku',
                $bahanBakuId,
                ['nama' => $row['nama'], 'stok' => $stokSistem, 'satuan' => $row['satuan']],
                'Opname fisik ' . $row['nama'] . ' sesuai dengan stok sistem (' . $stokSistem . ' ' . $row['satuan'] . ')'
            );

            return [
                'nama'               => $row['nama'],
                'satuan'             => $row['satuan'],
                'stok_lama'          => $stokSistem,
                'stok_baru'          => $stokSistem,
                'selisih'            => 0.0,
                'menu_dinonaktifkan' => [],
                'menu_diaktifkan'    => [],
            ];
        }

        $catatan = trim((string) $keterangan) !== ''
            ? 'Stock Opname: ' . trim((string) $keterangan)
            : 'Stock Opname fisik (sistem ' . $stokSistem . ' -> fisik ' . $stokFisik . ' ' . $row['satuan'] . ')';

        $hasil = $this->sesuaikanStok($bahanBakuId, $delta, $penggunaId, 'PENYESUAIAN', $catatan);

        return [
            'nama'               => $hasil['nama'],
            'satuan'             => $hasil['satuan'],
            'stok_lama'          => $stokSistem,
            'stok_baru'          => $hasil['stok_baru'],
            'selisih'            => $delta,
            'menu_dinonaktifkan' => $hasil['menu_dinonaktifkan'],
            'menu_diaktifkan'    => $hasil['menu_diaktifkan'],
        ];
    }

    /**
     * Memastikan pemakaian bahan baku sesuai resep untuk suatu pesanan sudah terpotong di riwayat_stok.
     * Idempoten: jika sudah dipotong saat konfirmasi bayar, tidak akan dipotong dua kali.
     * Sekaligus menyinkronkan status aktif/nonaktif menu bila stok bahan menipis/habis.
     *
     * @return array{pemakaian: array<int, array<string, mixed>>, dinonaktifkan: string[], baru_dipotong: bool}
     */
    public function pastikanStokPesananTerpotong(int $pesananId, int $stafId, ?BaseConnection $db = null): array
    {
        $db           = $db ?? Database::connect();
        $riwayatStok  = new RiwayatStokModel($db);
        $resepModel   = new ResepMenuModel($db);
        $now          = date('Y-m-d H:i:sP');

        $existing = $db->table('riwayat_stok rs')
            ->select('rs.bahan_baku_id, rs.jumlah_perubahan, b.nama, b.satuan')
            ->join('bahan_baku b', 'b.bahan_baku_id = rs.bahan_baku_id', 'left')
            ->where('rs.pesanan_id', $pesananId)
            ->where('rs.jenis_perubahan', 'PEMAKAIAN')
            ->get()
            ->getResultArray();

        $pemakaian    = [];
        $baruDipotong = false;

        if (! empty($existing)) {
            foreach ($existing as $ex) {
                $pemakaian[] = [
                    'nama'   => (string) ($ex['nama'] ?? 'Bahan'),
                    'jumlah' => round(abs((float) $ex['jumlah_perubahan']), 2),
                    'satuan' => (string) ($ex['satuan'] ?? ''),
                ];
            }
        } else {
            $pesanan = $db->table('pesanan')
                ->select('pesanan_id, nomor_pesanan')
                ->where('pesanan_id', $pesananId)
                ->get()
                ->getRowArray();

            $detailItems = $db->table('detail_pesanan')
                ->select('menu_id, jumlah')
                ->where('pesanan_id', $pesananId)
                ->get()
                ->getResultArray();

            $kebutuhan = $resepModel->hitungKebutuhanBahan($detailItems);

            foreach ($kebutuhan as $req) {
                $bahanId    = (int) $req['bahan_baku_id'];
                $dibutuhkan = (float) $req['total_dibutuhkan'];
                if ($dibutuhkan <= 0) {
                    continue;
                }

                $bahan = $db->query(
                    'SELECT bahan_baku_id, nama, satuan, stok_terkini FROM bahan_baku WHERE bahan_baku_id = ? FOR UPDATE',
                    [$bahanId]
                )->getRowArray();

                if (! $bahan) {
                    continue;
                }

                $stokLama    = (float) $bahan['stok_terkini'];
                $terpakai    = min($stokLama, $dibutuhkan);
                $stokBaru    = round(max(0.0, $stokLama - $dibutuhkan), 2);

                $db->table('bahan_baku')
                    ->where('bahan_baku_id', $bahanId)
                    ->update([
                        'stok_terkini'     => $stokBaru,
                        'waktu_diperbarui' => $now,
                    ]);

                if ($terpakai > 0) {
                    $riwayatStok->insert([
                        'bahan_baku_id'    => $bahanId,
                        'pesanan_id'       => $pesananId,
                        'pengguna_id'      => $stafId,
                        'jenis_perubahan'  => 'PEMAKAIAN',
                        'jumlah_perubahan' => -$terpakai,
                        'keterangan'       => 'Pemakaian otomatis resep saat kopi selesai dibuat (' . ($pesanan['nomor_pesanan'] ?? ('#' . $pesananId)) . ')',
                        'waktu_dibuat'     => $now,
                    ]);

                    $pemakaian[] = [
                        'nama'   => (string) $bahan['nama'],
                        'jumlah' => round($terpakai, 2),
                        'satuan' => (string) $bahan['satuan'],
                    ];
                    $baruDipotong = true;
                }
            }
        }

        $sync = $this->sinkronkanKetersediaanMenu($db, $stafId, false);

        return [
            'pemakaian'     => $pemakaian,
            'dinonaktifkan' => $sync['dinonaktifkan'],
            'baru_dipotong' => $baruDipotong,
        ];
    }

    /**
     * Mengecek status ketersediaan seluruh menu berdasarkan kecukupan bahan di tabel resep_menu.
     *
     * @return array<int, array{tersedia: bool, bahan_kurang: string[], estimasi_porsi: ?int}>
     */
    public function getStatusKetersediaanMenuMap(?BaseConnection $db = null): array
    {
        $db   = $db ?? Database::connect();
        $rows = $db->table('resep_menu rm')
            ->select('rm.menu_id, rm.jumlah_dibutuhkan, b.nama AS nama_bahan, b.satuan, b.stok_terkini')
            ->join('bahan_baku b', 'b.bahan_baku_id = rm.bahan_baku_id', 'inner')
            ->orderBy('rm.menu_id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $mid   = (int) $r['menu_id'];
            $butuh = (float) $r['jumlah_dibutuhkan'];
            $stok  = (float) $r['stok_terkini'];

            if (! isset($map[$mid])) {
                $map[$mid] = [
                    'tersedia'       => true,
                    'bahan_kurang'   => [],
                    'estimasi_porsi' => null,
                ];
            }

            if ($butuh > 0) {
                $porsi = (int) floor($stok / $butuh);
                $map[$mid]['estimasi_porsi'] = $map[$mid]['estimasi_porsi'] === null
                    ? $porsi
                    : min($map[$mid]['estimasi_porsi'], $porsi);

                if ($stok < $butuh) {
                    $map[$mid]['tersedia']       = false;
                    $map[$mid]['bahan_kurang'][] = (string) $r['nama_bahan'];
                }
            }
        }

        return $map;
    }

    /**
     * Otomatis menonaktifkan menu aktif yang bahan resepnya tidak cukup (< takaran 1 porsi).
     * Jika $aktifkanJikaCukup = true (mis. setelah restock), otomatis mengaktifkan kembali menu
     * yang sebelumnya dinonaktifkan otomatis karena kehabisan bahan.
     *
     * @return array{dinonaktifkan: string[], diaktifkan: string[]}
     */
    public function sinkronkanKetersediaanMenu(
        ?BaseConnection $db = null,
        ?int $penggunaId = null,
        bool $aktifkanJikaCukup = false
    ): array {
        $db        = $db ?? Database::connect();
        $statusMap = $this->getStatusKetersediaanMenuMap($db);
        if (empty($statusMap)) {
            return ['dinonaktifkan' => [], 'diaktifkan' => []];
        }

        $menus = $db->table('menu')
            ->select('menu_id, nama, aktif')
            ->whereIn('menu_id', array_keys($statusMap))
            ->orderBy('menu_id', 'ASC')
            ->get()
            ->getResultArray();

        $now           = date('Y-m-d H:i:sP');
        $logModel      = new LogAktivitasModel($db);
        $dinonaktifkan = [];
        $diaktifkan    = [];

        foreach ($menus as $m) {
            $mid     = (int) $m['menu_id'];
            $isAktif = DbHelper::toBool($m['aktif']);
            $info    = $statusMap[$mid] ?? null;
            if (! $info) {
                continue;
            }

            if ($isAktif && ! $info['tersedia']) {
                $db->table('menu')
                    ->where('menu_id', $mid)
                    ->update([
                        'aktif'            => 'false',
                        'waktu_diperbarui' => $now,
                    ]);

                $bahanKurangTxt = implode(', ', $info['bahan_kurang']);
                $logModel->catat(
                    $penggunaId,
                    'AUTO_NONAKTIF_MENU_STOK',
                    'menu',
                    $mid,
                    ['nama' => $m['nama'], 'bahan_kurang' => $info['bahan_kurang']],
                    'Menu "' . $m['nama'] . '" otomatis dinonaktifkan karena stok bahan tidak mencukupi (' . $bahanKurangTxt . ')'
                );
                $dinonaktifkan[] = (string) $m['nama'];
            } elseif (! $isAktif && $aktifkanJikaCukup && $info['tersedia']) {
                // Hanya aktifkan kembali otomatis jika sebelumnya dinonaktifkan karena stok habis
                $lastLog = $db->table('log_aktivitas')
                    ->select('jenis_aksi')
                    ->where('entitas', 'menu')
                    ->where('entitas_id', $mid)
                    ->whereIn('jenis_aksi', ['AUTO_NONAKTIF_MENU_STOK', 'UBAH_STATUS_MENU', 'NONAKTIF_MENU_DARURAT'])
                    ->orderBy('log_aktivitas_id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();

                $lastAksi = (string) ($lastLog['jenis_aksi'] ?? '');
                if (in_array($lastAksi, ['AUTO_NONAKTIF_MENU_STOK', 'NONAKTIF_MENU_DARURAT'], true)) {
                    $db->table('menu')
                        ->where('menu_id', $mid)
                        ->update([
                            'aktif'            => 'true',
                            'waktu_diperbarui' => $now,
                        ]);

                    $logModel->catat(
                        $penggunaId,
                        'AUTO_AKTIF_MENU_RESTOCK',
                        'menu',
                        $mid,
                        ['nama' => $m['nama']],
                        'Menu "' . $m['nama'] . '" otomatis diaktifkan kembali setelah stok bahan mencukupi'
                    );
                    $diaktifkan[] = (string) $m['nama'];
                }
            }
        }

        return [
            'dinonaktifkan' => $dinonaktifkan,
            'diaktifkan'    => $diaktifkan,
        ];
    }
}
