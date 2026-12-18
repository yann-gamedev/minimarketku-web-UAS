<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\ProdukRepository;

/**
 * Katalog produk (semua peran) dan kelola produk (admin).
 */
final class ProdukController
{
    private const MAX_INT = 2147483647;

    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        $cari = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        $repo = new ProdukRepository();

        View::render('produk/index', [
            'title' => 'Produk',
            'produk' => $repo->findAll($cari, $kategori),
            'kategoriList' => $repo->findKategori(),
            'cari' => $cari,
            'kategori' => $kategori,
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function tambah(Request $request, array $params = []): void
    {
        $repo = new ProdukRepository();
        $old = [
            'nama_produk' => '',
            'kategori' => '',
            'harga' => '',
            'stok' => '',
        ];
        $errors = [];

        if ($request->method() === 'POST') {
            $old = [
                'nama_produk' => trim((string) $request->post('nama_produk', '')),
                'kategori' => trim((string) $request->post('kategori', '')),
                'harga' => trim((string) $request->post('harga', '')),
                'stok' => trim((string) $request->post('stok', '')),
            ];

            $nama = $old['nama_produk'];
            if ($nama === '') {
                $errors['nama_produk'] = 'Nama produk wajib diisi.';
            } elseif (mb_strlen($nama) > 100) {
                $errors['nama_produk'] = 'Nama produk maksimal 100 karakter.';
            } elseif ($repo->existsByNama($nama)) {
                $errors['nama_produk'] = 'Nama produk sudah dipakai.';
            }

            $kategori = $old['kategori'];
            if ($kategori === '') {
                $errors['kategori'] = 'Kategori wajib diisi.';
            } elseif (mb_strlen($kategori) > 50) {
                $errors['kategori'] = 'Kategori maksimal 50 karakter.';
            }

            $harga = self::parseBulat($old['harga']);
            if ($harga === null || $harga <= 0) {
                $errors['harga'] = 'Harga harus bilangan bulat lebih dari 0.';
            }

            $stok = self::parseBulat($old['stok']);
            if ($stok === null) {
                $errors['stok'] = 'Stok harus bilangan bulat 0 atau lebih.';
            }

            if ($errors === []) {
                $result = $repo->create($nama, $kategori, (int) $harga, (int) $stok);

                if ($result['ok']) {
                    Flash::set('success', 'Produk ' . (string) $result['kode'] . ' berhasil ditambahkan.');
                    Response::redirect('/produk');
                }

                if (($result['reason'] ?? '') === 'nama') {
                    $errors['nama_produk'] = 'Nama produk sudah dipakai.';
                } else {
                    throw new \RuntimeException('Gagal menambah produk.');
                }
            }
        }

        View::render('produk/tambah', [
            'title' => 'Tambah Produk',
            'old' => $old,
            'errors' => $errors,
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $repo = new ProdukRepository();
        $produk = $id > 0 ? $repo->findById($id) : null;

        if ($produk === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        $old = [
            'harga' => (string) $produk['harga'],
            'stok' => (string) $produk['stok'],
            'harga_awal' => (string) $produk['harga'],
            'stok_awal' => (string) $produk['stok'],
        ];
        $errors = [];
        $conflict = null;

        if ($request->method() === 'POST') {
            $old = [
                'harga' => trim((string) $request->post('harga', '')),
                'stok' => trim((string) $request->post('stok', '')),
                'harga_awal' => trim((string) $request->post('harga_awal', '')),
                'stok_awal' => trim((string) $request->post('stok_awal', '')),
            ];

            $harga = self::parseBulat($old['harga']);
            if ($harga === null || $harga <= 0) {
                $errors['harga'] = 'Harga harus bilangan bulat lebih dari 0.';
            }

            $stok = self::parseBulat($old['stok']);
            if ($stok === null) {
                $errors['stok'] = 'Stok harus bilangan bulat 0 atau lebih.';
            }

            $hargaAwal = self::parseBulat($old['harga_awal']);
            $stokAwal = self::parseBulat($old['stok_awal']);
            if ($hargaAwal === null || $stokAwal === null) {
                $errors['umum'] = 'Data pembanding tidak valid. Muat ulang halaman lalu coba lagi.';
            }

            if ($errors === []) {
                $result = $repo->updateHargaStok(
                    $id,
                    (int) $harga,
                    (int) $stok,
                    (int) $hargaAwal,
                    (int) $stokAwal
                );

                if ($result === 'updated') {
                    Flash::set('success', 'Produk ' . (string) $produk['kode_produk'] . ' berhasil diperbarui.');
                    Response::redirect('/produk');
                }

                if ($result === 'unchanged') {
                    Flash::set('success', 'Tidak ada perubahan pada produk.');
                    Response::redirect('/produk');
                }

                if ($result === 'not_found') {
                    (new ErrorController())->notFound($request);

                    return;
                }

                // Nilai di database sudah berubah sejak form dibuka: tampilkan data terbaru.
                $fresh = $repo->findById($id);
                if ($fresh === null) {
                    (new ErrorController())->notFound($request);

                    return;
                }

                $produk = $fresh;
                $old = [
                    'harga' => (string) $fresh['harga'],
                    'stok' => (string) $fresh['stok'],
                    'harga_awal' => (string) $fresh['harga'],
                    'stok_awal' => (string) $fresh['stok'],
                ];
                $conflict = 'Data produk sudah berubah sejak form dibuka (mungkin ada penjualan). Muat ulang dan periksa lagi.';
            }
        }

        View::render('produk/edit', [
            'title' => 'Edit Produk',
            'produk' => $produk,
            'old' => $old,
            'errors' => $errors,
            'conflict' => $conflict,
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function hapus(Request $request, array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $repo = new ProdukRepository();
        $produk = $id > 0 ? $repo->findById($id) : null;

        if ($produk === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        $result = $repo->delete($id);

        if ($result['ok']) {
            Flash::set('success', 'Produk ' . (string) $produk['nama_produk'] . ' berhasil dihapus.');
            Response::redirect('/produk');
        }

        if (($result['reason'] ?? '') === 'terpakai') {
            Flash::set('error', 'Produk ini sudah pernah terjual sehingga tidak bisa dihapus.');
            Response::redirect('/produk');
        }

        (new ErrorController())->notFound($request);
    }

    /**
     * Bilangan bulat 0..MAX_INT dalam bentuk digit saja; selain itu null.
     */
    private static function parseBulat(string $value): ?int
    {
        if (preg_match('/^\d{1,10}$/', $value) !== 1) {
            return null;
        }

        $number = (int) $value;

        return $number > self::MAX_INT ? null : $number;
    }
}
