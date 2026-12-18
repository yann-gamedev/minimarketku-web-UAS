<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pesan sekali tampil yang disimpan di sesi.
 */
final class Flash
{
    public static function set(string $type, string $message): void
    {
        if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
            $_SESSION['flash'] = [];
        }

        $_SESSION['flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public static function pull(): array
    {
        $items = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        if (!is_array($items)) {
            return [];
        }

        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $result[] = [
                'type' => (string) ($item['type'] ?? 'info'),
                'message' => (string) ($item['message'] ?? ''),
            ];
        }

        return $result;
    }
}
