<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Perender template PHP dengan layout.
 */
final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], string $layout = 'app'): void
    {
        $content = self::capture($template, $data);

        if ($layout === '') {
            echo $content;

            return;
        }

        $layoutFile = BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException('Layout tidak ditemukan: ' . $layout);
        }

        self::includeFile($layoutFile, array_merge($data, ['content' => $content]));
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function partial(string $template, array $data = []): void
    {
        $file = BASE_PATH . '/app/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('Partial tidak ditemukan: ' . $template);
        }

        self::includeFile($file, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function capture(string $template, array $data): string
    {
        if (str_contains($template, '..')) {
            throw new \InvalidArgumentException('Nama view tidak valid.');
        }

        $file = BASE_PATH . '/app/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View tidak ditemukan: ' . $template);
        }

        ob_start();
        try {
            self::includeFile($file, $data);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function includeFile(string $__file, array $__data): void
    {
        extract($__data, EXTR_SKIP);
        require $__file;
    }

    /**
     * Mengembalikan SVG inline dari folder public/assets/icons.
     */
    public static function icon(string $name, int $size = 18): string
    {
        $safeName = preg_replace('/[^a-z0-9\-]/', '', strtolower($name)) ?? '';
        if ($safeName === '') {
            return '';
        }

        $file = BASE_PATH . '/public/assets/icons/' . $safeName . '.svg';
        if (!is_file($file)) {
            return '';
        }

        $svg = (string) file_get_contents($file);
        $svg = preg_replace('/<!--.*?-->/s', '', $svg) ?? $svg;
        $svg = preg_replace('/width="[^"]*"/', 'width="' . $size . '"', $svg, 1) ?? $svg;
        $svg = preg_replace('/height="[^"]*"/', 'height="' . $size . '"', $svg, 1) ?? $svg;

        if (!str_contains($svg, 'aria-hidden')) {
            $svg = preg_replace('/<svg\b/', '<svg aria-hidden="true" focusable="false"', $svg, 1) ?? $svg;
        }

        return $svg;
    }
}
