<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

/**
 * Mengelola status buka/tutup toko berdasarkan jam operasional (WIB / Asia/Jakarta).
 * Default: 08:00 - 22:00 WIB (dapat diubah melalui .env: app.jamBuka & app.jamTutup).
 */
class JamOperasionalService
{
    public const DEFAULT_JAM_BUKA  = '08:00';
    public const DEFAULT_JAM_TUTUP = '22:00';
    public const TIMEZONE          = 'Asia/Jakarta';

    public static function getJamBuka(): string
    {
        $raw = (string) (env('app.jamBuka') ?: self::DEFAULT_JAM_BUKA);
        return self::normalizeTime($raw, self::DEFAULT_JAM_BUKA);
    }

    public static function getJamTutup(): string
    {
        $raw = (string) (env('app.jamTutup') ?: self::DEFAULT_JAM_TUTUP);
        return self::normalizeTime($raw, self::DEFAULT_JAM_TUTUP);
    }

    public static function getLabelJamOperasional(): string
    {
        return str_replace(':', '.', self::getJamBuka()) . '–' . str_replace(':', '.', self::getJamTutup()) . ' WIB';
    }

    public static function isTokoBuka(?int $timestamp = null, ?string $jamBuka = null, ?string $jamTutup = null): bool
    {
        $buka  = self::normalizeTime($jamBuka ?? self::getJamBuka(), self::DEFAULT_JAM_BUKA);
        $tutup = self::normalizeTime($jamTutup ?? self::getJamTutup(), self::DEFAULT_JAM_TUTUP);

        $tz  = new DateTimeZone(self::TIMEZONE);
        $now = $timestamp !== null
            ? (new DateTimeImmutable('@' . $timestamp))->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        $nowMin   = ((int) $now->format('H')) * 60 + ((int) $now->format('i'));
        $openMin  = self::toMinutes($buka);
        $closeMin = self::toMinutes($tutup);

        if ($openMin === $closeMin) {
            return true;
        }

        if ($openMin < $closeMin) {
            return $nowMin >= $openMin && $nowMin < $closeMin;
        }

        // Mendukung jam operasional melewati tengah malam (misal 18:00 - 02:00)
        return $nowMin >= $openMin || $nowMin < $closeMin;
    }

    /**
     * @return array{
     *   buka: bool,
     *   jam_buka: string,
     *   jam_tutup: string,
     *   jam_buka_label: string,
     *   jam_tutup_label: string,
     *   label_jam: string,
     *   waktu_sekarang: string,
     *   label_status: string,
     *   pesan: string
     * }
     */
    public static function getStatus(?int $timestamp = null, ?string $jamBuka = null, ?string $jamTutup = null): array
    {
        $buka       = self::normalizeTime($jamBuka ?? self::getJamBuka(), self::DEFAULT_JAM_BUKA);
        $tutup      = self::normalizeTime($jamTutup ?? self::getJamTutup(), self::DEFAULT_JAM_TUTUP);
        $bukaLabel  = str_replace(':', '.', $buka);
        $tutupLabel = str_replace(':', '.', $tutup);
        $labelJam   = $bukaLabel . '–' . $tutupLabel . ' WIB';

        $tz  = new DateTimeZone(self::TIMEZONE);
        $now = $timestamp !== null
            ? (new DateTimeImmutable('@' . $timestamp))->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        $waktuSekarang = $now->format('H.i') . ' WIB';
        $isBuka        = self::isTokoBuka($now->getTimestamp(), $buka, $tutup);

        return [
            'buka'            => $isBuka,
            'jam_buka'        => $buka,
            'jam_tutup'       => $tutup,
            'jam_buka_label'  => $bukaLabel . ' WIB',
            'jam_tutup_label' => $tutupLabel . ' WIB',
            'label_jam'       => $labelJam,
            'waktu_sekarang'  => $waktuSekarang,
            'label_status'    => $isBuka ? 'Toko Buka' : 'Toko Tutup',
            'pesan'           => $isBuka
                ? 'Toko sedang buka (jam operasional ' . $labelJam . ').'
                : 'Toko sedang tutup. Jam operasional Pojok UKM Tanjung Gading pukul ' . $labelJam . ' (sekarang ' . $waktuSekarang . ').',
        ];
    }

    public static function assertTokoBuka(?int $timestamp = null): void
    {
        $status = self::getStatus($timestamp);
        if (! $status['buka']) {
            throw new RuntimeException($status['pesan']);
        }
    }

    private static function normalizeTime(string $time, string $fallback): string
    {
        $clean = trim(str_replace('.', ':', $time));
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $clean, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }

        return $fallback;
    }

    private static function toMinutes(string $hhmm): int
    {
        [$h, $m] = explode(':', $hhmm);
        return ((int) $h) * 60 + ((int) $m);
    }
}

