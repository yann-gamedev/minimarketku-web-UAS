<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\LogController;
use App\Controllers\ProdukController;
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

// Rute admin (dibutuhkan agar pembatasan peran dapat diuji sejak Fase 1).
$router->get('/log', [LogController::class, 'index'], ['auth' => true, 'role' => 'admin']);

$router->dispatch(Request::fromGlobals());
