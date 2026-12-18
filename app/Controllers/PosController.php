<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\ProdukRepository;
use App\Services\TransaksiService;

/**
 * Halaman kasir (POS), pencarian produk, dan penyimpanan transaksi.
 */
final class PosController
{
    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        View::render('pos/index', [
            'title' => 'Kasir (POS)',
            'scripts' => ['/assets/js/pos.js'],
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function cari(Request $request, array $params = []): void
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        $rows = $q === '' ? [] : (new ProdukRepository())->cariUntukPos($q);
        $produk = array_map(static function (array $row): array {
            return [
                'id_produk' => (int) $row['id_produk'],
                'kode_produk' => (string) $row['kode_produk'],
                'nama_produk' => (string) $row['nama_produk'],
                'harga' => (int) $row['harga'],
                'stok' => (int) $row['stok'],
            ];
        }, $rows);

        Response::json([
            'ok' => true,
            'produk' => $produk,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function simpan(Request $request, array $params = []): void
    {
        $json = $request->json();
        $items = $json['items'] ?? null;
        $nama = $json['nama_pelanggan'] ?? '';

        if (!is_array($items)) {
            Response::json([
                'ok' => false,
                'jenis' => 'validasi',
                'pesan' => 'Data transaksi tidak valid.',
            ], 422);
        }

        if (!is_string($nama)) {
            Response::json([
                'ok' => false,
                'jenis' => 'validasi',
                'pesan' => 'Nama pelanggan tidak valid.',
            ], 422);
        }

        $idPengguna = Auth::id();
        if ($idPengguna === null) {
            Response::json([
                'ok' => false,
                'jenis' => 'sistem',
                'pesan' => 'Sesi Anda telah berakhir. Silakan masuk kembali.',
            ], 401);
        }

        $result = TransaksiService::simpan($idPengguna, $nama, $items);

        if ($result['ok']) {
            Response::json([
                'ok' => true,
                'id' => $result['id'],
                'total_item' => $result['total_item'],
                'total_harga' => $result['total_harga'],
            ], 200);
        }

        if (($result['jenis'] ?? '') === 'stok' || ($result['jenis'] ?? '') === 'validasi') {
            Response::json([
                'ok' => false,
                'jenis' => $result['jenis'],
                'pesan' => $result['pesan'] ?? 'Data transaksi tidak valid.',
                'id_produk_gagal' => $result['id_produk_gagal'] ?? null,
                'stok_tersedia' => $result['stok_tersedia'] ?? null,
                'qty_diminta' => $result['qty_diminta'] ?? null,
            ], 422);
        }

        Response::json([
            'ok' => false,
            'jenis' => 'sistem',
            'pesan' => 'Terjadi kesalahan sistem. Coba lagi atau hubungi admin.',
        ], 500);
    }
}
