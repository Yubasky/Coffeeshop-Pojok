<?php

namespace App\Services;

use App\Models\LogAktivitasModel;
use App\Models\PembayaranModel;
use App\Models\ResepMenuModel;
use App\Models\RiwayatPesananModel;
use App\Models\RiwayatStokModel;
use Config\Database;
use RuntimeException;
use Throwable;

/**
 * Layanan transaksi pembayaran atomik (SELECT ... FOR UPDATE + potong stok resep_menu)
 * dan pembatalan pesanan beserta pengembalian stok otomatis.
 */
class PembayaranService
{
    /**
     * Konfirmasi pembayaran pesanan dalam satu transaksi atomik (FR-08, FR-18, BR-03).
     */
    public function konfirmasiPembayaran(
        int $pesananId,
        int $kasirId,
        int $shiftId,
        string $metode,
        ?int $uangDiterima = null
    ): int {
        $metodeUpper = strtoupper(trim($metode));
        if (! in_array($metodeUpper, ['TUNAI', 'QRIS'], true)) {
            throw new RuntimeException('Metode pembayaran harus TUNAI atau QRIS.');
        }

        $db           = Database::connect();
        (new PesananService())->batalkanPesananKedaluwarsa($db);
        $bayarModel   = new PembayaranModel($db);
        $riwayatStok  = new RiwayatStokModel($db);
        $logModel     = new LogAktivitasModel($db);
        $resepModel   = new ResepMenuModel($db);
        $now          = date('Y-m-d H:i:sP');

        $db->transBegin();
        try {
            $shiftAktif = $db->query(
                "SELECT shift_id FROM shift WHERE shift_id = ? AND status = 'AKTIF'",
                [$shiftId]
            )->getRowArray();

            if (! $shiftAktif) {
                throw new RuntimeException('Shift tidak aktif. Buka shift terlebih dahulu sebelum menerima pembayaran.');
            }

            $pesanan = $db->query(
                'SELECT pesanan_id, nomor_pesanan, status_pembayaran, status_pesanan, alasan_pembatalan, waktu_dibuat FROM pesanan WHERE pesanan_id = ? FOR UPDATE',
                [$pesananId]
            )->getRowArray();

            if (! $pesanan) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            if ($pesanan['status_pembayaran'] === 'LUNAS') {
                throw new RuntimeException('Pesanan sudah berstatus LUNAS.');
            }

            if ($pesanan['status_pesanan'] === 'DIBATALKAN') {
                if (($pesanan['alasan_pembatalan'] ?? null) === PesananService::AUTO_CANCEL_TIMEOUT_REASON) {
                    throw new RuntimeException('Pesanan ' . $pesanan['nomor_pesanan'] . ' telah melewati batas waktu pembayaran 15 menit dan otomatis dibatalkan.');
                }
                throw new RuntimeException('Pesanan yang sudah dibatalkan tidak dapat dibayar.');
            }

            $createdTs = strtotime((string) ($pesanan['waktu_dibuat'] ?? ''));
            if ($createdTs !== false && (time() - $createdTs) >= PesananService::UNPAID_TIMEOUT_SECONDS) {
                $db->transRollback();
                (new PesananService())->batalkanPesananKedaluwarsa($db);
                throw new RuntimeException('Pesanan ' . $pesanan['nomor_pesanan'] . ' telah melewati batas waktu pembayaran 15 menit dan otomatis dibatalkan.');
            }

            $totalRow = $db->query(
                'SELECT COALESCE(SUM(jumlah * harga_satuan), 0)::INTEGER AS total_tagihan FROM detail_pesanan WHERE pesanan_id = ?',
                [$pesananId]
            )->getRowArray();

            $jumlahDibayar = (int) ($totalRow['total_tagihan'] ?? 0);
            if ($jumlahDibayar <= 0) {
                throw new RuntimeException('Pesanan tidak memiliki item valid untuk dibayar.');
            }

            if ($metodeUpper === 'TUNAI' && ($uangDiterima === null || $uangDiterima < $jumlahDibayar)) {
                throw new RuntimeException('Uang diterima tunai harus lebih besar atau sama dengan total tagihan (Rp ' . number_format($jumlahDibayar, 0, ',', '.') . ').');
            }

            // Hitung akumulasi kebutuhan bahan baku berdasarkan tabel resep_menu
            $detailItems = $db->table('detail_pesanan')
                ->select('menu_id, jumlah')
                ->where('pesanan_id', $pesananId)
                ->get()
                ->getResultArray();

            $kebutuhanBahan = $resepModel->hitungKebutuhanBahan($detailItems);

            // Kunci baris bahan_baku secara berurutan (ASC) untuk mencegah deadlock & cek stok atomik
            foreach ($kebutuhanBahan as $req) {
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
                    throw new RuntimeException('Bahan baku #' . $bahanId . ' pada resep tidak ditemukan.');
                }

                $stokLama = (float) $bahan['stok_terkini'];
                if ($stokLama < $dibutuhkan) {
                    throw new RuntimeException(
                        'Stok bahan "' . $bahan['nama'] . '" tidak mencukupi (tersedia '
                        . number_format($stokLama, 2, ',', '.') . ' ' . $bahan['satuan']
                        . ', dibutuhkan ' . number_format($dibutuhkan, 2, ',', '.') . ' ' . $bahan['satuan'] . ').'
                    );
                }

                $stokBaru = round($stokLama - $dibutuhkan, 2);
                $db->table('bahan_baku')
                    ->where('bahan_baku_id', $bahanId)
                    ->update([
                        'stok_terkini'     => $stokBaru,
                        'waktu_diperbarui' => $now,
                    ]);

                $riwayatStok->insert([
                    'bahan_baku_id'    => $bahanId,
                    'pesanan_id'       => $pesananId,
                    'pengguna_id'      => $kasirId,
                    'jenis_perubahan'  => 'PEMAKAIAN',
                    'jumlah_perubahan' => -$dibutuhkan,
                    'keterangan'       => 'Pemakaian otomatis resep untuk ' . $pesanan['nomor_pesanan'],
                    'waktu_dibuat'     => $now,
                ]);
            }

            $db->table('pesanan')
                ->where('pesanan_id', $pesananId)
                ->update([
                    'status_pembayaran' => 'LUNAS',
                    'shift_id'          => $shiftId,
                    'waktu_diperbarui'  => $now,
                ]);

            $pembayaranId = (int) $bayarModel->insert([
                'pesanan_id'     => $pesananId,
                'kasir_id'       => $kasirId,
                'metode'         => $metodeUpper,
                'jumlah_dibayar' => $jumlahDibayar,
                'uang_diterima'  => $metodeUpper === 'TUNAI' ? $uangDiterima : null,
                'waktu_bayar'    => $now,
            ], true);

            $logModel->catat(
                $kasirId,
                'KONFIRMASI_PEMBAYARAN',
                'pesanan',
                $pesananId,
                [
                    'nomor_pesanan'  => $pesanan['nomor_pesanan'],
                    'metode'         => $metodeUpper,
                    'jumlah_dibayar' => $jumlahDibayar,
                    'bahan_dipotong' => count($kebutuhanBahan),
                ],
                'Konfirmasi pelunasan ' . $pesanan['nomor_pesanan'] . ' via ' . $metodeUpper . ' & potong stok resep otomatis'
            );

            // Sinkronkan ketersediaan menu: otomatis nonaktifkan menu yang bahan resepnya kini tidak cukup
            (new StokService())->sinkronkanKetersediaanMenu($db, $kasirId, false);

            $db->transCommit();

            return $pembayaranId;
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Membatalkan pesanan yang masih berstatus MENUNGGU secara atomik.
     * Bila pesanan sudah LUNAS, mengembalikan stok persis sebesar PEMAKAIAN pada riwayat_stok (FR-10, FR-18).
     */
    public function batalkanPesanan(
        int $pesananId,
        int $kasirId,
        string $alasan,
        ?int $shiftId = null
    ): void {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new RuntimeException('Alasan pembatalan wajib diisi.');
        }

        $db           = Database::connect();
        $riwayatModel = new RiwayatPesananModel($db);
        $riwayatStok  = new RiwayatStokModel($db);
        $logModel     = new LogAktivitasModel($db);
        $now          = date('Y-m-d H:i:sP');

        $db->transBegin();
        try {
            $pesanan = $db->query(
                'SELECT pesanan_id, nomor_pesanan, status_pembayaran, status_pesanan, shift_id FROM pesanan WHERE pesanan_id = ? FOR UPDATE',
                [$pesananId]
            )->getRowArray();

            if (! $pesanan) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            if ($pesanan['status_pesanan'] !== 'MENUNGGU') {
                throw new RuntimeException('Hanya pesanan berstatus MENUNGGU yang dapat dibatalkan.');
            }

            $jumlahDikembalikan = 0;
            if ($pesanan['status_pembayaran'] === 'LUNAS') {
                $pemakaianRows = $db->table('riwayat_stok')
                    ->where('pesanan_id', $pesananId)
                    ->where('jenis_perubahan', 'PEMAKAIAN')
                    ->orderBy('bahan_baku_id', 'ASC')
                    ->get()
                    ->getResultArray();

                foreach ($pemakaianRows as $pm) {
                    $bahanId = (int) $pm['bahan_baku_id'];
                    $kembali = round(abs((float) $pm['jumlah_perubahan']), 2);
                    if ($kembali <= 0) {
                        continue;
                    }

                    $bahan = $db->query(
                        'SELECT bahan_baku_id, stok_terkini FROM bahan_baku WHERE bahan_baku_id = ? FOR UPDATE',
                        [$bahanId]
                    )->getRowArray();

                    if ($bahan) {
                        $stokBaru = round((float) $bahan['stok_terkini'] + $kembali, 2);
                        $db->table('bahan_baku')
                            ->where('bahan_baku_id', $bahanId)
                            ->update([
                                'stok_terkini'     => $stokBaru,
                                'waktu_diperbarui' => $now,
                            ]);

                        $riwayatStok->insert([
                            'bahan_baku_id'    => $bahanId,
                            'pesanan_id'       => $pesananId,
                            'pengguna_id'      => $kasirId,
                            'jenis_perubahan'  => 'PENGEMBALIAN',
                            'jumlah_perubahan' => $kembali,
                            'keterangan'       => 'Pengembalian stok otomatis pembatalan ' . $pesanan['nomor_pesanan'],
                            'waktu_dibuat'     => $now,
                        ]);

                        $jumlahDikembalikan++;
                    }
                }
            }

            $db->table('pesanan')
                ->where('pesanan_id', $pesananId)
                ->update([
                    'status_pesanan'     => 'DIBATALKAN',
                    'shift_id'           => $pesanan['shift_id'] ?? $shiftId,
                    'dibatalkan_oleh_id' => $kasirId,
                    'waktu_batal'        => $now,
                    'alasan_pembatalan'  => mb_substr($alasan, 0, 255),
                    'waktu_diperbarui'   => $now,
                ]);

            $riwayatModel->insert([
                'pesanan_id'     => $pesananId,
                'status_lama'    => 'MENUNGGU',
                'status_baru'    => 'DIBATALKAN',
                'diubah_oleh_id' => $kasirId,
                'catatan'        => mb_substr($alasan, 0, 255),
                'waktu_dibuat'   => $now,
            ]);

            $logModel->catat(
                $kasirId,
                'PEMBATALAN_PESANAN',
                'pesanan',
                $pesananId,
                [
                    'nomor_pesanan'      => $pesanan['nomor_pesanan'],
                    'alasan'             => $alasan,
                    'bahan_dikembalikan' => $jumlahDikembalikan,
                ],
                'Pembatalan pesanan ' . $pesanan['nomor_pesanan']
            );

            // Jika stok dikembalikan dari pesanan lunas, otomatis aktifkan kembali menu yang sebelumnya nonaktif karena stok habis
            if ($jumlahDikembalikan > 0) {
                (new StokService())->sinkronkanKetersediaanMenu($db, $kasirId, true);
            }

            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
