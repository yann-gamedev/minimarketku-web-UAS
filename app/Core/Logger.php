<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Penulis log aplikasi ke storage/logs/app.log.
 */
final class Logger
{
    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    private static function write(string $level, string $message): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }

        $clean = str_replace(["\r", "\n"], ' ', $message);
        $line = sprintf("[%s] [%s] %s\n", date('Y-m-d H:i:s'), $level, $clean);

        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
