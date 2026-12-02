<?php

namespace App\Models;

use CodeIgniter\Model;

class ResepMenuModel extends Model
{
    protected $table            = 'resep_menu';
    protected $primaryKey       = 'resep_menu_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'menu_id',
        'bahan_baku_id',
        'jumlah_dibutuhkan',
        'waktu_dibuat',
        'waktu_diperbarui',
    ];

    protected $useTimestamps = false;

    /**
     * Ambil komposisi resep untuk 1 menu lengkap dengan info bahan baku.
     */
    public function getResepByMenu(int $menuId): array
    {
        return $this->select('resep_menu.*, bahan_baku.nama AS nama_bahan, bahan_baku.satuan, bahan_baku.stok_terkini')
            ->join('bahan_baku', 'bahan_baku.bahan_baku_id = resep_menu.bahan_baku_id', 'inner')
            ->where('resep_menu.menu_id', $menuId)
            ->orderBy('bahan_baku.nama', 'ASC')
            ->findAll();
    }

    /**
     * Ambil seluruh resep dikelompokkan berdasarkan menu_id.
     */
    public function getAllGroupedByMenu(): array
    {
        $rows = $this->select('resep_menu.*, bahan_baku.nama AS nama_bahan, bahan_baku.satuan, bahan_baku.stok_terkini')
            ->join('bahan_baku', 'bahan_baku.bahan_baku_id = resep_menu.bahan_baku_id', 'inner')
            ->orderBy('resep_menu.menu_id', 'ASC')
            ->orderBy('bahan_baku.nama', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['menu_id']][] = $r;
        }

        return $grouped;
    }

    /**
     * Ambil seluruh menu yang menggunakan bahan baku tertentu.
     */
    public function getMenusByBahan(int $bahanBakuId): array
    {
        return $this->select('menu.menu_id, menu.nama, menu.kategori, menu.aktif, resep_menu.jumlah_dibutuhkan')
            ->join('menu', 'menu.menu_id = resep_menu.menu_id', 'inner')
            ->where('resep_menu.bahan_baku_id', $bahanBakuId)
            ->orderBy('menu.nama', 'ASC')
            ->findAll();
    }

    /**
     * Ambil map [bahan_baku_id => ['nama1', 'nama2', ...]] untuk ringkasan menu terkait di halaman stok.
     */
    public function getMenuNamesGroupedByBahan(): array
    {
        $rows = $this->select('resep_menu.bahan_baku_id, menu.nama')
            ->join('menu', 'menu.menu_id = resep_menu.menu_id', 'inner')
            ->orderBy('menu.nama', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['bahan_baku_id']][] = $r['nama'];
        }

        return $grouped;
    }

    /**
     * Ambil detail resep dikelompokkan berdasarkan bahan_baku_id untuk modal Lihat Detail Stok.
     */
    public function getResepDetailGroupedByBahan(): array
    {
        $rows = $this->select('resep_menu.bahan_baku_id, resep_menu.jumlah_dibutuhkan, menu.menu_id, menu.nama, menu.kategori, menu.aktif')
            ->join('menu', 'menu.menu_id = resep_menu.menu_id', 'inner')
            ->orderBy('menu.nama', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['bahan_baku_id']][] = [
                'menu_id'           => (int) $r['menu_id'],
                'nama'              => (string) $r['nama'],
                'kategori'          => (string) $r['kategori'],
                'aktif'             => \App\Services\DbHelper::toBool($r['aktif']),
                'jumlah_dibutuhkan' => (float) $r['jumlah_dibutuhkan'],
            ];
        }

        return $grouped;
    }

    /**
     * Hitung akumulasi kebutuhan bahan baku dari daftar item pesanan [['menu_id' => int, 'jumlah' => int]].
     */
    public function hitungKebutuhanBahan(array $detailItems): array
    {
        if (empty($detailItems)) {
            return [];
        }

        $qtyPerMenu = [];
        foreach ($detailItems as $item) {
            $menuId = (int) ($item['menu_id'] ?? 0);
            $qty    = (int) ($item['jumlah'] ?? $item['qty'] ?? 0);
            if ($menuId > 0 && $qty > 0) {
                $qtyPerMenu[$menuId] = ($qtyPerMenu[$menuId] ?? 0) + $qty;
            }
        }

        if (empty($qtyPerMenu)) {
            return [];
        }

        $resepRows = $this->whereIn('menu_id', array_keys($qtyPerMenu))->findAll();
        $kebutuhan = [];

        foreach ($resepRows as $r) {
            $menuId  = (int) $r['menu_id'];
            $bahanId = (int) $r['bahan_baku_id'];
            $qtyMenu = $qtyPerMenu[$menuId] ?? 0;
            if ($qtyMenu <= 0) {
                continue;
            }

            $butuh = round($qtyMenu * (float) $r['jumlah_dibutuhkan'], 2);
            $kebutuhan[$bahanId] = round(($kebutuhan[$bahanId] ?? 0.0) + $butuh, 2);
        }

        ksort($kebutuhan, SORT_NUMERIC);

        $result = [];
        foreach ($kebutuhan as $bahanId => $totalButuh) {
            $result[] = [
                'bahan_baku_id'    => $bahanId,
                'total_dibutuhkan' => $totalButuh,
            ];
        }

        return $result;
    }
}
