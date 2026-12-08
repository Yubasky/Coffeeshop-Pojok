<?php

use App\Services\MockDataService;
use App\Services\PesananService;
use App\Services\UiHelper;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class OwnerAndOrderEnhancementsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $ownerSession = [
        'user' => [
            'id'       => 4,
            'nama'     => 'Maya',
            'username' => 'maya.owner',
            'role'     => 'OWNER',
        ],
    ];

    private array $pelangganSession = [
        'user' => [
            'id'       => 1,
            'nama'     => 'Ayu Lestari',
            'username' => 'ayu.pelanggan',
            'role'     => 'PELANGGAN',
        ],
    ];

    private array $kasirSession = [
        'user' => [
            'id'       => 2,
            'nama'     => 'Rina',
            'username' => 'rina.kasir',
            'role'     => 'KASIR',
        ],
    ];

    private function withFreshSession(array $base): array
    {
        $base['last_activity'] = time();
        return $base;
    }

    public function testUnpaidOrderAutoCancelsAfter15MinutesInMockMode(): void
    {
        $session = $this->withFreshSession($this->pelangganSession);

        // Initialize session via pelanggan status page
        $this->withSession($session)->get('pelanggan/status');

        $orders = session()->get('mock_orders') ?? [];
        $this->assertNotEmpty($orders);

        // Make order #1 older than 15 minutes (16 minutes ago)
        foreach ($orders as &$o) {
            if ((int) ($o['id'] ?? 0) === 1) {
                $o['waktu_dibuat_ts'] = time() - (16 * 60);
                $o['status_bayar']    = 'Belum Dibayar';
                $o['status_bar']      = 'Menunggu';
            }
        }
        unset($o);
        session()->set('mock_orders', $orders);

        $updated = MockDataService::getOrders();
        $first   = null;
        foreach ($updated as $o) {
            if ((int) ($o['id'] ?? 0) === 1) {
                $first = $o;
                break;
            }
        }

        $this->assertNotNull($first);
        $this->assertSame('Dibatalkan', $first['status_bar']);
        $this->assertSame(PesananService::AUTO_CANCEL_TIMEOUT_REASON, $first['alasan_pembatalan']);
        $this->assertSame(0, $first['sisa_detik_bayar']);
    }

    public function testUnpaidOrderShows15MinuteCountdownOnPelangganAndKasir(): void
    {
        $sessionPelanggan = $this->withFreshSession($this->pelangganSession);
        $resPelanggan     = $this->withSession($sessionPelanggan)->get('pelanggan/status/ORD-20261119-0001');
        $resPelanggan->assertOK();
        $resPelanggan->assertSee('Batas Waktu Pembayaran');
        $resPelanggan->assertSee('payment-countdown-timer');

        $sessionKasir = $this->withFreshSession($this->kasirSession);
        $resKasir     = $this->withSession($sessionKasir)->get('kasir/pembayaran/1');
        $resKasir->assertOK();
        $resKasir->assertSee('Batas Waktu Pembayaran (15 Menit)');
        $resKasir->assertDontSee('resep_menu');
        $resKasir->assertDontSee('PENGEMBALIAN');
    }

    public function testOwnerDashboardHasCleanReportAndNoDatabaseInfo(): void
    {
        $result = $this->withSession($this->withFreshSession($this->ownerSession))->get('owner/dashboard');
        $result->assertOK();
        $result->assertSee('Ekspor / Cetak Rekap');
        $result->assertSee('Laporan Rekapitulasi Pemasukan Operasional');
        $result->assertSee('I. Ringkasan Keuangan');
        $result->assertSee('V. Rekapitulasi per Shift');
        $result->assertDontSee('v_ringkasan_shift');
        $result->assertDontSee('PostgreSQL');
        $result->assertDontSee('database');
    }

    public function testOwnerMenuPaginates10ItemsPerPage(): void
    {
        $res1 = $this->withSession($this->withFreshSession($this->ownerSession))->get('owner/menu');
        $res1->assertOK();
        $body1 = $res1->getBody();
        $this->assertSame(10, substr_count($body1, 'id="resep-'));
        $res1->assertSee('Menampilkan');
        $res1->assertSee('Berikutnya');

        $res2 = $this->withSession($this->withFreshSession($this->ownerSession))->get('owner/menu?page=2');
        $res2->assertOK();
        $body2 = $res2->getBody();
        $this->assertSame(10, substr_count($body2, 'id="resep-'));

        $res3 = $this->withSession($this->withFreshSession($this->ownerSession))->get('owner/menu?page=3');
        $res3->assertOK();
        $body3 = $res3->getBody();
        $this->assertSame(2, substr_count($body3, 'id="resep-'));
    }

    public function testStokPageRemovesUnwantedCopyAndButtonsAndPaginates(): void
    {
        $session = $this->withFreshSession($this->ownerSession);
        // Seed 13 bahan items to verify 10-per-page pagination
        $this->withSession($session)->get('stok');
        $extraBahan = [];
        for ($i = 1; $i <= 13; $i++) {
            $extraBahan[] = [
                'id'           => $i,
                'nama'         => 'Bahan Uji ' . $i,
                'stok'         => 2000,
                'minimum'      => 1000,
                'satuan'       => 'gram',
                'status'       => 'Aman',
                'menu_terkait' => 'Menu Uji',
                'keyword'      => 'uji',
            ];
        }
        $session['mock_initialized'] = true;
        $session['mock_bahan']       = $extraBahan;
        $session['mock_mutasi']      = array_map(
            static fn(int $i): array => [
                'waktu'      => '08 Dec · 10.00 WIB',
                'keterangan' => 'Mutasi Uji #' . $i,
                'sumber'     => 'MASUK',
                'pelaku'     => 'Maya',
            ],
            range(1, 14)
        );
        $session['mock_shift'] = ['aktif' => true, 'jenis' => 'PAGI', 'jam' => '08.00–15.00 WIB', 'kasir' => 'Rina'];

        $resDaftar = $this->withSession($session)->get('stok');
        $resDaftar->assertOK();
        $resDaftar->assertDontSee('Stok berkurang');
        $resDaftar->assertDontSee('Lihat Detail');
        $resDaftar->assertDontSee('Lihat Semua Mutasi');
        $resDaftar->assertSee('Daftar Stok (13)');
        $resDaftar->assertSee('Bahan Uji 10');
        $resDaftar->assertDontSee('Bahan Uji 11');

        $resDaftarP2 = $this->withSession($session)->get('stok?page=2');
        $resDaftarP2->assertOK();
        $resDaftarP2->assertSee('Bahan Uji 11');
        $resDaftarP2->assertSee('Bahan Uji 13');

        $resMutasi = $this->withSession($session)->get('stok?tab=mutasi');
        $resMutasi->assertOK();
        $resMutasi->assertDontSee('Lihat Semua Mutasi');
        $resMutasi->assertSee('Mutasi Uji #10');
        $resMutasi->assertDontSee('Mutasi Uji #11');
    }

    public function testPenggunaPageSeparatesStafAndRiwayatShiftWithoutAuditLogTab(): void
    {
        $session = $this->withFreshSession($this->ownerSession);
        $session['mock_initialized'] = true;
        $session['mock_staff']       = array_map(
            static fn(int $i): array => [
                'id'       => $i,
                'nama'     => 'Staf Uji ' . $i,
                'username' => 'staf_uji_' . $i,
                'role'     => 'Kasir',
                'peran'    => 'KASIR',
                'aktif'    => true,
            ],
            range(1, 12)
        );
        $session['mock_riwayat_shift'] = array_map(
            static fn(int $i): array => [
                'tanggal'      => $i . ' Nov 2026',
                'staf'         => 'Petugas Shift #' . $i,
                'masuk_keluar' => '08.00–15.00',
                'jam_toko'     => '✓ Tertutup',
                'opname_tutup' => 'Rp 100.000 (5 trx)',
            ],
            range(1, 12)
        );
        $session['mock_shift'] = ['aktif' => true, 'jenis' => 'PAGI', 'jam' => '08.00–15.00 WIB', 'kasir' => 'Rina'];

        $resStaf = $this->withSession($session)->get('owner/pengguna?tab=staf');
        $resStaf->assertOK();
        $resStaf->assertSee('Staf Uji 10');
        $resStaf->assertDontSee('Staf Uji 11');
        $resStaf->assertDontSee('Petugas Shift #1');
        $resStaf->assertDontSee('v_ringkasan_shift');
        $resStaf->assertDontSee('FR-04');
        $resStaf->assertDontSee('Riwayat Akun / Audit Log Terbaru');
        // Audit Log pill inside main content must be gone (sidebar still has Audit Log nav link)
        $this->assertStringNotContainsString('class="pill">Audit Log</a>', $resStaf->getBody());

        $resShift = $this->withSession($session)->get('owner/pengguna?tab=shift');
        $resShift->assertOK();
        $resShift->assertSee('Petugas Shift #10');
        $resShift->assertDontSee('Petugas Shift #11');
        $resShift->assertDontSee('Staf Uji 1');
        $resShift->assertDontSee('v_ringkasan_shift');
    }

    public function testAuditLogPaginates10PerPageAndRemovesDatabaseInfo(): void
    {
        $session = $this->withFreshSession($this->ownerSession);
        $session['mock_initialized'] = true;
        $session['mock_audit']       = array_map(
            static fn(int $i): array => [
                'waktu'     => '08 Dec · 10.00',
                'pelaku'    => 'Owner',
                'aktivitas' => 'LOGIN_BERHASIL',
                'objek'     => 'Entri Audit #' . $i,
            ],
            range(1, 15)
        );
        $session['mock_shift'] = ['aktif' => true, 'jenis' => 'PAGI', 'jam' => '08.00–15.00 WIB', 'kasir' => 'Rina'];

        $res = $this->withSession($session)->get('owner/audit?tab=aktivitas');
        $res->assertOK();
        $res->assertSee('Entri Audit #10');
        $res->assertDontSee('Entri Audit #11');
        $res->assertDontSee('PostgreSQL');
        $res->assertDontSee('Mode Mock Session');
        $res->assertDontSee('log_aktivitas');
        $res->assertDontSee('riwayat_pesanan');
        $res->assertDontSee('riwayat_stok');

        $resP2 = $this->withSession($session)->get('owner/audit?tab=aktivitas&page=2');
        $resP2->assertOK();
        $resP2->assertSee('Entri Audit #11');
        $resP2->assertSee('Entri Audit #15');
    }

    public function testPaginationHelperCalculatesClampedBounds(): void
    {
        $pag = UiHelper::paginateArray(range(1, 23), 3, 10);
        $this->assertSame([21, 22, 23], $pag['items']);
        $this->assertSame(3, $pag['pagination']['page']);
        $this->assertSame(3, $pag['pagination']['totalPages']);
        $this->assertSame(21, $pag['pagination']['from']);
        $this->assertSame(23, $pag['pagination']['to']);

        // Out-of-range page clamps safely
        $clamped = UiHelper::paginateArray(range(1, 23), 99, 10);
        $this->assertSame(3, $clamped['pagination']['page']);
        $this->assertSame([21, 22, 23], $clamped['items']);
    }
}
