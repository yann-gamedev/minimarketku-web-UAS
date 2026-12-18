<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Query baca-saja untuk laporan penjualan harian dan per produk.
 */
final class LaporanRepository
{
    /**
     * Jumlah transaksi, item, dan omzet per tanggal.
     *
     * @return list<array<string, mixed>>
     */
    public function harian(string $dari, string $sampai, string $sumber): array
    {
        $sql = 'SELECT tanggal, COUNT(*) AS jumlah_trx, SUM(total_item) AS item, SUM(total_harga) AS omzet
                  FROM transaksi
                 WHERE tanggal BETWEEN ? AND ?';
        $params = [$dari, $sampai];

        if ($sumber !== '') {
            $sql .= ' AND sumber = ?';
            $params[] = $sumber;
        }

        $sql .= ' GROUP BY tanggal ORDER BY tanggal ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Qty terjual dan omzet per produk, urut omzet terbesar.
     *
     * @return list<array<string, mixed>>
     */
    public function produk(string $dari, string $sampai, string $sumber): array
    {
        $sql = 'SELECT p.kode_produk, p.nama_produk, SUM(d.qty) AS qty, SUM(d.subtotal) AS omzet
                  FROM detail_transaksi d
                  JOIN transaksi t ON t.id_transaksi = d.id_transaksi
                  JOIN produk p ON p.id_produk = d.id_produk
                 WHERE t.tanggal BETWEEN ? AND ?';
        $params = [$dari, $sampai];

        if ($sumber !== '') {
            $sql .= ' AND t.sumber = ?';
            $params[] = $sumber;
        }

        $sql .= ' GROUP BY p.id_produk, p.kode_produk, p.nama_produk ORDER BY omzet DESC, p.nama_produk ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
