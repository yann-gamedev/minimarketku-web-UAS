<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Akses tabel percobaan_login untuk pembatas brute force login.
 */
final class PercobaanLoginRepository
{
    public function countRecentFailures(string $username, string $ipAddress, int $windowMinutes): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*)
               FROM percobaan_login
              WHERE username = ?
                AND ip_address = ?
                AND berhasil = 0
                AND waktu >= ?'
        );
        $stmt->execute([$this->limitUsername($username), $this->limitIp($ipAddress), $this->cutoff($windowMinutes)]);

        return (int) $stmt->fetchColumn();
    }

    public function oldestRecentFailure(string $username, string $ipAddress, int $windowMinutes): ?string
    {
        $stmt = Database::connection()->prepare(
            'SELECT MIN(waktu)
               FROM percobaan_login
              WHERE username = ?
                AND ip_address = ?
                AND berhasil = 0
                AND waktu >= ?'
        );
        $stmt->execute([$this->limitUsername($username), $this->limitIp($ipAddress), $this->cutoff($windowMinutes)]);
        $value = $stmt->fetchColumn();

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function record(string $username, string $ipAddress, bool $berhasil): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO percobaan_login (username, ip_address, berhasil)
             VALUES (?, ?, ?)'
        );
        $stmt->execute([
            $this->limitUsername($username),
            $this->limitIp($ipAddress),
            $berhasil ? 1 : 0,
        ]);
    }

    private function cutoff(int $windowMinutes): string
    {
        $minutes = max(1, $windowMinutes);
        $now = new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE));

        return $now->modify('-' . $minutes . ' minutes')->format('Y-m-d H:i:s');
    }

    private function limitUsername(string $username): string
    {
        return mb_substr($username, 0, 50);
    }

    private function limitIp(string $ipAddress): string
    {
        return mb_substr($ipAddress, 0, 45);
    }
}
