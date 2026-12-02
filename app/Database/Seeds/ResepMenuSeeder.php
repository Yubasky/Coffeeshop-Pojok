<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ResepMenuSeeder extends Seeder
{
    public function run()
    {
        $now = '2026-11-26 07:12:00+07';

        $menuMap  = [];
        foreach ($this->db->table('menu')->select('menu_id, nama')->get()->getResultArray() as $m) {
            $menuMap[strtolower(trim((string) $m['nama']))] = (int) $m['menu_id'];
        }

        $bahanMap = [];
        foreach ($this->db->table('bahan_baku')->select('bahan_baku_id, nama')->get()->getResultArray() as $b) {
            $bahanMap[strtolower(trim((string) $b['nama']))] = (int) $b['bahan_baku_id'];
        }

        $recipes = [
            'Kopi Susu Gading' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 150.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Americano' => [
                ['Biji Kopi Arabika Gayo', 18.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Cappuccino' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 140.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Kopi Susu Aren' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 150.00],
                ['Gula Aren Cair', 25.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Caramel Macchiato' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 150.00],
                ['Sirup Caramel', 25.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Caffe Latte' => [
                ['Biji Kopi Arabika Gayo', 15.00],
                ['Susu UHT Full Cream', 160.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Espresso Double' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Mochaccino' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 140.00],
                ['Bubuk Dark Chocolate', 20.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Hazelnut Latte' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 150.00],
                ['Sirup Caramel', 20.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Vanilla Latte' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 150.00],
                ['Sirup Caramel', 20.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'V60 Manual Brew' => [
                ['Biji Kopi Arabika Gayo', 18.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Vietnam Drip' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Susu UHT Full Cream', 50.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Kopi Tubruk Gading' => [
                ['Biji Kopi House Blend Pojok', 18.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Cokelat Susu' => [
                ['Bubuk Dark Chocolate', 30.00],
                ['Susu UHT Full Cream', 180.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Matcha Latte' => [
                ['Bubuk Matcha Uji', 20.00],
                ['Susu UHT Full Cream', 180.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Red Velvet Latte' => [
                ['Bubuk Red Velvet', 25.00],
                ['Susu UHT Full Cream', 180.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Taro Milk' => [
                ['Bubuk Red Velvet', 20.00],
                ['Susu UHT Full Cream', 180.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Thai Tea Original' => [
                ['Teh Hitam Daun & Ekstrak Lemon', 12.00],
                ['Susu UHT Full Cream', 120.00],
                ['Gula Aren Cair', 15.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Lemon Tea Segar' => [
                ['Teh Hitam Daun & Ekstrak Lemon', 10.00],
                ['Gula Aren Cair', 15.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Lychee Tea' => [
                ['Teh Hitam Daun & Ekstrak Lemon', 10.00],
                ['Gula Aren Cair', 15.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Klepon Latte' => [
                ['Susu UHT Full Cream', 170.00],
                ['Gula Aren Cair', 25.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Susu Segar Pandan' => [
                ['Susu UHT Full Cream', 180.00],
                ['Gula Aren Cair', 20.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
            'Kopi Matcha' => [
                ['Biji Kopi House Blend Pojok', 15.00],
                ['Bubuk Matcha Uji', 15.00],
                ['Susu UHT Full Cream', 150.00],
                ['Cup Plastik 16oz & Tutup', 1.00],
            ],
        ];

        $sql = 'INSERT INTO resep_menu (menu_id, bahan_baku_id, jumlah_dibutuhkan, waktu_dibuat, waktu_diperbarui) '
             . 'VALUES (?, ?, ?, ?, ?) '
             . 'ON CONFLICT (menu_id, bahan_baku_id) DO NOTHING';

        foreach ($recipes as $menuName => $ingredients) {
            $menuId = $menuMap[strtolower($menuName)] ?? null;
            if ($menuId === null) {
                continue;
            }
            foreach ($ingredients as [$bahanName, $qty]) {
                $bahanId = $bahanMap[strtolower($bahanName)] ?? null;
                if ($bahanId === null) {
                    continue;
                }
                $this->db->query($sql, [$menuId, $bahanId, $qty, $now, $now]);
            }
        }
    }
}
