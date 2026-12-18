<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\LaporanController;
use App\Controllers\LogController;
use App\Controllers\PenggunaController;
use App\Controllers\PosController;
use App\Controllers\ProdukController;
use App\Controllers\TransaksiController;
use App\Core\Request;
use App\Core\Router;

$router = new Router();

$router->get('/login', [AuthController::class, 'login'], ['guest' => true]);
$router->post('/login', [AuthController::class, 'login'], ['guest' => true]);
$router->post('/logout', [AuthController::class, 'logout'], ['auth' => true]);

$router->get('/akun/password', [AuthController::class, 'password'], ['auth' => true]);
$router->post('/akun/password', [AuthController::class, 'password'], ['auth' => true]);

$router->get('/', [DashboardController::class, 'index'], ['auth' => true]);

// Katalog produk: semua peran.
$router->get('/produk', [ProdukController::class, 'index'], ['auth' => true]);

// Kelola produk: admin saja.
$router->get('/produk/tambah', [ProdukController::class, 'tambah'], ['auth' => true, 'role' => 'admin']);
$router->post('/produk/tambah', [ProdukController::class, 'tambah'], ['auth' => true, 'role' => 'admin']);
$router->get('/produk/{id:\d+}/edit', [ProdukController::class, 'edit'], ['auth' => true, 'role' => 'admin']);
$router->post('/produk/{id:\d+}/edit', [ProdukController::class, 'edit'], ['auth' => true, 'role' => 'admin']);
$router->post('/produk/{id:\d+}/hapus', [ProdukController::class, 'hapus'], ['auth' => true, 'role' => 'admin']);

// Kasir (POS): semua peran.
$router->get('/pos', [PosController::class, 'index'], ['auth' => true]);
$router->get('/api/produk/cari', [PosController::class, 'cari'], ['auth' => true]);
$router->post('/pos/simpan', [PosController::class, 'simpan'], ['auth' => true]);

// Riwayat, detail, dan struk transaksi: semua peran (kasir dibatasi di repository).
$router->get('/transaksi', [TransaksiController::class, 'index'], ['auth' => true]);
$router->get('/transaksi/{id:T[0-9]+}', [TransaksiController::class, 'detail'], ['auth' => true]);
$router->get('/transaksi/{id:T[0-9]+}/struk', [TransaksiController::class, 'struk'], ['auth' => true]);

// Hapus transaksi: admin saja.
$router->post('/transaksi/{id:T[0-9]+}/hapus', [TransaksiController::class, 'hapus'], ['auth' => true, 'role' => 'admin']);

// Rute admin (dibutuhkan agar pembatasan peran dapat diuji sejak Fase 1).
$router->get('/log', [LogController::class, 'index'], ['auth' => true, 'role' => 'admin']);

// Laporan penjualan: admin saja.
$router->get('/laporan/harian', [LaporanController::class, 'harian'], ['auth' => true, 'role' => 'admin']);
$router->get('/laporan/produk', [LaporanController::class, 'produk'], ['auth' => true, 'role' => 'admin']);
$router->get('/laporan/{jenis}/csv', [LaporanController::class, 'csv'], ['auth' => true, 'role' => 'admin']);

// Kelola pengguna: admin saja.
$router->get('/pengguna', [PenggunaController::class, 'index'], ['auth' => true, 'role' => 'admin']);
$router->get('/pengguna/tambah', [PenggunaController::class, 'tambah'], ['auth' => true, 'role' => 'admin']);
$router->post('/pengguna/tambah', [PenggunaController::class, 'tambah'], ['auth' => true, 'role' => 'admin']);
$router->get('/pengguna/{id:\d+}/edit', [PenggunaController::class, 'edit'], ['auth' => true, 'role' => 'admin']);
$router->post('/pengguna/{id:\d+}/edit', [PenggunaController::class, 'edit'], ['auth' => true, 'role' => 'admin']);
$router->post('/pengguna/{id:\d+}/status', [PenggunaController::class, 'status'], ['auth' => true, 'role' => 'admin']);
$router->post('/pengguna/{id:\d+}/reset', [PenggunaController::class, 'reset'], ['auth' => true, 'role' => 'admin']);

$router->dispatch(Request::fromGlobals());
