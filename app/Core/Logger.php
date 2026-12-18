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

    /**
     * Mencatat detail exception untuk admin tanpa menyertakan nilai argumen.
     */
    public static function exception(\Throwable $e, string $context = ''): void
    {
        $prefix = $context !== '' ? $context . ': ' : '';
        $message = sprintf(
            '%s%s: %s in %s:%d',
            $prefix,
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );

        $frames = [];
        foreach ($e->getTrace() as $frame) {
            $location = isset($frame['file'], $frame['line'])
                ? $frame['file'] . ':' . $frame['line']
                : '[internal]';
            $call = '';
            if (isset($frame['class'], $frame['type'], $frame['function'])) {
                $call = $frame['class'] . $frame['type'] . $frame['function'];
            } elseif (isset($frame['function'])) {
                $call = (string) $frame['function'];
            }
            $frames[] = $location . ($call !== '' ? ' ' . $call . '()' : '');
        }

        if ($frames !== []) {
            $message .= ' | Trace: ' . implode(' | ', $frames);
        }

        self::error($message);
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
