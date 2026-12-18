<?php
declare(strict_types=1);

use App\Core\Env;

/**
 * Mengubah isi .env menjadi konstanta aplikasi.
 *
 * @var array<string, string> $env
 */
$env = (isset($env) && is_array($env)) ? $env : [];

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('APP_ENV')) {
    define('APP_ENV', Env::get($env, 'APP_ENV', 'local'));
}
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', filter_var(Env::get($env, 'APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
}
if (!defined('APP_URL')) {
    define('APP_URL', Env::get($env, 'APP_URL', 'http://localhost:8000'));
}
if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', Env::get($env, 'APP_TIMEZONE', 'Asia/Jakarta'));
}
if (!defined('STOK_MENIPIS')) {
    define('STOK_MENIPIS', (int) Env::get($env, 'STOK_MENIPIS', '10'));
}

if (!defined('DB_HOST')) {
    define('DB_HOST', Env::get($env, 'DB_HOST', '127.0.0.1'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', (int) Env::get($env, 'DB_PORT', '3306'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', Env::get($env, 'DB_NAME', ''));
}
if (!defined('DB_USER')) {
    define('DB_USER', Env::get($env, 'DB_USER', ''));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', Env::get($env, 'DB_PASS', ''));
}

if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', Env::get($env, 'SESSION_NAME', 'mmk_session'));
}
if (!defined('SESSION_LIFETIME_MIN')) {
    define('SESSION_LIFETIME_MIN', (int) Env::get($env, 'SESSION_LIFETIME_MIN', '480'));
}

if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', BASE_PATH . '/storage');
}
