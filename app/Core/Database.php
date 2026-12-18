<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Koneksi PDO tunggal ke database MySQL/MariaDB.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $e) {
            throw new PDOException('Koneksi database gagal: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }

        // Samakan zona waktu sesi database dengan APP_TIMEZONE (mis. Asia/Jakarta -> +07:00).
        $offset = (new \DateTimeImmutable('now', new \DateTimeZone(APP_TIMEZONE)))->format('P');
        if (preg_match('/^[+-]\d{2}:\d{2}$/', $offset) === 1) {
            $pdo->exec("SET time_zone = '" . $offset . "'");
        }

        self::$pdo = $pdo;

        return $pdo;
    }

    /**
     * Hanya untuk pengujian: memaksa koneksi berikutnya dibuat ulang.
     */
    public static function reset(): void
    {
        self::$pdo = null;
    }
}
