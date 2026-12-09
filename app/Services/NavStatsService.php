<?php

namespace App\Services;

use App\Models\BahanBakuModel;
use App\Models\ShiftModel;
use Config\Database;

/**
 * Helper statistik navigasi (antrean barista, alert stok, shift aktif) yang membaca dari PostgreSQL.
 */
class NavStatsService
{
    public static function getBarQueueCount(): int
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
            return MockDataService::getBarQueueCount();
        }

        $row = Database::connect()->table('pesanan')
            ->where('status_pembayaran', 'LUNAS')
            ->whereIn('status_pesanan', ['MENUNGGU', 'DIPROSES'])
            ->countAllResults();

        return (int) $row;
    }

    public static function getUnpaidOrderCount(): int
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
            return count(array_filter(
                MockDataService::getOrders(),
                static fn(array $o): bool => ($o['status_bayar'] ?? '') !== 'Lunas' && ($o['status_bar'] ?? '') !== 'Dibatalkan'
            ));
        }

        $row = Database::connect()->table('pesanan')
            ->where('status_pembayaran', 'BELUM_DIBAYAR')
            ->where('status_pesanan', 'MENUNGGU')
            ->countAllResults();

        return (int) $row;
    }

    public static function getAlertBahan(): array
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
            return MockDataService::getAlertBahan();
        }

        $rows   = (new BahanBakuModel())->orderBy('bahan_baku_id', 'ASC')->findAll();
        $alerts = [];
        foreach ($rows as $b) {
            $stok    = (float) $b['stok_terkini'];
            $minimum = self::ambangMinimum((string) $b['satuan']);
            if ($stok < $minimum) {
                $alerts[] = [
                    'id'     => (int) $b['bahan_baku_id'],
                    'nama'   => $b['nama'],
                    'stok'   => $stok,
                    'satuan' => $b['satuan'],
                    'status' => $stok <= ($minimum * 0.4) ? 'Kritis' : 'Menipis',
                ];
            }
        }

        return $alerts;
    }

    public static function getAlertBahanCount(): int
    {
        return count(self::getAlertBahan());
    }

    public static function getActiveShiftSummary(): array
    {
        if (! DbHelper::isReady()) {
            MockDataService::initSession();
            return MockDataService::getShift();
        }

        $activeShift = (new ShiftModel())->getActiveShift();
        if (! $activeShift) {
            return [
                'aktif'    => false,
                'shift_id' => null,
                'jenis'    => 'PAGI',
                'jam'      => 'Belum ada shift aktif',
                'kasir'    => '-',
            ];
        }

        $jenis = strtoupper((string) ($activeShift['jenis_shift'] ?? 'PAGI'));

        return [
            'aktif'    => true,
            'shift_id' => (int) $activeShift['shift_id'],
            'jenis'    => $jenis,
            'jam'      => $jenis === 'PAGI' ? '08.00–15.00 WIB' : '15.00–22.00 WIB',
            'kasir'    => $activeShift['nama_kasir_pembuka'] ?? '-',
        ];
    }

    public static function ambangMinimum(string $satuan): float
    {
        return match (strtolower(trim($satuan))) {
            'pcs'   => 100.0,
            'ml'    => 3000.0,
            default => 1000.0,
        };
    }
}
