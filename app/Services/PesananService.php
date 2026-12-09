<?php

namespace App\Services;

use App\Models\DetailPesananModel;
use App\Models\LogAktivitasModel;
use App\Models\PesananModel;
use App\Models\RiwayatPesananModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use Throwable;

/**
 * Layanan pemesanan mandiri (Pelanggan), POS (Kasir), dan alur antrean Barista berbasis PostgreSQL.
 */
class PesananService
{
    public const MAX_UNPAID_ORDERS_PER_CUSTOMER = 2;
    public const ORDER_COOLDOWN_SECONDS         = 15;
    public const MAX_TOTAL_CUPS_PER_ORDER       = 20;
    public const UNPAID_TIMEOUT_MINUTES         = 15;
    public const UNPAID_TIMEOUT_SECONDS         = 900;
    public const AUTO_CANCEL_TIMEOUT_REASON     = 'Dibatalkan otomatis karena melewati batas waktu pembayaran 15 menit.';

    /**
     * Membatalkan otomatis seluruh pesanan BELUM_DIBAYAR & MENUNGGU yang melewati batas 15 menit.
     */
    public function batalkanPesananKedaluwarsa(?BaseConnection $db = null): int
    {
        $db     = $db ?? Database::connect();
        $nowTs  = time();
        $cutoff = date('Y-m-d H:i:sP', $nowTs - self::UNPAID_TIMEOUT_SECONDS);

        $candidates = $db->query(
            "SELECT pesanan_id, nomor_pesanan, dibuat_oleh_id, waktu_dibuat
             FROM pesanan
             WHERE status_pembayaran = 'BELUM_DIBAYAR'
               AND status_pesanan = 'MENUNGGU'
               AND waktu_dibuat <= ?",
            [$cutoff]
        )->getResultArray();

        if (empty($candidates)) {
            return 0;
        }

        $fallbackUser = $db->query(
            "SELECT pengguna_id
             FROM pengguna
             ORDER BY CASE WHEN peran = 'OWNER' THEN 0 ELSE 1 END, pengguna_id ASC
             LIMIT 1"
        )->getRowArray();
        $fallbackActorId = isset($fallbackUser['pengguna_id']) ? (int) $fallbackUser['pengguna_id'] : null;

        $cancelled = 0;
        foreach ($candidates as $cand) {
            $pid = (int) $cand['pesanan_id'];
            $now = date('Y-m-d H:i:sP');

            $db->transBegin();
            try {
                $locked = $db->query(
                    'SELECT pesanan_id, nomor_pesanan, dibuat_oleh_id, status_pembayaran, status_pesanan, waktu_dibuat
                     FROM pesanan
                     WHERE pesanan_id = ?
                     FOR UPDATE SKIP LOCKED',
                    [$pid]
                )->getRowArray();

                if (
                    ! $locked
                    || $locked['status_pembayaran'] !== 'BELUM_DIBAYAR'
                    || $locked['status_pesanan'] !== 'MENUNGGU'
                ) {
                    $db->transRollback();
                    continue;
                }

                $createdTs = strtotime((string) $locked['waktu_dibuat']);
                if ($createdTs !== false && ($nowTs - $createdTs) < self::UNPAID_TIMEOUT_SECONDS) {
                    $db->transRollback();
                    continue;
                }

                $actorId = ! empty($locked['dibuat_oleh_id']) ? (int) $locked['dibuat_oleh_id'] : $fallbackActorId;
                if ($actorId === null || $actorId <= 0) {
                    $db->transRollback();
                    continue;
                }

                $db->table('pesanan')
                    ->where('pesanan_id', $pid)
                    ->update([
                        'status_pesanan'     => 'DIBATALKAN',
                        'dibatalkan_oleh_id' => $actorId,
                        'waktu_batal'        => $now,
                        'alasan_pembatalan'  => self::AUTO_CANCEL_TIMEOUT_REASON,
                        'waktu_diperbarui'   => $now,
                    ]);

                (new RiwayatPesananModel($db))->insert([
                    'pesanan_id'     => $pid,
                    'status_lama'    => 'MENUNGGU',
                    'status_baru'    => 'DIBATALKAN',
                    'diubah_oleh_id' => $actorId,
                    'catatan'        => self::AUTO_CANCEL_TIMEOUT_REASON,
                    'waktu_dibuat'   => $now,
                ]);

                (new LogAktivitasModel($db))->catat(
                    null,
                    'PESANAN_KEDALUWARSA',
                    'pesanan',
                    $pid,
                    [
                        'nomor_pesanan' => $locked['nomor_pesanan'],
                        'batas_menit'   => self::UNPAID_TIMEOUT_MINUTES,
                    ],
                    'Pesanan ' . $locked['nomor_pesanan'] . ' dibatalkan otomatis karena melewati batas waktu pembayaran ' . self::UNPAID_TIMEOUT_MINUTES . ' menit'
                );

                $db->transCommit();
                $cancelled++;
            } catch (Throwable $e) {
                $db->transRollback();
            }
        }

        return $cancelled;
    }

    /**
     * Menghasilkan nomor pesanan unik format ORD-YYYYMMDD-NNNN berdasarkan tanggal WIB.
     */
    public function generateNomorPesanan(BaseConnection $db): string
    {
        $prefix = 'ORD-' . date('Ymd') . '-';
        $row    = $db->query(
            "SELECT MAX(SUBSTRING(nomor_pesanan FROM 14)::INTEGER) AS max_seq
             FROM pesanan
             WHERE nomor_pesanan LIKE ?",
            [$prefix . '%']
        )->getRowArray();

        $nextSeq = ((int) ($row['max_seq'] ?? 0)) + 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Membuat pesanan mandiri pelanggan (status BELUM_DIBAYAR & MENUNGGU).
     */
    public function buatPesananMandiri(
        int $pelangganId,
        string $namaPelanggan,
        array $cartItems,
        ?string $catatanGlobal = null,
        ?string $layanan = null,
        ?string $metode = null
    ): array {
        JamOperasionalService::assertTokoBuka();

        $totalCup = 0;
        foreach ($cartItems as $item) {
            $totalCup += (int) ($item['qty'] ?? $item['jumlah'] ?? 0);
        }
        if ($totalCup > self::MAX_TOTAL_CUPS_PER_ORDER) {
            throw new RuntimeException(
                'Total pesanan mandiri maksimal ' . self::MAX_TOTAL_CUPS_PER_ORDER . ' cup per transaksi. Untuk pesanan lebih besar, silakan pesan langsung di kasir.'
            );
        }

        $db = Database::connect();
        $this->batalkanPesananKedaluwarsa($db);

        $unpaidCount = $db->table('pesanan')
            ->where('dibuat_oleh_id', $pelangganId)
            ->where('status_pembayaran', 'BELUM_DIBAYAR')
            ->where('status_pesanan', 'MENUNGGU')
            ->countAllResults();

        if ($unpaidCount >= self::MAX_UNPAID_ORDERS_PER_CUSTOMER) {
            throw new RuntimeException(
                'Anda masih memiliki ' . $unpaidCount . ' pesanan yang belum dibayar (maksimal ' . self::MAX_UNPAID_ORDERS_PER_CUSTOMER . '). Selesaikan pembayaran atau batalkan salah satu pesanan terlebih dahulu.'
            );
        }

        $lastOrder = $db->table('pesanan')
            ->select('waktu_dibuat')
            ->where('dibuat_oleh_id', $pelangganId)
            ->orderBy('pesanan_id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($lastOrder && ! empty($lastOrder['waktu_dibuat'])) {
            $elapsed = time() - strtotime((string) $lastOrder['waktu_dibuat']);
            if ($elapsed < self::ORDER_COOLDOWN_SECONDS) {
                $sisa = max(1, self::ORDER_COOLDOWN_SECONDS - $elapsed);
                throw new RuntimeException('Mohon tunggu ' . $sisa . ' detik sebelum membuat pesanan baru.');
            }
        }

        return $this->createOrder(
            'MANDIRI',
            $pelangganId,
            $namaPelanggan,
            $cartItems,
            $catatanGlobal,
            bin2hex(random_bytes(16)),
            $this->formatInitialNote('Pesanan mandiri dibuat oleh pelanggan', $layanan, $metode)
        );
    }

    /**
     * Membatalkan pesanan BELUM_DIBAYAR milik pelanggan sendiri secara atomik.
     */
    public function batalkanPesananPelanggan(
        int $pesananId,
        int $pelangganId,
        string $alasan = 'Dibatalkan sendiri oleh pelanggan'
    ): array {
        $alasan = trim($alasan);
        if ($alasan === '') {
            $alasan = 'Dibatalkan sendiri oleh pelanggan';
        }
        $alasanShort = mb_substr($alasan, 0, 255);

        $db  = Database::connect();
        $this->batalkanPesananKedaluwarsa($db);
        $now = date('Y-m-d H:i:sP');

        $db->transBegin();
        try {
            $pesanan = $db->query(
                'SELECT pesanan_id, nomor_pesanan, dibuat_oleh_id, status_pembayaran, status_pesanan, alasan_pembatalan FROM pesanan WHERE pesanan_id = ? FOR UPDATE',
                [$pesananId]
            )->getRowArray();

            if (! $pesanan) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            if ((int) ($pesanan['dibuat_oleh_id'] ?? 0) !== $pelangganId) {
                throw new RuntimeException('Anda tidak memiliki izin untuk membatalkan pesanan ini.');
            }

            if ($pesanan['status_pembayaran'] !== 'BELUM_DIBAYAR') {
                throw new RuntimeException('Pesanan yang sudah dibayar hanya dapat dibatalkan melalui petugas kasir.');
            }

            if ($pesanan['status_pesanan'] !== 'MENUNGGU') {
                if (($pesanan['alasan_pembatalan'] ?? null) === self::AUTO_CANCEL_TIMEOUT_REASON) {
                    throw new RuntimeException('Pesanan ini telah otomatis dibatalkan karena melewati batas waktu pembayaran 15 menit.');
                }
                throw new RuntimeException('Pesanan ini sudah tidak dapat dibatalkan.');
            }

            $db->table('pesanan')
                ->where('pesanan_id', $pesananId)
                ->update([
                    'status_pesanan'     => 'DIBATALKAN',
                    'dibatalkan_oleh_id' => $pelangganId,
                    'waktu_batal'        => $now,
                    'alasan_pembatalan'  => $alasanShort,
                    'waktu_diperbarui'   => $now,
                ]);

            (new RiwayatPesananModel($db))->insert([
                'pesanan_id'     => $pesananId,
                'status_lama'    => 'MENUNGGU',
                'status_baru'    => 'DIBATALKAN',
                'diubah_oleh_id' => $pelangganId,
                'catatan'        => $alasanShort,
                'waktu_dibuat'   => $now,
            ]);

            (new LogAktivitasModel($db))->catat(
                $pelangganId,
                'PEMBATALAN_PESANAN_PELANGGAN',
                'pesanan',
                $pesananId,
                ['nomor_pesanan' => $pesanan['nomor_pesanan'], 'alasan' => $alasanShort],
                'Pelanggan membatalkan sendiri pesanan ' . $pesanan['nomor_pesanan']
            );

            $db->transCommit();

            return [
                'nomor_pesanan' => (string) $pesanan['nomor_pesanan'],
            ];
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Membuat pesanan langsung oleh Kasir (status BELUM_DIBAYAR & MENUNGGU).
     */
    public function buatPesananKasir(
        int $kasirId,
        string $namaPelanggan,
        array $items,
        ?string $catatanGlobal = null,
        ?string $layanan = null,
        ?string $metode = null
    ): array {
        JamOperasionalService::assertTokoBuka();

        $nama = trim($namaPelanggan) !== '' ? trim($namaPelanggan) : 'Pelanggan langsung';

        return $this->createOrder(
            'KASIR',
            $kasirId,
            $nama,
            $items,
            $catatanGlobal,
            null,
            $this->formatInitialNote('Pesanan langsung dibuat oleh kasir', $layanan, $metode)
        );
    }

    /**
     * Mengubah jumlah item pesanan berstatus BELUM_DIBAYAR & MENUNGGU (FR-07).
     */
    public function ubahItemPesananBelumDibayar(int $pesananId, int $kasirId, int $menuId, int $delta): void
    {
        if ($delta === 0) {
            return;
        }

        $db  = Database::connect();
        $this->batalkanPesananKedaluwarsa($db);
        $now = date('Y-m-d H:i:sP');

        $db->transBegin();
        try {
            $pesanan = $db->query(
                'SELECT pesanan_id, nomor_pesanan, dipesan_oleh, status_pembayaran, status_pesanan, alasan_pembatalan FROM pesanan WHERE pesanan_id = ? FOR UPDATE',
                [$pesananId]
            )->getRowArray();

            if (! $pesanan) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            if (strtoupper((string) ($pesanan['dipesan_oleh'] ?? '')) === 'MANDIRI') {
                throw new RuntimeException('Item pada pesanan mandiri (Online) yang dibuat oleh pelanggan tidak dapat diubah atau ditambahkan oleh kasir.');
            }

            if ($pesanan['status_pembayaran'] !== 'BELUM_DIBAYAR' || $pesanan['status_pesanan'] !== 'MENUNGGU') {
                if (($pesanan['alasan_pembatalan'] ?? null) === self::AUTO_CANCEL_TIMEOUT_REASON) {
                    throw new RuntimeException('Pesanan telah melewati batas waktu pembayaran 15 menit dan otomatis dibatalkan.');
                }
                throw new RuntimeException('Hanya pesanan belum dibayar yang masih menunggu yang itemnya dapat diubah.');
            }

            $detailModel = new DetailPesananModel($db);
            $detail      = $detailModel
                ->where('pesanan_id', $pesananId)
                ->where('menu_id', $menuId)
                ->orderBy('detail_pesanan_id', 'ASC')
                ->first();

            if ($detail) {
                $qtyBaru = (int) $detail['jumlah'] + $delta;
                if ($qtyBaru > 99) {
                    throw new RuntimeException('Jumlah per item maksimal 99.');
                }

                if ($qtyBaru <= 0) {
                    $totalBaris = $detailModel->where('pesanan_id', $pesananId)->countAllResults();
                    if ($totalBaris <= 1) {
                        throw new RuntimeException('Pesanan harus memiliki minimal 1 item. Gunakan Batalkan Pesanan jika ingin membatalkan.');
                    }
                    $detailModel->delete((int) $detail['detail_pesanan_id']);
                } else {
                    $detailModel->update((int) $detail['detail_pesanan_id'], [
                        'jumlah'           => $qtyBaru,
                        'waktu_diperbarui' => $now,
                    ]);
                }
            } else {
                if ($delta <= 0) {
                    throw new RuntimeException('Item belum ada pada pesanan.');
                }
                if ($delta > 99) {
                    throw new RuntimeException('Jumlah per item maksimal 99.');
                }

                $menu = $db->table('menu')
                    ->where('menu_id', $menuId)
                    ->where('aktif', 'TRUE', false)
                    ->get()
                    ->getRowArray();

                if (! $menu) {
                    throw new RuntimeException('Menu tidak ditemukan atau sedang nonaktif.');
                }

                $detailModel->insert([
                    'pesanan_id'       => $pesananId,
                    'menu_id'          => $menuId,
                    'jumlah'           => $delta,
                    'harga_satuan'     => (int) $menu['harga'],
                    'catatan'          => null,
                    'waktu_dibuat'     => $now,
                    'waktu_diperbarui' => $now,
                ]);
            }

            $db->table('pesanan')
                ->where('pesanan_id', $pesananId)
                ->update(['waktu_diperbarui' => $now]);

            (new LogAktivitasModel($db))->catat(
                $kasirId,
                'UBAH_ITEM_PESANAN',
                'pesanan',
                $pesananId,
                ['nomor_pesanan' => $pesanan['nomor_pesanan'], 'menu_id' => $menuId, 'delta' => $delta],
                'Kasir mengubah item pada pesanan ' . $pesanan['nomor_pesanan']
            );

            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Memajukan status pengerjaan Barista secara searah: MENUNGGU -> DIPROSES -> SELESAI (FR-13).
     * Saat SELESAI, memastikan stok bahan sesuai resep telah terpotong & menyinkronkan ketersediaan menu.
     *
     * @return array{pemakaian: array<int, array<string, mixed>>, dinonaktifkan: string[]}
     */
    public function transisiStatusBarista(int $pesananId, int $stafId, string $statusTujuan): array
    {
        $statusTujuan = strtoupper(trim($statusTujuan));
        if (! in_array($statusTujuan, ['DIPROSES', 'SELESAI'], true)) {
            throw new RuntimeException('Status tujuan Barista tidak valid.');
        }

        $db  = Database::connect();
        $now = date('Y-m-d H:i:sP');

        $db->transBegin();
        $pesanan = $db->query(
            'SELECT pesanan_id, nomor_pesanan, status_pembayaran, status_pesanan FROM pesanan WHERE pesanan_id = ? FOR UPDATE',
            [$pesananId]
        )->getRowArray();

        if (! $pesanan) {
            $db->transRollback();
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        $statusLama = (string) $pesanan['status_pesanan'];
        $valid      = ($pesanan['status_pembayaran'] === 'LUNAS') && (
            ($statusLama === 'MENUNGGU' && $statusTujuan === 'DIPROSES') ||
            ($statusLama === 'DIPROSES' && $statusTujuan === 'SELESAI')
        );

        if (! $valid) {
            $db->transRollback();
            try {
                (new LogAktivitasModel($db))->catat(
                    $stafId,
                    'TRANSISI_STATUS_DITOLAK',
                    'pesanan',
                    $pesananId,
                    [
                        'nomor_pesanan'     => $pesanan['nomor_pesanan'],
                        'status_pembayaran' => $pesanan['status_pembayaran'],
                        'status_lama'       => $statusLama,
                        'status_tujuan'     => $statusTujuan,
                    ],
                    'Transisi status pesanan ' . $pesanan['nomor_pesanan'] . ' ditolak (' . $statusLama . ' -> ' . $statusTujuan . ')'
                );
            } catch (Throwable $ignored) {
            }

            throw new RuntimeException('Transisi status tidak diizinkan (' . $statusLama . ' → ' . $statusTujuan . ').');
        }

        try {
            $db->table('pesanan')
                ->where('pesanan_id', $pesananId)
                ->update([
                    'status_pesanan'   => $statusTujuan,
                    'waktu_diperbarui' => $now,
                ]);

            (new RiwayatPesananModel($db))->insert([
                'pesanan_id'     => $pesananId,
                'status_lama'    => $statusLama,
                'status_baru'    => $statusTujuan,
                'diubah_oleh_id' => $stafId,
                'catatan'        => $statusTujuan === 'DIPROSES' ? 'Staf mulai menyeduh pesanan' : 'Pesanan selesai diracik dan siap diambil',
                'waktu_dibuat'   => $now,
            ]);

            (new LogAktivitasModel($db))->catat(
                $stafId,
                $statusTujuan === 'DIPROSES' ? 'MULAI_SEDUH' : 'SELESAI_SEDUH',
                'pesanan',
                $pesananId,
                ['nomor_pesanan' => $pesanan['nomor_pesanan'], 'status_baru' => $statusTujuan],
                'Status pesanan ' . $pesanan['nomor_pesanan'] . ' diperbarui ke ' . $statusTujuan
            );

            $stokInfo = ['pemakaian' => [], 'dinonaktifkan' => []];
            if ($statusTujuan === 'SELESAI') {
                $stokInfo = (new StokService())->pastikanStokPesananTerpotong($pesananId, $stafId, $db);
            }

            $db->transCommit();

            return [
                'pemakaian'     => $stokInfo['pemakaian'] ?? [],
                'dinonaktifkan' => $stokInfo['dinonaktifkan'] ?? [],
            ];
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    /**
     * Ambil satu pesanan terformat berdasarkan ID.
     */
    public function getPesananById(int $pesananId): ?array
    {
        $this->batalkanPesananKedaluwarsa();

        $row = (new PesananModel())->find($pesananId);
        if (! is_array($row)) {
            return null;
        }

        $formatted = $this->formatPesananList([$row]);

        return $formatted[0] ?? null;
    }

    /**
     * Ambil satu pesanan terformat berdasarkan nomor_pesanan.
     */
    public function getPesananByNomor(string $nomorPesanan): ?array
    {
        $this->batalkanPesananKedaluwarsa();

        $row = (new PesananModel())->where('nomor_pesanan', trim($nomorPesanan))->first();
        if (! is_array($row)) {
            return null;
        }

        $formatted = $this->formatPesananList([$row]);

        return $formatted[0] ?? null;
    }

    /**
     * Ambil daftar pesanan untuk layar POS Kasir beserta filter tanggal, kanal, status, dan pencarian.
     */
    public function getDaftarPesananKasir(
        string $kanal = 'Semua',
        string $status = 'Semua',
        string $search = '',
        string $tanggal = ''
    ): array {
        $db = Database::connect();
        $this->batalkanPesananKedaluwarsa($db);

        $hariIni = date('Y-m-d');
        $todayCount = (int) $db->table('pesanan')
            ->where('waktu_dibuat >=', $hariIni . ' 00:00:00+07:00')
            ->where('waktu_dibuat <=', $hariIni . ' 23:59:59+07:00')
            ->countAllResults();

        $builder = $db->table('pesanan');
        if ($tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) === 1) {
            $builder->where('waktu_dibuat >=', $tanggal . ' 00:00:00+07:00')
                ->where('waktu_dibuat <=', $tanggal . ' 23:59:59+07:00');
        }

        $rows = $builder
            ->orderBy("CASE WHEN status_pembayaran = 'BELUM_DIBAYAR' AND status_pesanan <> 'DIBATALKAN' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('waktu_dibuat', 'DESC')
            ->orderBy('pesanan_id', 'DESC')
            ->limit(200)
            ->get()
            ->getResultArray();

        $allOrders    = $this->formatPesananList($rows);
        $onlineCount  = count(array_filter($allOrders, static fn(array $o): bool => $o['kanal'] === 'Online'));
        $offlineCount = count(array_filter($allOrders, static fn(array $o): bool => $o['kanal'] === 'Offline'));

        $search = trim($search);
        $orders = array_values(array_filter($allOrders, static function (array $o) use ($kanal, $status, $search): bool {
            if ($kanal !== 'Semua' && $o['kanal'] !== $kanal) {
                return false;
            }
            if ($status !== 'Semua' && $o['status_bayar'] !== $status) {
                return false;
            }
            if ($search !== '') {
                $haystack = $o['nomor_pendek'] . ' ' . $o['kode'] . ' ' . $o['pelanggan'];
                if (stripos($haystack, $search) === false) {
                    return false;
                }
            }
            return true;
        }));

        return [
            'orders'       => $orders,
            'totalOrders'  => count($allOrders),
            'todayOrders'  => $todayCount,
            'onlineCount'  => $onlineCount,
            'offlineCount' => $offlineCount,
        ];
    }

    /**
     * Ambil antrean pesanan LUNAS (MENUNGGU & DIPROSES) untuk Bar Display urut waktu_bayar terlama.
     */
    public function getAntreanBarista(): array
    {
        $db   = Database::connect();
        $rows = $db->table('pesanan p')
            ->select('p.*')
            ->join('pembayaran pb', 'pb.pesanan_id = p.pesanan_id', 'inner')
            ->where('p.status_pembayaran', 'LUNAS')
            ->whereIn('p.status_pesanan', ['MENUNGGU', 'DIPROSES'])
            ->orderBy('pb.waktu_bayar', 'ASC')
            ->orderBy('p.pesanan_id', 'ASC')
            ->get()
            ->getResultArray();

        $formatted = $this->formatPesananList($rows);

        return [
            'menunggu' => array_values(array_filter($formatted, static fn(array $o): bool => $o['status_bar'] === 'Menunggu')),
            'diproses' => array_values(array_filter($formatted, static fn(array $o): bool => $o['status_bar'] === 'Diproses')),
        ];
    }

    /**
     * Ambil riwayat pesanan milik satu pelanggan (FR-11, BR-09).
     */
    public function getPesananPelanggan(int $pelangganId, int $limit = 20): array
    {
        $this->batalkanPesananKedaluwarsa();

        $rows = (new PesananModel())
            ->where('dibuat_oleh_id', $pelangganId)
            ->orderBy('waktu_dibuat', 'DESC')
            ->orderBy('pesanan_id', 'DESC')
            ->findAll($limit);

        return $this->formatPesananList($rows);
    }

    /**
     * Melengkapi daftar baris pesanan dengan detail_pesanan dan pembayaran agar seragam untuk seluruh view.
     */
    public function formatPesananList(array $pesananRows): array
    {
        if (empty($pesananRows)) {
            return [];
        }

        $db         = Database::connect();
        $pesananIds = array_map(static fn(array $r): int => (int) $r['pesanan_id'], $pesananRows);

        $detailRows = $db->table('detail_pesanan dp')
            ->select('dp.pesanan_id, dp.menu_id, dp.jumlah, dp.harga_satuan, dp.catatan, m.nama AS nama_menu')
            ->join('menu m', 'm.menu_id = dp.menu_id', 'left')
            ->whereIn('dp.pesanan_id', $pesananIds)
            ->orderBy('dp.detail_pesanan_id', 'ASC')
            ->get()
            ->getResultArray();

        $itemsByOrder = [];
        foreach ($detailRows as $d) {
            $pid = (int) $d['pesanan_id'];
            $itemsByOrder[$pid][] = [
                'menu_id' => (int) $d['menu_id'],
                'nama'    => (string) ($d['nama_menu'] ?? 'Menu #' . $d['menu_id']),
                'qty'     => (int) $d['jumlah'],
                'harga'   => (int) $d['harga_satuan'],
                'catatan' => $d['catatan'] ?? '',
            ];
        }

        $payRows = $db->table('pembayaran pb')
            ->select('pb.*, u.nama AS nama_kasir')
            ->join('pengguna u', 'u.pengguna_id = pb.kasir_id', 'left')
            ->whereIn('pb.pesanan_id', $pesananIds)
            ->get()
            ->getResultArray();

        $payByOrder = [];
        foreach ($payRows as $p) {
            $payByOrder[(int) $p['pesanan_id']] = $p;
        }

        $initRows = $db->table('riwayat_pesanan')
            ->select('pesanan_id, catatan')
            ->whereIn('pesanan_id', $pesananIds)
            ->where('status_lama IS NULL', null, false)
            ->where('status_baru', 'MENUNGGU')
            ->get()
            ->getResultArray();

        $prefByOrder = [];
        foreach ($initRows as $ir) {
            $prefByOrder[(int) $ir['pesanan_id']] = $this->parseInitialNote($ir['catatan'] ?? null);
        }

        // Ambil waktu transisi DIPROSES (mulai diseduh) & SELESAI dari riwayat_pesanan
        $stageRows = $db->table('riwayat_pesanan')
            ->select('pesanan_id, status_baru, waktu_dibuat')
            ->whereIn('pesanan_id', $pesananIds)
            ->whereIn('status_baru', ['DIPROSES', 'SELESAI'])
            ->orderBy('riwayat_pesanan_id', 'ASC')
            ->get()
            ->getResultArray();

        $stageTimeByOrder = [];
        foreach ($stageRows as $sr) {
            $pid = (int) $sr['pesanan_id'];
            $st  = (string) $sr['status_baru'];
            if (! isset($stageTimeByOrder[$pid][$st])) {
                $stageTimeByOrder[$pid][$st] = strtotime((string) $sr['waktu_dibuat']) ?: null;
            }
        }

        $result = [];
        foreach ($pesananRows as $row) {
            $pid   = (int) $row['pesanan_id'];
            $items = $itemsByOrder[$pid] ?? [];
            $pay   = $payByOrder[$pid] ?? null;
            $pref  = $prefByOrder[$pid] ?? ['layanan' => null, 'metode' => null];

            $total = 0;
            $notes = [];
            foreach ($items as $it) {
                $total += $it['qty'] * $it['harga'];
                $note   = trim((string) $it['catatan']);
                if ($note !== '' && ! in_array($note, $notes, true)) {
                    $notes[] = $note;
                }
            }
            if ($pay && isset($pay['jumlah_dibayar'])) {
                $total = (int) $pay['jumlah_dibayar'];
            }

            $kode         = (string) $row['nomor_pesanan'];
            $suffix       = substr($kode, -4);
            $statusBayar  = $row['status_pembayaran'] === 'LUNAS' ? 'Lunas' : 'Belum Dibayar';
            $statusBarMap = [
                'MENUNGGU'   => 'Menunggu',
                'DIPROSES'   => 'Diproses',
                'SELESAI'    => 'Selesai',
                'DIBATALKAN' => 'Dibatalkan',
            ];
            $statusBar = $statusBarMap[$row['status_pesanan']] ?? 'Menunggu';

            $waktuRef       = $pay['waktu_bayar'] ?? $row['waktu_dibuat'];
            $tsDibuat       = strtotime((string) $row['waktu_dibuat']) ?: time();
            $batasBayarTs   = $tsDibuat + self::UNPAID_TIMEOUT_SECONDS;
            $isUnpaidActive = $row['status_pembayaran'] === 'BELUM_DIBAYAR' && $row['status_pesanan'] === 'MENUNGGU';
            $sisaDetikBayar = $isUnpaidActive ? max(0, $batasBayarTs - time()) : 0;

            $tsMulai        = strtotime((string) ($row['waktu_diperbarui'] ?? $row['waktu_dibuat']));
            $tsDiproses     = $stageTimeByOrder[$pid]['DIPROSES'] ?? ($row['status_pesanan'] === 'DIPROSES' ? $tsMulai : null);
            $tsSelesai      = $stageTimeByOrder[$pid]['SELESAI'] ?? ($row['status_pesanan'] === 'SELESAI' ? $tsMulai : null);
            $brewRefStart   = $tsDiproses ?? $tsMulai;
            $brewRefEnd     = $tsSelesai ?? time();
            $elapsed        = max(0, $brewRefEnd - $brewRefStart);
            $durasi         = sprintf('%02d:%02d', intdiv($elapsed, 60), $elapsed % 60);

            $uangDiterima = isset($pay['uang_diterima']) && $pay['uang_diterima'] !== null
                ? (int) $pay['uang_diterima']
                : null;
            $kembalian = $uangDiterima !== null ? max(0, $uangDiterima - $total) : 0;

            $metodeDisplay = $pay
                ? ($pay['metode'] === 'TUNAI'
                    ? 'Tunai'
                    : (($pref['metode'] !== null && $pref['metode'] !== 'Tunai') ? $pref['metode'] : 'QRIS'))
                : ($pref['metode'] ?? 'QRIS');

            $result[] = [
                'id'                => $pid,
                'kode'              => $kode,
                'nomor_pendek'      => '#' . $suffix,
                'pelanggan'         => (string) ($row['nama_pelanggan'] ?: 'Pelanggan'),
                'kanal'             => $row['dipesan_oleh'] === 'MANDIRI' ? 'Online' : 'Offline',
                'dipesan_oleh'      => (string) $row['dipesan_oleh'],
                'layanan'           => $pref['layanan'] ?? ($row['dipesan_oleh'] === 'MANDIRI' ? 'Mandiri (Online)' : 'Kasir (Langsung)'),
                'status_bayar'      => $statusBayar,
                'status_pembayaran' => (string) $row['status_pembayaran'],
                'metode'            => $metodeDisplay,
                'status_bar'        => $statusBar,
                'status_pesanan'    => (string) $row['status_pesanan'],
                'dikirim_barista'   => $row['status_pembayaran'] === 'LUNAS' && $row['status_pesanan'] !== 'DIBATALKAN',
                'waktu'             => date('d M · H.i', $tsDibuat) . ' WIB',
                'tanggal_iso'       => date('Y-m-d', $tsDibuat),
                'waktu_dibuat_ts'   => $tsDibuat,
                'batas_bayar_ts'    => $batasBayarTs,
                'batas_bayar_wib'   => date('H.i', $batasBayarTs) . ' WIB',
                'sisa_detik_bayar'  => $sisaDetikBayar,
                'waktu_bayar'       => $pay ? date('d M Y · H.i', strtotime((string) $waktuRef)) . ' WIB' : null,
                'waktu_diproses'    => $tsDiproses ? date('d M · H.i', $tsDiproses) . ' WIB' : null,
                'waktu_diproses_ts' => $tsDiproses,
                'waktu_selesai'     => $tsSelesai ? date('d M · H.i', $tsSelesai) . ' WIB' : null,
                'durasi'            => $durasi,
                'total'             => $total,
                'uang_diterima'     => $uangDiterima,
                'kembalian'         => $kembalian,
                'nama_kasir'        => $pay['nama_kasir'] ?? null,
                'catatan'           => implode('; ', $notes),
                'alasan_pembatalan' => $row['alasan_pembatalan'] ?? null,
                'dibuat_oleh_id'    => isset($row['dibuat_oleh_id']) ? (int) $row['dibuat_oleh_id'] : null,
                'shift_id'          => isset($row['shift_id']) ? (int) $row['shift_id'] : null,
                'items'             => $items,
            ];
        }

        return $result;
    }

    private function createOrder(
        string $sumber,
        int $penggunaId,
        string $namaPelanggan,
        array $rawItems,
        ?string $catatanGlobal,
        ?string $tokenSesi,
        string $catatanRiwayat
    ): array {
        if (empty($rawItems)) {
            throw new RuntimeException('Keranjang / daftar item pesanan masih kosong.');
        }

        $db  = Database::connect();
        $now = date('Y-m-d H:i:sP');

        $normalizedItems = [];
        foreach ($rawItems as $item) {
            $menuId = (int) ($item['menu_id'] ?? $item['id'] ?? 0);
            $qty    = (int) ($item['qty'] ?? $item['jumlah'] ?? 0);
            if ($menuId <= 0 || $qty < 1 || $qty > 99) {
                throw new RuntimeException('Jumlah tiap item pesanan harus antara 1 sampai 99.');
            }
            $itemNote = trim((string) ($item['catatan'] ?? ''));
            $note     = $itemNote !== '' ? $itemNote : trim((string) ($catatanGlobal ?? ''));
            $normalizedItems[] = [
                'menu_id' => $menuId,
                'qty'     => $qty,
                'catatan' => $note !== '' ? mb_substr($note, 0, 100) : null,
            ];
        }

        $menuIds  = array_values(array_unique(array_column($normalizedItems, 'menu_id')));
        $menuRows = $db->table('menu')
            ->whereIn('menu_id', $menuIds)
            ->get()
            ->getResultArray();

        $menuById = [];
        foreach ($menuRows as $m) {
            $menuById[(int) $m['menu_id']] = $m;
        }

        $stokMap = (new StokService())->getStatusKetersediaanMenuMap($db);

        foreach ($normalizedItems as $ni) {
            $m = $menuById[$ni['menu_id']] ?? null;
            if (! $m || ! DbHelper::toBool($m['aktif'])) {
                throw new RuntimeException('Salah satu menu yang dipilih sedang tidak tersedia / nonaktif.');
            }
            $stokInfo = $stokMap[$ni['menu_id']] ?? null;
            if ($stokInfo !== null && ! $stokInfo['tersedia']) {
                throw new RuntimeException('Menu "' . $m['nama'] . '" sedang tidak tersedia karena bahan bakunya habis.');
            }
            if ($stokInfo !== null && $stokInfo['estimasi_porsi'] !== null && $ni['qty'] > $stokInfo['estimasi_porsi']) {
                throw new RuntimeException('Stok bahan untuk "' . $m['nama'] . '" saat ini hanya mencukupi maksimal ' . $stokInfo['estimasi_porsi'] . ' cup.');
            }
        }

        $db->transBegin();
        try {
            $nomorPesanan = $this->generateNomorPesanan($db);
            $pesananId    = (int) (new PesananModel($db))->insert([
                'nomor_pesanan'        => $nomorPesanan,
                'dipesan_oleh'         => $sumber,
                'token_sesi_pelanggan' => $tokenSesi,
                'nama_pelanggan'       => mb_substr(trim($namaPelanggan), 0, 100),
                'status_pembayaran'    => 'BELUM_DIBAYAR',
                'status_pesanan'       => 'MENUNGGU',
                'shift_id'             => null,
                'dibuat_oleh_id'       => $penggunaId,
                'dibatalkan_oleh_id'   => null,
                'waktu_batal'          => null,
                'alasan_pembatalan'    => null,
                'waktu_dibuat'         => $now,
                'waktu_diperbarui'     => $now,
            ], true);

            $detailModel = new DetailPesananModel($db);
            foreach ($normalizedItems as $ni) {
                $detailModel->insert([
                    'pesanan_id'       => $pesananId,
                    'menu_id'          => $ni['menu_id'],
                    'jumlah'           => $ni['qty'],
                    'harga_satuan'     => (int) $menuById[$ni['menu_id']]['harga'],
                    'catatan'          => $ni['catatan'],
                    'waktu_dibuat'     => $now,
                    'waktu_diperbarui' => $now,
                ]);
            }

            (new RiwayatPesananModel($db))->insert([
                'pesanan_id'     => $pesananId,
                'status_lama'    => null,
                'status_baru'    => 'MENUNGGU',
                'diubah_oleh_id' => $penggunaId,
                'catatan'        => $catatanRiwayat,
                'waktu_dibuat'   => $now,
            ]);

            $db->transCommit();

            return [
                'pesanan_id'    => $pesananId,
                'nomor_pesanan' => $nomorPesanan,
            ];
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    private function formatInitialNote(string $baseNote, ?string $layanan, ?string $metode): string
    {
        $layananClean = null;
        $layananTrim  = trim((string) $layanan);
        if (strcasecmp($layananTrim, 'Take Away') === 0) {
            $layananClean = 'Take Away';
        } elseif (strcasecmp($layananTrim, 'Minum di Tempat') === 0) {
            $layananClean = 'Minum di Tempat';
        }

        $metodeClean = UiHelper::normalizePaymentMethod($metode);

        $meta = [];
        if ($layananClean !== null) {
            $meta[] = 'Layanan: ' . $layananClean;
        }
        if ($metodeClean !== null) {
            $meta[] = 'Metode: ' . $metodeClean;
        }

        if (empty($meta)) {
            return mb_substr($baseNote, 0, 255);
        }

        return mb_substr($baseNote . ' [' . implode(' | ', $meta) . ']', 0, 255);
    }

    /**
     * @return array{layanan: ?string, metode: ?string}
     */
    private function parseInitialNote(?string $catatan): array
    {
        $text    = (string) $catatan;
        $layanan = null;
        $metode  = null;

        if (preg_match('/Layanan:\s*(Minum di Tempat|Take Away)/i', $text, $m)) {
            $layanan = strcasecmp($m[1], 'Take Away') === 0 ? 'Take Away' : 'Minum di Tempat';
        }

        if (preg_match('/Metode:\s*([^|\]]+)/i', $text, $m)) {
            $metode = UiHelper::normalizePaymentMethod($m[1]);
        }

        return [
            'layanan' => $layanan,
            'metode'  => $metode,
        ];
    }
}
