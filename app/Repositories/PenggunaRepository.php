<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Akses tabel pengguna website (admin dan kasir).
 */
final class PenggunaRepository
{
    /**
     * @return array<string, mixed>|null
     */
    public function findByUsername(string $username): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id_pengguna, username, nama_lengkap, password_hash, peran, aktif, login_terakhir, created_at, updated_at
               FROM pengguna
              WHERE username = ?
              LIMIT 1'
        );
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $idPengguna): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id_pengguna, username, nama_lengkap, password_hash, peran, aktif, login_terakhir, created_at, updated_at
               FROM pengguna
              WHERE id_pengguna = ?
              LIMIT 1'
        );
        $stmt->execute([$idPengguna]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Pengguna aktif pertama dengan peran tertentu (dipakai skrip uji).
     *
     * @return array<string, mixed>|null
     */
    public function findFirstActiveByPeran(string $peran): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id_pengguna, username, nama_lengkap, peran, aktif
               FROM pengguna
              WHERE peran = ? AND aktif = 1
              ORDER BY id_pengguna ASC
              LIMIT 1'
        );
        $stmt->execute([$peran]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function existsByUsername(string $username): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM pengguna WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(string $username, string $namaLengkap, string $passwordHash, string $peran = 'admin'): int
    {
        if (!in_array($peran, ['admin', 'kasir'], true)) {
            throw new \InvalidArgumentException('Peran tidak dikenal: ' . $peran);
        }

        $stmt = Database::connection()->prepare(
            'INSERT INTO pengguna (username, nama_lengkap, password_hash, peran, aktif)
             VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([$username, $namaLengkap, $passwordHash, $peran]);

        return (int) Database::connection()->lastInsertId();
    }

    public function updatePasswordHash(int $idPengguna, string $passwordHash): void
    {
        $stmt = Database::connection()->prepare('UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?');
        $stmt->execute([$passwordHash, $idPengguna]);
    }

    public function updateLoginTerakhir(int $idPengguna): void
    {
        $stmt = Database::connection()->prepare('UPDATE pengguna SET login_terakhir = NOW() WHERE id_pengguna = ?');
        $stmt->execute([$idPengguna]);
    }
}
