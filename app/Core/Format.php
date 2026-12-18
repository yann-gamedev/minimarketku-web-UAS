<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Pemformat angka, mata uang, dan tanggal untuk tampilan.
 */
final class Format
{
    /** @var array<int, string> */
    private const BULAN = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    public static function rupiah(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign . 'Rp ' . number_format(abs($amount), 0, ',', '.');
    }

    public static function angka(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    /**
     * Format tanggal Indonesia, misalnya "14 Des 2026".
     */
    public static function tanggal(?string $value): string
    {
        $date = self::parseTanggal($value);
        if ($date === null) {
            return '-';
        }

        return $date->format('j') . ' ' . self::BULAN[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    /**
     * Format tanggal dan waktu Indonesia, misalnya "14 Des 2026 10.21".
     */
    public static function tanggalWaktu(?string $value): string
    {
        $date = self::parseTanggal($value);
        if ($date === null) {
            return '-';
        }

        return self::tanggal($value) . ' ' . $date->format('H.i');
    }

    private static function parseTanggal(?string $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value, new DateTimeZone(APP_TIMEZONE));
        } catch (Throwable) {
            return null;
        }
    }
}
