<?php

namespace App\Services;

use Config\Database;
use Throwable;

/**
 * Helper ringan untuk mengecek kesiapan koneksi PostgreSQL dan skema tabel.
 */
class DbHelper
{
    private static ?bool $ready = null;

    public static function isReady(): bool
    {
        if (self::$ready !== null) {
            return self::$ready;
        }

        try {
            $db = Database::connect();
            if ($db->DBDriver !== 'Postgre') {
                self::$ready = false;
                return false;
            }

            $db->initialize();
            self::$ready = $db->tableExists('pengguna');
        } catch (Throwable $e) {
            self::$ready = false;
        }

        return self::$ready;
    }

    public static function resetCache(): void
    {
        self::$ready = null;
    }

    /**
     * Konversi nilai boolean PostgreSQL ('t'/'f', true/false, 1/0) secara aman.
     */
    public static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['t', 'true', '1', 'yes', 'on'], true);
        }
        return false;
    }
}
