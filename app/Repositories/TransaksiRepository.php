<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use PDOException;

/**
 * Semua query untuk transaksi dan detail transaksi.
 * Mutasi stok dan log tetap sepenuhnya dikerjakan trigger database.
 */
final class TransaksiRepository
{
    public const PER_PAGE = 20;

    /**
     * Mengambil nomor transaksi unik dari AUTO_INCREMENT urutan_transaksi.
     */
    public function nextNomor(): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('INSERT INTO urutan_transaksi () VALUES ()');
        $stmt->execute();

        return (int) $pdo->lastInsertId();
    }

    public function insertHeader(string $idTransaksi, int $idPengguna, string $namaPelanggan): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO transaksi (id_transaksi, tanggal, id_pengguna, nama_pelanggan,
                                    total_item, total_harga, sumber)
             VALUES (?, CURDATE(), ?, ?, 0, 0, 'WEB')"
        );
        $stmt->execute([$idTransaksi, $idPengguna, $namaPelanggan]);
    }

    public function insertDetail(string $idTransaksi, int $idProduk, int $qty): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO detail_transaksi (id_transaksi, id_produk, qty, subtotal)
             VALUES (?, ?, ?, 0)'
        );
        $stmt->execute([$idTransaksi, $idProduk, $qty]);
    }

    /**
     * @return array{total_item: int, total_harga: int}|null
     */
    public function findTotal(string $idTransaksi): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT total_item, total_harga
               FROM transaksi
              WHERE id_transaksi = ?
              LIMIT 1'
        );
        $stmt->execute([$idTransaksi]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'total_item' => (int) $row['total_item'],
            'total_harga' => (int) $row['total_harga'],
        ];
    }

    /**
     * Mengambil header transaksi. Bila $idKasir diisi, hanya transaksi milik
     * kasir tersebut pada hari ini yang dikembalikan (TRD 7.5).
     *
     * @return array<string, mixed>|null
     */
    public function findById(string $idTransaksi, ?int $idKasir = null): ?array
    {
        $sql = 'SELECT t.id_transaksi, t.tanggal, t.id_pengguna, t.nama_pelanggan,
                       t.total_item, t.total_harga, t.sumber, t.created_at,
                       u.nama_lengkap AS nama_kasir
                  FROM transaksi t
                  LEFT JOIN pengguna u ON u.id_pengguna = t.id_pengguna
                 WHERE t.id_transaksi = ?';
        $params = [$idTransaksi];

        if ($idKasir !== null) {
            $sql .= ' AND t.id_pengguna = ? AND t.tanggal = CURDATE()';
            $params[] = $idKasir;
        }

        $sql .= ' LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findItems(string $idTransaksi): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT d.id_detail, d.id_produk, d.qty, d.subtotal,
                    p.kode_produk, p.nama_produk
               FROM detail_transaksi d
               JOIN produk p ON p.id_produk = d.id_produk
              WHERE d.id_transaksi = ?
              ORDER BY d.id_detail ASC'
        );
        $stmt->execute([$idTransaksi]);

        return $stmt->fetchAll();
    }

    /**
     * Daftar transaksi berhalaman dengan filter admin atau pembatasan kasir.
     *
     * @param array{
     *     id_kasir?: int|null,
     *     dari?: string,
     *     sampai?: string,
     *     sumber?: string,
     *     cari?: string,
     *     page?: int
     * } $filter
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     total: int,
     *     page: int,
     *     perPage: int
     * }
     */
    public function findRiwayat(array $filter): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];

        $idKasir = $filter['id_kasir'] ?? null;
        if ($idKasir !== null) {
            $where[] = '(t.id_pengguna = ? AND t.tanggal = CURDATE())';
            $params[] = (int) $idKasir;
        }

        $dari = trim((string) ($filter['dari'] ?? ''));
        if ($dari !== '') {
            $where[] = 't.tanggal >= ?';
            $params[] = $dari;
        }

        $sampai = trim((string) ($filter['sampai'] ?? ''));
        if ($sampai !== '') {
            $where[] = 't.tanggal <= ?';
            $params[] = $sampai;
        }

        $sumber = strtoupper(trim((string) ($filter['sumber'] ?? '')));
        if (!in_array($sumber, ['DATASET', 'BOT', 'WEB'], true)) {
            $sumber = '';
        }
        if ($sumber !== '') {
            $where[] = 't.sumber = ?';
            $params[] = $sumber;
        }

        $cari = trim((string) ($filter['cari'] ?? ''));
        if ($cari !== '') {
            $where[] = "(t.id_transaksi LIKE ? ESCAPE '!' OR t.nama_pelanggan LIKE ? ESCAPE '!')";
            $pattern = '%' . $this->escapeLike($cari) . '%';
            $params[] = $pattern;
            $params[] = $pattern;
        }

        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM transaksi t' . $whereSql);
        $this->bindAll($countStmt, $params);
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $perPage = self::PER_PAGE;
        $totalPages = $total === 0 ? 1 : (int) ceil($total / $perPage);
        $page = max(1, (int) ($filter['page'] ?? 1));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT t.id_transaksi, t.tanggal, t.nama_pelanggan, t.total_item,
                       t.total_harga, t.sumber, t.created_at, u.nama_lengkap AS nama_kasir
                  FROM transaksi t
                  LEFT JOIN pengguna u ON u.id_pengguna = t.id_pengguna'
            . $whereSql
            . ' ORDER BY t.created_at DESC, t.id_transaksi DESC'
            . ' LIMIT ? OFFSET ?';

        $stmt = $pdo->prepare($sql);
        $this->bindAll($stmt, $params);
        $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }

    /**
     * Menghapus transaksi lewat trigger BEFORE DELETE (stok dikembalikan oleh trigger).
     *
     * @return array{ok: bool, reason?: string, message?: string}
     */
    public function hapus(string $idTransaksi): array
    {
        try {
            $stmt = Database::connection()->prepare('DELETE FROM transaksi WHERE id_transaksi = ?');
            $stmt->execute([$idTransaksi]);
            if ($stmt->rowCount() === 0) {
                return ['ok' => false, 'reason' => 'tidak_ada'];
            }

            return ['ok' => true];
        } catch (PDOException $e) {
            if ((string) ($e->errorInfo[0] ?? '') === '45000') {
                return [
                    'ok' => false,
                    'reason' => 'ditolak',
                    'message' => (string) ($e->errorInfo[2] ?? 'Transaksi tidak dapat dihapus.'),
                ];
            }
            throw $e;
        }
    }

    /**
     * @param list<mixed> $params
     */
    private function bindAll(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $index => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($index + 1, $value, $type);
        }
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
