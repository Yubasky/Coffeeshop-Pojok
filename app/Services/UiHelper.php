<?php

namespace App\Services;

/**
 * Helper UI untuk aset SVG (ilustrasi minuman, ikon navigasi, QRIS)
 * dan pemetaan relasi Menu <-> Bahan Baku sesuai rancangan Hi-Fi Figma.
 */
class UiHelper
{
    /**
     * Mengembalikan SVG ilustrasi minuman yang selaras dengan katalog Figma Hi-Fi.
     */
    public static function drinkSvg(string $nama, string $kategori = 'KOPI'): string
    {
        $lower = strtolower($nama);

        if (str_contains($lower, 'americano') || str_contains($lower, 'espresso') || str_contains($lower, 'v60') || str_contains($lower, 'tubruk')) {
            return '<svg viewBox="0 0 120 84" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect width="120" height="84" rx="10" fill="#F3EFE9"/>'
                . '<circle cx="60" cy="44" r="30" fill="#E6DFD5"/>'
                . '<path d="M44 26h32l-4 44a4 4 0 0 1-4 4H52a4 4 0 0 1-4-4l-4-44Z" fill="#FFFFFF" stroke="#C7BEB2" stroke-width="2"/>'
                . '<path d="M46 34h28l-2.6 32a3 3 0 0 1-3 2.5h-16.8a3 3 0 0 1-3-2.5L46 34Z" fill="#3B2518"/>'
                . '<rect x="42" y="22" width="36" height="6" rx="3" fill="#1C1B19"/>'
                . '<path d="M66 10l-3 14" stroke="#F47C20" stroke-width="3.5" stroke-linecap="round"/>'
                . '<rect x="51" y="36" width="8" height="8" rx="2" fill="#8D6E63" opacity="0.45"/>'
                . '<rect x="62" y="38" width="7" height="7" rx="2" fill="#8D6E63" opacity="0.45"/>'
                . '</svg>';
        }

        if (str_contains($lower, 'cappuccino') || str_contains($lower, 'latte') && $kategori === 'KOPI') {
            return '<svg viewBox="0 0 120 84" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect width="120" height="84" rx="10" fill="#FBF2E8"/>'
                . '<circle cx="60" cy="45" r="30" fill="#F3E1CE"/>'
                . '<path d="M40 34h34v22c0 9.9-7.6 18-17 18s-17-8.1-17-18V34Z" fill="#FFFFFF" stroke="#D2B89E" stroke-width="2"/>'
                . '<path d="M74 39h5a5 5 0 0 1 0 10h-5" stroke="#D2B89E" stroke-width="3"/>'
                . '<ellipse cx="57" cy="34" rx="17" ry="6" fill="#E8C9A9"/>'
                . '<ellipse cx="57" cy="34" rx="11" ry="3.5" fill="#9E5B2E"/>'
                . '<path d="M51 24c0-3 2-4 2-7M59 23c0-3 2-4 2-7M65 25c0-2.5 2-3.5 2-6" stroke="#C98A55" stroke-width="2" stroke-linecap="round"/>'
                . '</svg>';
        }

        if (str_contains($lower, 'matcha') || str_contains($lower, 'klepon') || str_contains($lower, 'pandan')) {
            return '<svg viewBox="0 0 120 84" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect width="120" height="84" rx="10" fill="#ECF7EE"/>'
                . '<circle cx="60" cy="44" r="30" fill="#D7EEDB"/>'
                . '<path d="M44 26h32l-4 44a4 4 0 0 1-4 4H52a4 4 0 0 1-4-4l-4-44Z" fill="#FFFFFF" stroke="#AED2B5" stroke-width="2"/>'
                . '<path d="M46 40h28l-2.6 26a3 3 0 0 1-3 2.5h-16.8a3 3 0 0 1-3-2.5L46 40Z" fill="#4C9A5A"/>'
                . '<path d="M46 35h28l-.5 6H46.5L46 35Z" fill="#EFF7F0"/>'
                . '<rect x="42" y="22" width="36" height="6" rx="3" fill="#2E6B3A"/>'
                . '<path d="M67 10l-4 14" stroke="#F47C20" stroke-width="3.5" stroke-linecap="round"/>'
                . '</svg>';
        }

        if ($kategori === 'NON_KOPI') {
            return '<svg viewBox="0 0 120 84" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
                . '<rect width="120" height="84" rx="10" fill="#F4ECE8"/>'
                . '<circle cx="60" cy="44" r="30" fill="#E7D8D1"/>'
                . '<path d="M44 26h32l-4 44a4 4 0 0 1-4 4H52a4 4 0 0 1-4-4l-4-44Z" fill="#FFFFFF" stroke="#CBB6AC" stroke-width="2"/>'
                . '<path d="M46 36h28l-2.6 30a3 3 0 0 1-3 2.5h-16.8a3 3 0 0 1-3-2.5L46 36Z" fill="#5A3322"/>'
                . '<ellipse cx="60" cy="35" rx="13" ry="4" fill="#EAD7CE"/>'
                . '<rect x="42" y="22" width="36" height="6" rx="3" fill="#5A3322"/>'
                . '<path d="M67 10l-4 14" stroke="#F47C20" stroke-width="3.5" stroke-linecap="round"/>'
                . '</svg>';
        }

        // Default: Iced Coffee Milk (Kopi Susu Gading, Aren, Vietnam Drip, dll.)
        return '<svg viewBox="0 0 120 84" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
            . '<rect width="120" height="84" rx="10" fill="#F7EFE5"/>'
            . '<circle cx="60" cy="44" r="30" fill="#EFE0CE"/>'
            . '<path d="M44 26h32l-4 44a4 4 0 0 1-4 4H52a4 4 0 0 1-4-4l-4-44Z" fill="#FFFFFF" stroke="#D8C3AD" stroke-width="2"/>'
            . '<path d="M46 38h28l-2.5 28a3 3 0 0 1-3 2.5h-17a3 3 0 0 1-3-2.5L46 38Z" fill="#C98A55"/>'
            . '<path d="M47 46h26l-1.5 20a3 3 0 0 1-3 2.5h-17a3 3 0 0 1-3-2.5L47 46Z" fill="#7C4A27"/>'
            . '<rect x="42" y="22" width="36" height="6" rx="3" fill="#1C1B19"/>'
            . '<path d="M68 10l-4 14" stroke="#F47C20" stroke-width="3.5" stroke-linecap="round"/>'
            . '<rect x="52" y="32" width="7" height="7" rx="1.5" fill="#FFF8F0" opacity="0.85"/>'
            . '<rect x="61" y="34" width="6" height="6" rx="1.5" fill="#FFF8F0" opacity="0.75"/>'
            . '</svg>';
    }

    /**
     * Mengembalikan ikon SVG inline yang ringkas.
     */
    public static function iconSvg(string $name): string
    {
        return match ($name) {
            'home' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6h-5v6H4a1 1 0 0 1-1-1v-9.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'orders' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v16l-3-2-2 2-2-2-2 2-2-2-3 2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M9 8h6M9 12h6M9 16h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
            'account' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
            'search' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="#6F6D66" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="#6F6D66" stroke-width="2" stroke-linecap="round"/></svg>',
            'cart' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="9" cy="20" r="1.5" fill="currentColor"/><circle cx="17" cy="20" r="1.5" fill="currentColor"/><path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L20 7H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'back' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'trash' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V6h12Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'qris' => '<svg width="46" height="46" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="4" y="4" width="14" height="14" rx="2" stroke="#1C1B19" stroke-width="3"/><rect x="8" y="8" width="6" height="6" fill="#F47C20"/><rect x="30" y="4" width="14" height="14" rx="2" stroke="#1C1B19" stroke-width="3"/><rect x="34" y="8" width="6" height="6" fill="#1C1B19"/><rect x="4" y="30" width="14" height="14" rx="2" stroke="#1C1B19" stroke-width="3"/><rect x="8" y="34" width="6" height="6" fill="#1C1B19"/><rect x="22" y="6" width="4" height="4" fill="#1C1B19"/><rect x="22" y="14" width="4" height="8" fill="#1C1B19"/><rect x="6" y="22" width="12" height="4" fill="#1C1B19"/><rect x="22" y="26" width="6" height="6" fill="#F47C20"/><rect x="32" y="24" width="10" height="4" fill="#1C1B19"/><rect x="30" y="32" width="6" height="10" fill="#1C1B19"/><rect x="38" y="36" width="6" height="6" fill="#1C1B19"/><rect x="22" y="38" width="4" height="6" fill="#1C1B19"/></svg>',
            default => '',
        };
    }

    /**
     * Pemetaan relasi Menu -> Bahan Utama agar keterkaitan katalog dan stok jelas.
     */
    public static function bahanUtamaForMenu(string $nama, string $kategori = 'KOPI'): string
    {
        $lower = strtolower($nama);

        if (str_contains($lower, 'aren') || str_contains($lower, 'klepon')) {
            return 'House Blend, Susu UHT, Gula Aren, Cup 16oz';
        }
        if (str_contains($lower, 'caramel')) {
            return 'House Blend, Susu UHT, Sirup Caramel, Cup 16oz';
        }
        if (str_contains($lower, 'americano') || str_contains($lower, 'espresso') || str_contains($lower, 'v60') || str_contains($lower, 'tubruk')) {
            return 'Biji Kopi Arabika Gayo, Cup 16oz';
        }
        if (str_contains($lower, 'matcha')) {
            return 'Bubuk Matcha Uji, Susu UHT, Cup 16oz';
        }
        if (str_contains($lower, 'cokelat') || str_contains($lower, 'mocha')) {
            return 'Bubuk Dark Chocolate, Susu UHT, Cup 16oz';
        }
        if (str_contains($lower, 'red velvet')) {
            return 'Bubuk Red Velvet, Susu UHT, Cup 16oz';
        }
        if (str_contains($lower, 'tea')) {
            return 'Teh Hitam Daun & Ekstrak Lemon, Cup 16oz';
        }

        return $kategori === 'KOPI'
            ? 'House Blend Pojok, Susu UHT, Cup 16oz'
            : 'Susu UHT Full Cream, Cup 16oz';
    }

    /**
     * Mengembalikan URL gambar menu yang valid (endpoint database, data URI, atau aset public yang tersedia).
     */
    public static function menuImageUrl(?string $fotoUrl): ?string
    {
        $raw = trim((string) $fotoUrl);
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, 'data:image/')) {
            return $raw;
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }

        $rel = ltrim(str_replace('\\', '/', $raw), '/');
        if (str_starts_with($rel, 'menu/gambar/')) {
            return site_url($rel);
        }

        $publicPath = parse_url($rel, PHP_URL_PATH) ?: $rel;
        $publicDisk = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($publicPath, '/'));
        if (is_file($publicDisk)) {
            return base_url($rel);
        }

        return null;
    }

    /**
     * Render thumbnail gambar menu (foto tersimpan di database atau fallback ilustrasi SVG).
     */
    public static function menuThumbHtml(array $menu): string
    {
        $imgUrl = self::menuImageUrl($menu['foto_url'] ?? null);
        if ($imgUrl !== null) {
            return '<img src="' . esc($imgUrl, 'attr') . '" alt="' . esc((string) ($menu['nama'] ?? 'Menu'), 'attr') . '" style="width:100%; height:100%; object-fit:cover; display:block;">';
        }

        return self::drinkSvg((string) ($menu['nama'] ?? ''), (string) ($menu['kategori'] ?? 'KOPI'));
    }

    /**
     * Metadata status pesanan yang seragam untuk daftar pesanan, detail status, dan akun pelanggan.
     *
     * @return array{key: string, label: string, badgeClass: string}
     */
    public static function orderStatusMeta(array $order): array
    {
        $statusBar   = (string) ($order['status_bar'] ?? 'Menunggu');
        $statusBayar = (string) ($order['status_bayar'] ?? 'Belum Dibayar');

        if ($statusBar === 'Dibatalkan') {
            return ['key' => 'dibatalkan', 'label' => 'Dibatalkan', 'badgeClass' => 'badge-red'];
        }
        if ($statusBar === 'Selesai') {
            return ['key' => 'selesai', 'label' => 'Selesai', 'badgeClass' => 'badge-green'];
        }
        if ($statusBayar !== 'Lunas') {
            return ['key' => 'belum_bayar', 'label' => 'Belum Dibayar', 'badgeClass' => 'badge-amber'];
        }
        if ($statusBar === 'Diproses') {
            return ['key' => 'diproses', 'label' => 'Sedang Diracik', 'badgeClass' => 'badge-orange'];
        }

        return ['key' => 'diproses', 'label' => 'Menunggu Seduh', 'badgeClass' => 'badge-orange'];
    }

    /**
     * Ringkasan item pesanan singkat, mis. "1× Kopi Susu Gading, 2× Americano".
     */
    public static function orderItemsSummary(array $items, int $maxItems = 2): string
    {
        if (empty($items)) {
            return '-';
        }

        $parts = [];
        foreach (array_slice($items, 0, $maxItems) as $item) {
            $parts[] = (int) ($item['qty'] ?? 1) . '× ' . (string) ($item['nama'] ?? 'Menu');
        }

        $summary = implode(', ', $parts);
        $extra   = count($items) - $maxItems;
        if ($extra > 0) {
            $summary .= ', +' . $extra . ' menu lainnya';
        }

        return $summary;
    }

    /**
     * Menghasilkan URL aset publik dengan query string versi berbasis waktu modifikasi file (cache-busting).
     */
    public static function assetUrl(string $relativePath): string
    {
        $rel      = ltrim(str_replace('\\', '/', $relativePath), '/');
        $diskPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);

        return base_url($rel) . (is_file($diskPath) ? '?v=' . filemtime($diskPath) : '');
    }

    /**
     * Daftar metode pembayaran yang didukung saat checkout pelanggan (Opsi A tanpa ubah DDL).
     *
     * @return array<string, array{label: string, group: string, type: string, accountNumber?: string, accountName?: string}>
     */
    public static function paymentMethods(): array
    {
        return [
            'QRIS' => [
                'label' => 'QRIS',
                'group' => 'QRIS',
                'type'  => 'qris',
            ],
            'GoPay' => [
                'label'         => 'GoPay',
                'group'         => 'E-Wallet',
                'type'          => 'ewallet',
                'accountNumber' => '0812-7000-4411',
                'accountName'   => 'Pojok UKM Tanjung Gading',
            ],
            'OVO' => [
                'label'         => 'OVO',
                'group'         => 'E-Wallet',
                'type'          => 'ewallet',
                'accountNumber' => '0812-7000-4411',
                'accountName'   => 'Pojok UKM Tanjung Gading',
            ],
            'DANA' => [
                'label'         => 'DANA',
                'group'         => 'E-Wallet',
                'type'          => 'ewallet',
                'accountNumber' => '0812-7000-4411',
                'accountName'   => 'Pojok UKM Tanjung Gading',
            ],
            'ShopeePay' => [
                'label'         => 'ShopeePay',
                'group'         => 'E-Wallet',
                'type'          => 'ewallet',
                'accountNumber' => '0812-7000-4411',
                'accountName'   => 'Pojok UKM Tanjung Gading',
            ],
            'Transfer BCA' => [
                'label'         => 'Transfer Bank BCA',
                'group'         => 'Transfer Bank',
                'type'          => 'bank',
                'accountNumber' => '8210-4455-90',
                'accountName'   => 'Pojok UKM Tanjung Gading',
            ],
            'Transfer BRI' => [
                'label'         => 'Transfer Bank BRI',
                'group'         => 'Transfer Bank',
                'type'          => 'bank',
                'accountNumber' => '0342-01-008812-50-3',
                'accountName'   => 'Pojok UKM Tanjung Gading',
            ],
            'Transfer Mandiri' => [
                'label'         => 'Transfer Bank Mandiri',
                'group'         => 'Transfer Bank',
                'type'          => 'bank',
                'accountNumber' => '109-00-1827456-2',
                'accountName'   => 'Pojok UKM Tanjung Gading',
            ],
            'Tunai' => [
                'label' => 'Tunai di Kasir',
                'group' => 'Tunai',
                'type'  => 'tunai',
            ],
        ];
    }

    /**
     * Normalisasi nama metode pembayaran secara case-insensitive menjadi key kanonik.
     */
    public static function normalizePaymentMethod(?string $raw): ?string
    {
        $needle = trim((string) $raw);
        if ($needle === '') {
            return null;
        }

        foreach (self::paymentMethods() as $key => $info) {
            if (strcasecmp($needle, $key) === 0 || strcasecmp($needle, $info['label']) === 0) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Ambil detail metadata metode pembayaran untuk tampilan UI.
     *
     * @return array{key: string, label: string, group: string, type: string, accountNumber?: string, accountName?: string}
     */
    public static function paymentMethodInfo(?string $raw): array
    {
        $methods = self::paymentMethods();
        $key     = self::normalizePaymentMethod($raw) ?? 'QRIS';

        return ['key' => $key] + $methods[$key];
    }

    /**
     * Susun metadata pagination yang konsisten untuk list 10 data per halaman.
     *
     * @return array{page: int, perPage: int, total: int, totalPages: int, offset: int, from: int, to: int}
     */
    public static function buildPaginationMeta(int $total, int $page, int $perPage = 10): array
    {
        $perPage    = max(1, $perPage);
        $total      = max(0, $total);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;
        $from       = $total > 0 ? ($offset + 1) : 0;
        $to         = $total > 0 ? min($total, $offset + $perPage) : 0;

        return [
            'page'       => $page,
            'perPage'    => $perPage,
            'total'      => $total,
            'totalPages' => $totalPages,
            'offset'     => $offset,
            'from'       => $from,
            'to'         => $to,
        ];
    }

    /**
     * Potong array data sesuai halaman dan kembalikan items + metadata pagination.
     *
     * @return array{items: array<int, mixed>, pagination: array{page: int, perPage: int, total: int, totalPages: int, offset: int, from: int, to: int}}
     */
    public static function paginateArray(array $items, int $page, int $perPage = 10): array
    {
        $values = array_values($items);
        $meta   = self::buildPaginationMeta(count($values), $page, $perPage);

        return [
            'items'      => array_slice($values, $meta['offset'], $meta['perPage']),
            'pagination' => $meta,
        ];
    }
}

