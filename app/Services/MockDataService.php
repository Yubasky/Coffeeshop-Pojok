<?php

namespace App\Services;

/**
 * In-memory & session-backed mock data service for UI/UX demo
 * aligned with Double-Job (1 Staf/Shift), Remote Stock Alerts, and Figma Hi-Fi.
 */
class MockDataService
{
    public static function initSession(): void
    {
        $session = session();

        if (! $session->has('mock_initialized')) {
            $session->set('mock_initialized', true);
            $session->set('mock_menus', self::defaultMenus());
            $session->set('mock_orders', self::defaultOrders());
            $session->set('mock_cart', [
                [
                    'menu_id' => 1,
                    'nama'    => 'Kopi Susu Gading',
                    'harga'   => 18000,
                    'qty'     => 2,
                    'catatan' => 'Less sugar, es sedikit',
                ],
            ]);
            $session->set('mock_shift', [
                'aktif'          => true,
                'jenis'          => 'PAGI',
                'jam'            => '08.00–15.00 WIB',
                'kasir'          => 'Rina',
                'barista'        => 'Rina (Double Job)',
                'waktu_buka'     => '08.00 WIB',
                'stok_awal_cek'  => true,
            ]);
            $session->set('mock_bahan', self::defaultBahan());
            $session->set('mock_mutasi', self::defaultMutasi());
            $session->set('mock_staff', self::defaultStaff());
            $session->set('mock_riwayat_shift', self::defaultRiwayatShift());
            $session->set('mock_audit', self::defaultAudit());
        }
    }

    public static function getUsers(): array
    {
        return [
            'pelanggan' => ['id' => 1, 'nama' => 'Ayu Lestari', 'username' => 'ayu.pelanggan', 'role' => 'PELANGGAN'],
            'staf'      => ['id' => 2, 'nama' => 'Rina', 'username' => 'rina.staf', 'role' => 'KASIR'],
            'kasir'     => ['id' => 2, 'nama' => 'Rina', 'username' => 'rina.kasir', 'role' => 'KASIR'],
            'barista'   => ['id' => 3, 'nama' => 'Budi', 'username' => 'budi.staf', 'role' => 'BARISTA'],
            'owner'     => ['id' => 4, 'nama' => 'Maya', 'username' => 'maya.owner', 'role' => 'OWNER'],
        ];
    }

    public static function getMenus(): array
    {
        self::initSession();
        $menus = session()->get('mock_menus') ?? [];

        $defaultsById   = [];
        $defaultsByName = [];
        foreach (self::defaultMenus() as $def) {
            $defaultsById[$def['id']]                 = $def['deskripsi'];
            $defaultsByName[strtolower($def['nama'])] = $def['deskripsi'];
        }

        foreach ($menus as &$m) {
            if (! isset($m['deskripsi']) || trim((string) $m['deskripsi']) === '') {
                $m['deskripsi'] = $defaultsById[$m['id'] ?? 0]
                    ?? $defaultsByName[strtolower((string) ($m['nama'] ?? ''))]
                    ?? '';
            }
        }
        unset($m);

        return $menus;
    }

    public static function getOrders(): array
    {
        self::initSession();
        $orders  = session()->get('mock_orders') ?? [];
        $now     = time();
        $changed = false;

        foreach ($orders as &$o) {
            if (! isset($o['waktu_dibuat_ts'])) {
                $o['waktu_dibuat_ts'] = $now;
                $changed              = true;
            }
            $batasTs          = ((int) $o['waktu_dibuat_ts']) + PesananService::UNPAID_TIMEOUT_SECONDS;
            $o['batas_bayar_ts']  = $batasTs;
            $o['batas_bayar_wib'] = date('H.i', $batasTs) . ' WIB';

            $isUnpaidActive = ($o['status_bayar'] ?? '') !== 'Lunas' && ($o['status_bar'] ?? '') === 'Menunggu';
            if ($isUnpaidActive && $now >= $batasTs) {
                $o['status_bar']        = 'Dibatalkan';
                $o['alasan_pembatalan'] = PesananService::AUTO_CANCEL_TIMEOUT_REASON;
                $o['sisa_detik_bayar']  = 0;
                $changed                = true;
            } else {
                $o['sisa_detik_bayar'] = $isUnpaidActive ? max(0, $batasTs - $now) : 0;
            }
        }
        unset($o);

        if ($changed) {
            session()->set('mock_orders', $orders);
        }

        return $orders;
    }

    public static function getCart(): array
    {
        self::initSession();
        return session()->get('mock_cart') ?? [];
    }

    public static function getShift(): array
    {
        self::initSession();
        return session()->get('mock_shift') ?? [];
    }

    public static function getBahan(): array
    {
        self::initSession();
        return session()->get('mock_bahan') ?? [];
    }

    public static function getMutasi(): array
    {
        self::initSession();
        return session()->get('mock_mutasi') ?? [];
    }

    public static function getStaff(): array
    {
        self::initSession();
        return session()->get('mock_staff') ?? [];
    }

    public static function getRiwayatShift(): array
    {
        self::initSession();
        return session()->get('mock_riwayat_shift') ?? [];
    }

    public static function getAudit(): array
    {
        self::initSession();
        return session()->get('mock_audit') ?? [];
    }

    public static function addAudit(string $pelaku, string $aktivitas, string $objek): void
    {
        self::initSession();
        $audit = self::getAudit();
        array_unshift($audit, [
            'waktu'     => date('d M · H.i'),
            'pelaku'    => $pelaku,
            'aktivitas' => $aktivitas,
            'objek'     => $objek,
        ]);
        session()->set('mock_audit', $audit);
    }

    /**
     * Ringkasan bahan yang berstatus Kritis atau Menipis untuk banner alert Owner & topbar Staf.
     */
    public static function getAlertBahan(): array
    {
        $bahan = self::getBahan();
        return array_values(array_filter($bahan, static fn($b) => in_array($b['status'] ?? '', ['Kritis', 'Menipis'], true)));
    }

    /**
     * Hitung jumlah pesanan aktif di Antrean Seduh untuk badge topbar Staf.
     */
    public static function getBarQueueCount(): int
    {
        $orders = self::getOrders();
        return count(array_filter($orders, static fn($o) => ($o['status_bayar'] ?? '') === 'Lunas' && ! empty($o['dikirim_barista']) && in_array($o['status_bar'] ?? '', ['Menunggu', 'Diproses'], true)));
    }

    /**
     * 22 Varian Menu (13 KOPI, 9 NON_KOPI) dengan relasi bahan utama.
     */
    private static function defaultMenus(): array
    {
        $raw = [
            // 13 KOPI
            ['id' => 1,  'nama' => 'Kopi Susu Gading',     'kategori' => 'KOPI',     'harga' => 18000, 'aktif' => true,  'deskripsi' => 'Es kopi susu signature Pojok UKM Tanjung Gading dengan racikan creamy.'],
            ['id' => 2,  'nama' => 'Americano',            'kategori' => 'KOPI',     'harga' => 15000, 'aktif' => true,  'deskripsi' => 'Double shot espresso dengan air mineral, tersedia dingin atau panas.'],
            ['id' => 3,  'nama' => 'Cappuccino',           'kategori' => 'KOPI',     'harga' => 22000, 'aktif' => true,  'deskripsi' => 'Keseimbangan espresso, susu segar, dan lapisan foam tebal.'],
            ['id' => 4,  'nama' => 'Kopi Susu Aren',       'kategori' => 'KOPI',     'harga' => 20000, 'aktif' => true,  'deskripsi' => 'Perpaduan espresso, susu segar, dan gula aren asli Nusantara.'],
            ['id' => 5,  'nama' => 'Caramel Macchiato',    'kategori' => 'KOPI',     'harga' => 24000, 'aktif' => true,  'deskripsi' => 'Espresso dengan sirup vanila, susu segar, dan saus karamel.'],
            ['id' => 6,  'nama' => 'Caffe Latte',          'kategori' => 'KOPI',     'harga' => 22000, 'aktif' => true,  'deskripsi' => 'Espresso lembut yang dipadukan dengan steamed fresh milk.'],
            ['id' => 7,  'nama' => 'Espresso Double',      'kategori' => 'KOPI',     'harga' => 14000, 'aktif' => true,  'deskripsi' => 'Ekstraksi ganda biji kopi house blend dengan crema tebal.'],
            ['id' => 8,  'nama' => 'Mochaccino',           'kategori' => 'KOPI',     'harga' => 23000, 'aktif' => true,  'deskripsi' => 'Kombinasi espresso, dark chocolate, dan susu segar.'],
            ['id' => 9,  'nama' => 'Hazelnut Latte',       'kategori' => 'KOPI',     'harga' => 24000, 'aktif' => true,  'deskripsi' => 'Kopi susu dengan aroma sirup hazelnut panggang yang harum.'],
            ['id' => 10, 'nama' => 'Vanilla Latte',        'kategori' => 'KOPI',     'harga' => 23000, 'aktif' => true,  'deskripsi' => 'Espresso dan susu segar dengan sentuhan sirup vanilla lembut.'],
            ['id' => 11, 'nama' => 'V60 Manual Brew',      'kategori' => 'KOPI',     'harga' => 20000, 'aktif' => true,  'deskripsi' => 'Seduhan manual biji kopi single origin Arabika Gayo.'],
            ['id' => 12, 'nama' => 'Vietnam Drip',         'kategori' => 'KOPI',     'harga' => 17000, 'aktif' => true,  'deskripsi' => 'Kopi tetes khas Vietnam dengan susu kental manis.'],
            ['id' => 13, 'nama' => 'Kopi Tubruk Gading',   'kategori' => 'KOPI',     'harga' => 12000, 'aktif' => false, 'deskripsi' => 'Kopi hitam seduh tradisional (nonaktif sementara untuk demo filter aktif).'],
            // 9 NON_KOPI
            ['id' => 14, 'nama' => 'Cokelat Susu',         'kategori' => 'NON_KOPI', 'harga' => 20000, 'aktif' => true,  'deskripsi' => 'Cokelat dark creamy kaya rasa yang disajikan dingin maupun hangat.'],
            ['id' => 15, 'nama' => 'Matcha Latte',         'kategori' => 'NON_KOPI', 'harga' => 22000, 'aktif' => true,  'deskripsi' => 'Minuman teh hijau Uji Matcha Jepang pilihan dengan susu segar.'],
            ['id' => 16, 'nama' => 'Red Velvet Latte',     'kategori' => 'NON_KOPI', 'harga' => 22000, 'aktif' => true,  'deskripsi' => 'Minuman non-kopi manis dan lembut dengan rasa khas Red Velvet.'],
            ['id' => 17, 'nama' => 'Taro Milk',            'kategori' => 'NON_KOPI', 'harga' => 20000, 'aktif' => true,  'deskripsi' => 'Minuman susu rasa talas ungu creamy yang menyegarkan.'],
            ['id' => 18, 'nama' => 'Thai Tea Original',    'kategori' => 'NON_KOPI', 'harga' => 18000, 'aktif' => true,  'deskripsi' => 'Teh Thailand autentik dengan susu evaporasi dan kental manis.'],
            ['id' => 19, 'nama' => 'Lemon Tea Segar',      'kategori' => 'NON_KOPI', 'harga' => 15000, 'aktif' => true,  'deskripsi' => 'Seduhan teh hitam pilihan dengan perasan lemon segar.'],
            ['id' => 20, 'nama' => 'Lychee Tea',           'kategori' => 'NON_KOPI', 'harga' => 18000, 'aktif' => true,  'deskripsi' => 'Es teh manis beraroma buah leci dengan topping buah leci.'],
            ['id' => 21, 'nama' => 'Klepon Latte',         'kategori' => 'NON_KOPI', 'harga' => 21000, 'aktif' => true,  'deskripsi' => 'Minuman susu pandan wangi dengan manisnya gula merah.'],
            ['id' => 22, 'nama' => 'Susu Segar Pandan',    'kategori' => 'NON_KOPI', 'harga' => 16000, 'aktif' => true,  'deskripsi' => 'Susu segar dingin dengan sirup daun pandan alami.'],
        ];

        return array_map(static function (array $m): array {
            $m['bahan_utama'] = UiHelper::bahanUtamaForMenu($m['nama'], $m['kategori']);
            return $m;
        }, $raw);
    }

    private static function defaultOrders(): array
    {
        return [
            [
                'id'               => 1,
                'kode'             => 'ORD-20261119-0001',
                'nomor_pendek'     => '#0001',
                'pelanggan'        => 'Ayu',
                'kanal'            => 'Online',
                'layanan'          => 'Minum di Tempat',
                'status_bayar'     => 'Belum Dibayar',
                'metode'           => 'QRIS',
                'status_bar'       => 'Menunggu',
                'dikirim_barista'  => false,
                'waktu'            => '09.41 WIB',
                'waktu_dibuat_ts'  => time(),
                'durasi'           => '00:00',
                'total'            => 36000,
                'catatan'          => 'Less sugar, es sedikit',
                'items'            => [
                    ['nama' => 'Kopi Susu Gading', 'qty' => 2, 'harga' => 18000],
                ],
            ],
            [
                'id'               => 2,
                'kode'             => 'ORD-20261119-0002',
                'nomor_pendek'     => '#0002',
                'pelanggan'        => 'Deni',
                'kanal'            => 'Online',
                'layanan'          => 'Minum di Tempat',
                'status_bayar'     => 'Lunas',
                'metode'           => 'QRIS',
                'status_bar'       => 'Menunggu',
                'dikirim_barista'  => true,
                'waktu'            => '09.38 WIB',
                'durasi'           => '00:00',
                'total'            => 36000,
                'catatan'          => 'Gula normal, es sedikit',
                'items'            => [
                    ['nama' => 'Kopi Susu Gading', 'qty' => 2, 'harga' => 18000],
                ],
            ],
            [
                'id'               => 3,
                'kode'             => 'ORD-20261119-0003',
                'nomor_pendek'     => '#0003',
                'pelanggan'        => 'Bima',
                'kanal'            => 'Online',
                'layanan'          => 'Take Away',
                'status_bayar'     => 'Lunas',
                'metode'           => 'Tunai',
                'status_bar'       => 'Menunggu',
                'dikirim_barista'  => true,
                'waktu'            => '09.36 WIB',
                'durasi'           => '00:00',
                'total'            => 37000,
                'catatan'          => 'Americano panas · Cappuccino tanpa gula',
                'items'            => [
                    ['nama' => 'Americano', 'qty' => 1, 'harga' => 15000],
                    ['nama' => 'Cappuccino', 'qty' => 1, 'harga' => 22000],
                ],
            ],
            [
                'id'               => 4,
                'kode'             => 'ORD-20261119-0004',
                'nomor_pendek'     => '#0004',
                'pelanggan'        => 'Sari',
                'kanal'            => 'Offline',
                'layanan'          => 'Take Away',
                'status_bayar'     => 'Lunas',
                'metode'           => 'Tunai',
                'status_bar'       => 'Diproses',
                'dikirim_barista'  => true,
                'waktu'            => '09.34 WIB',
                'durasi'           => '04:12',
                'total'            => 22000,
                'catatan'          => 'Susu hangat, tanpa gula',
                'items'            => [
                    ['nama' => 'Cappuccino', 'qty' => 1, 'harga' => 22000],
                ],
            ],
        ];
    }

    private static function defaultBahan(): array
    {
        return [
            ['id' => 1, 'nama' => 'Susu UHT Full Cream',        'stok' => 1200, 'minimum' => 3000, 'satuan' => 'ml',   'status' => 'Kritis',  'menu_terkait' => 'Kopi Susu, Cappuccino, Matcha', 'keyword' => 'Susu'],
            ['id' => 2, 'nama' => 'Cup Plastik 16oz & Tutup',   'stok' => 45,   'minimum' => 60,   'satuan' => 'pcs',  'status' => 'Menipis', 'menu_terkait' => 'Semua Menu Take Away',          'keyword' => 'Cup'],
            ['id' => 3, 'nama' => 'Biji Kopi House Blend Pojok','stok' => 5000, 'minimum' => 1500, 'satuan' => 'gram', 'status' => 'Aman',    'menu_terkait' => 'Kopi Susu Gading, Aren',        'keyword' => 'Kopi'],
            ['id' => 4, 'nama' => 'Biji Kopi Arabika Gayo',     'stok' => 2500, 'minimum' => 1000, 'satuan' => 'gram', 'status' => 'Aman',    'menu_terkait' => 'Americano, V60 Manual Brew',    'keyword' => 'Americano'],
            ['id' => 5, 'nama' => 'Gula Aren Cair',             'stok' => 4000, 'minimum' => 1000, 'satuan' => 'ml',   'status' => 'Aman',    'menu_terkait' => 'Kopi Susu Aren, Klepon Latte',  'keyword' => 'Aren'],
            ['id' => 6, 'nama' => 'Bubuk Matcha Uji',           'stok' => 1200, 'minimum' => 400,  'satuan' => 'gram', 'status' => 'Aman',    'menu_terkait' => 'Matcha Latte',                  'keyword' => 'Matcha'],
        ];
    }

    private static function defaultMutasi(): array
    {
        return [
            ['waktu' => '19 Nov · 09.38 WIB', 'keterangan' => 'Susu UHT Full Cream dilaporkan Kritis (1.200 ml)', 'sumber' => 'LAPOR_DARURAT',        'pelaku' => 'Rina (Petugas Shift)'],
            ['waktu' => '19 Nov · 08.02 WIB', 'keterangan' => 'Cek Stok Awal Shift Pagi Terverifikasi',         'sumber' => 'OPNAME_AWAL',          'pelaku' => 'Rina (Petugas Shift)'],
            ['waktu' => '18 Nov · 20.15 WIB', 'keterangan' => 'Biji Kopi Arabika Gayo +2.000 gram',             'sumber' => 'STOK_MASUK (Belanja)', 'pelaku' => 'Maya (Owner)'],
        ];
    }

    private static function defaultStaff(): array
    {
        return [
            ['id' => 1, 'nama' => 'Rina', 'username' => 'rina.staf',  'role' => 'Staf Shift (Kasir + Barista)', 'shift' => 'Shift Pagi', 'aktif' => true],
            ['id' => 2, 'nama' => 'Budi', 'username' => 'budi.staf',  'role' => 'Staf Shift (Kasir + Barista)', 'shift' => 'Shift Sore', 'aktif' => true],
            ['id' => 3, 'nama' => 'Maya', 'username' => 'maya.owner', 'role' => 'Owner (Pantau Jarak Jauh)',    'shift' => 'Jarak Jauh', 'aktif' => true],
        ];
    }

    private static function defaultRiwayatShift(): array
    {
        return [
            ['tanggal' => '19 Nov 2026', 'staf' => 'Rina / Shift Pagi', 'masuk_keluar' => '08.00–Aktif', 'jam_toko' => '✓ Tercek (08.02)', 'opname_tutup' => 'Menunggu 15.00'],
            ['tanggal' => '18 Nov 2026', 'staf' => 'Budi / Shift Sore', 'masuk_keluar' => '15.00–22.05', 'jam_toko' => '✓ Tercek (15.03)', 'opname_tutup' => '✓ Terkunci (22.03)'],
        ];
    }

    private static function defaultAudit(): array
    {
        return [
            ['waktu' => '19 Nov · 09.40', 'pelaku' => 'Rina (Staf Shift)', 'aktivitas' => 'KONFIRMASI_BAYAR',  'objek' => 'pesanan#0002 (Lunas QRIS → Antrean Seduh)'],
            ['waktu' => '19 Nov · 09.38', 'pelaku' => 'Rina (Staf Shift)', 'aktivitas' => 'LAPOR_STOK_KRITIS', 'objek' => 'Susu UHT 1.200 ml → Alert dikirim ke Owner'],
            ['waktu' => '19 Nov · 08.02', 'pelaku' => 'Rina (Staf Shift)', 'aktivitas' => 'OPNAME_AWAL_SHIFT', 'objek' => 'Buka Shift Pagi & cek stok awal'],
            ['waktu' => '18 Nov · 20.15', 'pelaku' => 'Maya (Owner)',      'aktivitas' => 'STOK_MASUK',        'objek' => 'Restock Biji Kopi Arabika +2.000 gram'],
        ];
    }
}
