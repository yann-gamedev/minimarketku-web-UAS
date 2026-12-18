<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\LogController;
use App\Core\Request;
use App\Core\Router;

$router = new Router();

$router->get('/login', [AuthController::class, 'login'], ['guest' => true]);
$router->post('/login', [AuthController::class, 'login'], ['guest' => true]);
$router->post('/logout', [AuthController::class, 'logout'], ['auth' => true]);

$router->get('/akun/password', [AuthController::class, 'password'], ['auth' => true]);
$router->post('/akun/password', [AuthController::class, 'password'], ['auth' => true]);

$router->get('/', [DashboardController::class, 'index'], ['auth' => true]);

// Rute admin (dibutuhkan agar pembatasan peran dapat diuji sejak Fase 1).
$router->get('/log', [LogController::class, 'index'], ['auth' => true, 'role' => 'admin']);

$router->dispatch(Request::fromGlobals());
