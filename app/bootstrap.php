<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Autoload sederhana: namespace App\ -> folder app/.
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (!function_exists('e')) {
    /**
     * Escape keluaran HTML dengan aman.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;

error_reporting(E_ALL);
ini_set('display_errors', '0');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$renderFatalError = static function (Throwable $e): void {
    $debug = defined('APP_DEBUG') && APP_DEBUG;
    $details = sprintf('%s in %s:%d', $e->getMessage(), $e->getFile(), $e->getLine());

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $details . PHP_EOL);
        exit(1);
    }

    Logger::error($details);

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
    }

    if ($debug) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
    } else {
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Kesalahan sistem</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
            . 'background:#F6F5F2;color:#1C1B19;font-family:system-ui,sans-serif;padding:24px;}'
            . 'main{max-width:420px;text-align:center;}h1{font-size:20px;}p{color:#5C5A55;}</style></head>'
            . '<body><main><h1>Terjadi kesalahan sistem</h1>'
            . '<p>Terjadi kesalahan sistem. Coba lagi atau hubungi admin.</p>'
            . '<p><a href="/">Kembali ke dashboard</a></p></main></body></html>';
    }
    exit;
};

set_exception_handler(static function (Throwable $e) use ($renderFatalError): void {
    $renderFatalError($e);
});

try {
    $env = Env::load(BASE_PATH . '/.env');
} catch (Throwable $e) {
    Logger::error($e->getMessage());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Terjadi kesalahan sistem. Coba lagi atau hubungi admin.';
    exit;
}

require_once BASE_PATH . '/app/config.php';

if (!@date_default_timezone_set(APP_TIMEZONE)) {
    date_default_timezone_set('Asia/Jakarta');
}

if (trim(DB_NAME) === '' || trim(DB_USER) === '') {
    $message = 'Konfigurasi database tidak lengkap: DB_NAME dan DB_USER wajib diisi di .env';
    Logger::error($message);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $message . PHP_EOL);
    } else {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Terjadi kesalahan sistem. Coba lagi atau hubungi admin.';
    }
    exit(1);
}

if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) (SESSION_LIFETIME_MIN * 60));
    ini_set('session.use_only_cookies', '1');

    if (session_status() === PHP_SESSION_NONE) {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $https,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
    }
}

// Pastikan koneksi database dapat dibuat lebih awal saat pertama kali dibutuhkan.
Database::connection();
