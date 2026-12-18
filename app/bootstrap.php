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

// Tahan keluaran agar halaman error tidak tercampur output parsial saat terjadi exception.
if (PHP_SAPI !== 'cli' && ob_get_level() === 0) {
    ob_start(null, 0);
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$errorPageHtml = static function (int $status, string $heading, string $message): string {
    return '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($heading) . ' - MinimarketKu</title>'
        . '<link rel="stylesheet" href="/assets/css/app.css"></head>'
        . '<body class="auth-body"><main class="auth-wrap" id="konten">'
        . '<section class="error-card" aria-labelledby="error-heading">'
        . '<p class="error-code">' . e($status) . '</p>'
        . '<h1 class="error-heading" id="error-heading">' . e($heading) . '</h1>'
        . '<p class="error-message">' . e($message) . '</p>'
        . '<a class="btn btn-primary" href="/">Kembali ke dashboard</a>'
        . '</section></main></body></html>';
};

$clearOutputBuffers = static function (): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
};

$renderFatalError = static function (Throwable $e) use ($errorPageHtml, $clearOutputBuffers): void {
    if (PHP_SAPI === 'cli') {
        fwrite(
            STDERR,
            'Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL
        );
        exit(1);
    }

    Logger::exception($e, 'Uncaught exception');
    $clearOutputBuffers();

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
    }

    $debug = defined('APP_DEBUG') && APP_DEBUG;
    if ($debug) {
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Kesalahan sistem</title></head>'
            . '<body><pre>' . e((string) $e) . '</pre></body></html>';
    } else {
        echo $errorPageHtml(
            500,
            'Terjadi kesalahan sistem',
            'Terjadi kesalahan sistem. Coba lagi atau hubungi admin.'
        );
    }
    exit;
};

set_exception_handler(static function (Throwable $e) use ($renderFatalError): void {
    $renderFatalError($e);
});

try {
    $env = Env::load(BASE_PATH . '/.env');
} catch (Throwable $e) {
    $renderFatalError($e);
}

require_once BASE_PATH . '/app/config.php';

if (!@date_default_timezone_set(APP_TIMEZONE)) {
    date_default_timezone_set('Asia/Jakarta');
}

if (trim(DB_NAME) === '' || trim(DB_USER) === '') {
    $renderFatalError(new RuntimeException('Konfigurasi database tidak lengkap: DB_NAME dan DB_USER wajib diisi di .env'));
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
