<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Semua query untuk ringkasan dashboard.
 * Data selalu dibaca langsung dari database agar perubahan bot/website langsung terlihat.
 */
final class DashboardRepository
{
    /**
     * Ringkasan transaksi hari ini. Omzet hanya dihitung bila diminta (admin).
     *
     * @return array{jumlah_trx: int, item: int, omzet: int|null}
     */
    public function ringkasanHariIni(bool $denganOmzet): array
    {
        $sql = 'SELECT COUNT(*) AS jumlah_trx, COALESCE(SUM(total_item), 0) AS item';
        if ($denganOmzet) {
            $sql .= ', COALESCE(SUM(total_harga), 0) AS omzet';
        }
        $sql .= ' FROM transaksi WHERE tanggal = CURDATE()';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute();
        $row = $stmt->fetch();

        if ($row === false) {
            return [
                'jumlah_trx' => 0,
                'item' => 0,
                'omzet' => $denganOmzet ? 0 : null,
            ];
        }

        return [
            'jumlah_trx' => (int) $row['jumlah_trx'],
            'item' => (int) $row['item'],
            'omzet' => $denganOmzet ? (int) ($row['omzet'] ?? 0) : null,
        ];
    }

    /**
     * Produk dengan stok menipis atau habis, diurutkan dari stok terkecil.
     *
     * @return list<array<string, mixed>>
     */
    public function produkPerluPerhatian(int $ambang): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT kode_produk, nama_produk, stok
               FROM produk
              WHERE stok <= ?
              ORDER BY stok ASC, nama_produk ASC'
        );
        $stmt->execute([$ambang]);

        return $stmt->fetchAll();
    }

    /**
     * Lima produk terlaris berdasarkan jumlah item terjual 30 hari terakhir.
     *
     * @return list<array<string, mixed>>
     */
    public function terlaris30Hari(): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.nama_produk, SUM(d.qty) AS qty
               FROM detail_transaksi d
               JOIN transaksi t ON t.id_transaksi = d.id_transaksi
               JOIN produk p ON p.id_produk = d.id_produk
              WHERE t.tanggal >= CURDATE() - INTERVAL 30 DAY
              GROUP BY p.id_produk, p.nama_produk
              ORDER BY qty DESC, p.nama_produk ASC
              LIMIT 5'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Lima transaksi terakhir dari semua sumber.
     *
     * @return list<array<string, mixed>>
     */
    public function transaksiTerakhir(): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id_transaksi, sumber, nama_pelanggan, total_item, total_harga, created_at
               FROM transaksi
              ORDER BY created_at DESC, id_transaksi DESC
              LIMIT 5'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
