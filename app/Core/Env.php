<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pembaca file .env sederhana dengan format KUNCI=nilai.
 */
final class Env
{
    /**
     * Membaca file .env menjadi array asosiatif.
     *
     * @return array<string, string>
     */
    public static function load(string $path): array
    {
        if (!is_file($path)) {
            throw new \RuntimeException('File .env tidak ditemukan: ' . $path);
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException('File .env tidak dapat dibaca: ' . $path);
        }

        // Editor Windows sering menyimpan BOM UTF-8; tanpa ini nama kunci pertama ikut rusak.
        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);
        }

        $raw = str_replace(["\r\n", "\r"], "\n", $raw);

        $result = [];
        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $pos));
            if ($key === '') {
                continue;
            }

            $value = trim(substr($line, $pos + 1));
            if (
                strlen($value) >= 2
                && (
                    ($value[0] === '"' && str_ends_with($value, '"'))
                    || ($value[0] === "'" && str_ends_with($value, "'"))
                )
            ) {
                $value = substr($value, 1, -1);
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Mengambil nilai dari hasil load(); variabel lingkungan proses menjadi cadangan.
     *
     * @param array<string, string> $env
     */
    public static function get(array $env, string $key, string $default = ''): string
    {
        if (array_key_exists($key, $env)) {
            return $env[$key];
        }

        $value = getenv($key);

        return $value === false ? $default : (string) $value;
    }
}
