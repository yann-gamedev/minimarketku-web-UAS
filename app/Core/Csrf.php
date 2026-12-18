<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Token CSRF per sesi (32 byte acak) untuk semua permintaan POST.
 */
final class Csrf
{
    public static function token(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($sessionToken)
            && $sessionToken !== ''
            && is_string($token)
            && $token !== ''
            && hash_equals($sessionToken, $token);
    }

    public static function verifyRequest(Request $request): bool
    {
        $token = $request->input('csrf');
        if (is_string($token) && self::verify($token)) {
            return true;
        }

        return self::verify($request->header('X-CSRF-Token'));
    }

    public static function rotate(): void
    {
        unset($_SESSION['csrf_token']);
        self::token();
    }

    public static function reset(): void
    {
        unset($_SESSION['csrf_token']);
    }
}
