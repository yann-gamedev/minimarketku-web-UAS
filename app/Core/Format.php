<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pemformat angka dan mata uang untuk tampilan.
 */
final class Format
{
    public static function rupiah(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign . 'Rp ' . number_format(abs($amount), 0, ',', '.');
    }

    public static function angka(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
