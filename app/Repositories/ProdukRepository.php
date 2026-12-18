<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDOException;

/**
 * Semua query untuk tabel produk.
 * Stok tidak pernah dihitung di sini; perubahan harga/stok dicatat oleh trigger database.
 */
final class ProdukRepository
{
    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(string $cari = '', string $kategori = ''): array
    {
        $sql = 'SELECT id_produk, kode_produk, nama_produk, kategori, harga, stok, updated_at
                  FROM produk';
        $where = [];
        $params = [];

        if ($cari !== '') {
            $where[] = "(kode_produk LIKE ? ESCAPE '!' OR nama_produk LIKE ? ESCAPE '!')";
            $pattern = '%' . $this->escapeLike($cari) . '%';
            $params[] = $pattern;
            $params[] = $pattern;
        }

        if ($kategori !== '') {
            $where[] = 'kategori = ?';
            $params[] = $kategori;
        }

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY CAST(SUBSTRING(kode_produk, 5) AS UNSIGNED) ASC, kode_produk ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * @return list<string>
     */
    public function findKategori(): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT DISTINCT kategori FROM produk ORDER BY kategori ASC'
        );
        $stmt->execute();

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $idProduk): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id_produk, kode_produk, nama_produk, kategori, harga, stok, updated_at
               FROM produk
              WHERE id_produk = ?
              LIMIT 1'
        );
        $stmt->execute([$idProduk]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Pencarian produk untuk POS: kode atau nama, maksimal 10 hasil.
     *
     * @return list<array<string, mixed>>
     */
    public function cariUntukPos(string $kataKunci): array
    {
        $pattern = '%' . $this->escapeLike($kataKunci) . '%';
        $stmt = Database::connection()->prepare(
            "SELECT id_produk, kode_produk, nama_produk, harga, stok
               FROM produk
              WHERE kode_produk LIKE ? ESCAPE '!' OR nama_produk LIKE ? ESCAPE '!'
              ORDER BY (kode_produk = ?) DESC, (nama_produk = ?) DESC,
                       CAST(SUBSTRING(kode_produk, 5) AS UNSIGNED) ASC, kode_produk ASC
              LIMIT 10"
        );
        $stmt->execute([$pattern, $pattern, $kataKunci, $kataKunci]);

        return $stmt->fetchAll();
    }

    public function existsByNama(string $namaProduk): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM produk WHERE nama_produk = ? LIMIT 1');
        $stmt->execute([$namaProduk]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Membuat produk dengan kode otomatis PRD-NN.
     * Bila kode bentrok (1062) karena proses lain, kode dihitung ulang sekali.
     *
     * @return array{ok: bool, reason?: string, id?: int, kode?: string}
     */
    public function create(string $namaProduk, string $kategori, int $harga, int $stok): array
    {
        $pdo = Database::connection();

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $kode = $this->nextKode();

            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO produk (kode_produk, nama_produk, kategori, harga, stok)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$kode, $namaProduk, $kategori, $harga, $stok]);

                return [
                    'ok' => true,
                    'id' => (int) $pdo->lastInsertId(),
                    'kode' => $kode,
                ];
            } catch (PDOException $e) {
                $driverCode = (int) ($e->errorInfo[1] ?? 0);
                if ($driverCode !== 1062) {
                    throw $e;
                }

                if ($this->existsByNama($namaProduk)) {
                    return ['ok' => false, 'reason' => 'nama'];
                }

                if ($attempt === 1) {
                    continue;
                }

                throw $e;
            }
        }

        throw new \RuntimeException('Gagal membuat kode produk.');
    }

    /**
     * Update harga/stok hanya bila nilai awal masih sama (TRD 7.1).
     *
     * @return string updated|unchanged|conflict|not_found
     */
    public function updateHargaStok(
        int $idProduk,
        int $hargaBaru,
        int $stokBaru,
        int $hargaAwal,
        int $stokAwal
    ): string {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE produk
                SET harga = ?, stok = ?
              WHERE id_produk = ? AND stok = ? AND harga = ?'
        );
        $stmt->execute([$hargaBaru, $stokBaru, $idProduk, $stokAwal, $hargaAwal]);

        if ($stmt->rowCount() > 0) {
            return 'updated';
        }

        $current = $this->findById($idProduk);
        if ($current === null) {
            return 'not_found';
        }

        // WHERE cocok tetapi nilai baru sama dengan nilai lama bukan berarti bentrok.
        if ((int) $current['harga'] === $hargaAwal && (int) $current['stok'] === $stokAwal) {
            return 'unchanged';
        }

        return 'conflict';
    }

    /**
     * @return array{ok: bool, reason?: string}
     */
    public function delete(int $idProduk): array
    {
        try {
            $stmt = Database::connection()->prepare('DELETE FROM produk WHERE id_produk = ?');
            $stmt->execute([$idProduk]);
            if ($stmt->rowCount() === 0) {
                return ['ok' => false, 'reason' => 'tidak_ada'];
            }

            return ['ok' => true];
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
                return ['ok' => false, 'reason' => 'terpakai'];
            }
            throw $e;
        }
    }

    private function nextKode(): string
    {
        $stmt = Database::connection()->prepare(
            "SELECT MAX(CAST(SUBSTRING(kode_produk, 5) AS UNSIGNED))
               FROM produk
              WHERE kode_produk REGEXP '^PRD-[0-9]+$'"
        );
        $stmt->execute();
        $nomor = (int) $stmt->fetchColumn() + 1;

        return 'PRD-' . str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
