<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Repositories\ProdukRepository;
use App\Repositories\TransaksiRepository;
use PDOException;
use Throwable;

/**
 * Alur simpan transaksi multi-item (TRD bagian 6).
 *
 * Website tidak menghitung stok, subtotal, atau total. Semua nilai tersebut
 * diisi trigger database; service ini hanya mengatur urutan INSERT dan retry.
 */
final class TransaksiService
{
    public const MAX_ATTEMPTS = 3;
    public const MAX_ITEMS = 50;
    public const MAX_QTY = 999;
    public const MAX_NAMA_PELANGGAN = 80;
    private const MAX_INT = 2147483647;
    private const PESAN_SISTEM = 'Terjadi kesalahan sistem. Coba lagi atau hubungi admin.';

    /**
     * @param list<mixed> $items daftar item {id_produk, qty}
     * @return array{
     *     ok: bool,
     *     jenis?: string,
     *     pesan?: string,
     *     id?: string,
     *     total_item?: int,
     *     total_harga?: int,
     *     id_produk_gagal?: int|null,
     *     stok_tersedia?: int|null,
     *     qty_diminta?: int|null
     * }
     */
    public static function simpan(int $idPengguna, string $namaPelanggan, array $items): array
    {
        $validated = self::validasi($idPengguna, $namaPelanggan, $items);
        if ($validated['ok'] !== true) {
            return [
                'ok' => false,
                'jenis' => 'validasi',
                'pesan' => (string) $validated['pesan'],
            ];
        }

        /** @var list<array{id_produk: int, qty: int}> $normalized */
        $normalized = $validated['items'];
        $nama = (string) $validated['nama'];

        $pdo = Database::connection();
        $repo = new TransaksiRepository();
        $produkRepo = new ProdukRepository();

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $idTransaksi = null;
            $idProdukSaatIni = null;
            $qtySaatIni = null;

            try {
                $pdo->beginTransaction();

                $nomor = $repo->nextNomor();
                $idTransaksi = 'T' . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
                $repo->insertHeader($idTransaksi, $idPengguna, $nama);

                foreach ($normalized as $item) {
                    $idProdukSaatIni = $item['id_produk'];
                    $qtySaatIni = $item['qty'];
                    $repo->insertDetail($idTransaksi, $idProdukSaatIni, $qtySaatIni);
                }

                $pdo->commit();

                $total = $repo->findTotal($idTransaksi);
                if ($total === null) {
                    throw new \RuntimeException('Transaksi tersimpan tetapi total tidak ditemukan: ' . $idTransaksi);
                }

                return [
                    'ok' => true,
                    'id' => $idTransaksi,
                    'total_item' => $total['total_item'],
                    'total_harga' => $total['total_harga'],
                ];
            } catch (PDOException $e) {
                self::rollback($pdo);

                $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                $driverCode = (int) ($e->errorInfo[1] ?? 0);

                if (($driverCode === 1213 || $driverCode === 1062) && $attempt < self::MAX_ATTEMPTS) {
                    continue;
                }

                if ($sqlState === '45000' || $driverCode === 3819 || $driverCode === 4025) {
                    return self::penolakanStok($e, $idProdukSaatIni, $qtySaatIni, $produkRepo);
                }

                Logger::error(sprintf(
                    'TransaksiService::simpan gagal pada percobaan %d [%s/%d]: %s',
                    $attempt,
                    $sqlState,
                    $driverCode,
                    $e->getMessage()
                ));

                return [
                    'ok' => false,
                    'jenis' => 'sistem',
                    'pesan' => self::PESAN_SISTEM,
                ];
            } catch (Throwable $e) {
                self::rollback($pdo);
                Logger::error(sprintf(
                    'TransaksiService::simpan gagal: %s in %s:%d',
                    $e->getMessage(),
                    $e->getFile(),
                    $e->getLine()
                ));

                return [
                    'ok' => false,
                    'jenis' => 'sistem',
                    'pesan' => self::PESAN_SISTEM,
                ];
            }
        }

        return [
            'ok' => false,
            'jenis' => 'sistem',
            'pesan' => self::PESAN_SISTEM,
        ];
    }

    /**
     * @param list<mixed> $items
     * @return array{ok: bool, pesan?: string, items?: list<array{id_produk: int, qty: int}>, nama?: string}
     */
    private static function validasi(int $idPengguna, string $namaPelanggan, array $items): array
    {
        if ($idPengguna <= 0) {
            return ['ok' => false, 'pesan' => 'Pengguna tidak valid.'];
        }

        $jumlahBaris = count($items);
        if ($jumlahBaris < 1 || $jumlahBaris > self::MAX_ITEMS) {
            return ['ok' => false, 'pesan' => 'Jumlah item transaksi harus 1 sampai 50 baris.'];
        }

        $gabungan = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                return ['ok' => false, 'pesan' => 'Data item transaksi tidak valid.'];
            }

            $idProduk = self::parseBulatPositif($item['id_produk'] ?? null);
            if ($idProduk === null || $idProduk > self::MAX_INT) {
                return ['ok' => false, 'pesan' => 'Data item transaksi tidak valid.'];
            }

            $qty = self::parseBulatPositif($item['qty'] ?? null);
            if ($qty === null || $qty > self::MAX_QTY) {
                return ['ok' => false, 'pesan' => 'Jumlah tiap produk harus 1 sampai 999.'];
            }

            $gabungan[$idProduk] = ($gabungan[$idProduk] ?? 0) + $qty;
        }

        if ($gabungan === []) {
            return ['ok' => false, 'pesan' => 'Transaksi harus berisi minimal satu produk.'];
        }

        foreach ($gabungan as $qtyGabungan) {
            if ($qtyGabungan > self::MAX_QTY) {
                return ['ok' => false, 'pesan' => 'Jumlah tiap produk harus 1 sampai 999.'];
            }
        }

        ksort($gabungan, SORT_NUMERIC);
        $normalized = [];
        foreach ($gabungan as $idProduk => $qty) {
            $normalized[] = [
                'id_produk' => (int) $idProduk,
                'qty' => (int) $qty,
            ];
        }

        $nama = trim($namaPelanggan);
        if ($nama === '') {
            $nama = 'Pelanggan Umum';
        } elseif (mb_strlen($nama) > self::MAX_NAMA_PELANGGAN) {
            return ['ok' => false, 'pesan' => 'Nama pelanggan maksimal 80 karakter.'];
        }

        return [
            'ok' => true,
            'items' => $normalized,
            'nama' => $nama,
        ];
    }

    private static function parseBulatPositif(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/', $value) === 1) {
            $number = (int) $value;

            return $number > 0 ? $number : null;
        }

        return null;
    }

    /**
     * @return array{
     *     ok: bool,
     *     jenis: string,
     *     pesan: string,
     *     id_produk_gagal: int|null,
     *     stok_tersedia: int|null,
     *     qty_diminta: int|null
     * }
     */
    private static function penolakanStok(
        PDOException $e,
        ?int $idProduk,
        ?int $qty,
        ProdukRepository $produkRepo
    ): array {
        $pesanTrigger = trim((string) ($e->errorInfo[2] ?? ''));
        $pesan = $pesanTrigger !== '' ? $pesanTrigger : 'Stok produk tidak mencukupi untuk transaksi ini.';
        $stokTersedia = null;

        if ($idProduk !== null) {
            $produk = $produkRepo->findById($idProduk);
            if ($produk === null) {
                $pesan = 'Produk tidak ditemukan.';
            } elseif ($qty !== null) {
                $stokTersedia = (int) $produk['stok'];
                $pesan = sprintf(
                    'Stok %s tidak cukup. Tersedia %d, diminta %d. Kurangi jumlahnya lalu simpan lagi.',
                    (string) $produk['nama_produk'],
                    $stokTersedia,
                    $qty
                );
            }
        }

        return [
            'ok' => false,
            'jenis' => 'stok',
            'pesan' => $pesan,
            'id_produk_gagal' => $idProduk,
            'stok_tersedia' => $stokTersedia,
            'qty_diminta' => $qty,
        ];
    }

    private static function rollback(\PDO $pdo): void
    {
        if (!$pdo->inTransaction()) {
            return;
        }

        try {
            $pdo->rollBack();
        } catch (Throwable) {
            // Transaksi sudah dibatalkan oleh server atau koneksi terputus.
        }
    }
}
