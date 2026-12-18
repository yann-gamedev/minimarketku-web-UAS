<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Login, logout, dan ganti password pengguna sendiri.
 */
final class AuthController
{
    private const PESAN_SISTEM = 'Terjadi kesalahan sistem. Coba lagi atau hubungi admin.';

    /**
     * @param array<string, string> $params
     */
    public function login(Request $request, array $params = []): void
    {
        $error = null;
        $username = '';

        if ($request->method() === 'POST') {
            $username = trim(self::postString($request, 'username'));
            $password = self::postString($request, 'password');

            try {
                $result = Auth::attempt($username, $password, $request->ip());
            } catch (\Throwable $e) {
                Logger::exception($e, 'Login gagal diproses');
                $result = ['ok' => false, 'message' => self::PESAN_SISTEM];
            }

            if ($result['ok']) {
                $user = Auth::user();
                Flash::set('success', 'Selamat datang, ' . (string) ($user['nama_lengkap'] ?? '') . '.');
                Response::redirect('/');
            }

            $error = $result['message'];
        }

        View::render('auth/login', [
            'title' => 'Masuk',
            'error' => $error,
            'username' => $username,
        ], 'auth');
    }

    /**
     * @param array<string, string> $params
     */
    public function logout(Request $request, array $params = []): void
    {
        Auth::logout();
        Flash::set('success', 'Anda telah keluar.');
        Response::redirect('/login');
    }

    /**
     * @param array<string, string> $params
     */
    public function password(Request $request, array $params = []): void
    {
        $error = null;

        if ($request->method() === 'POST') {
            try {
                $result = Auth::changePassword(
                    (int) Auth::id(),
                    self::postString($request, 'password_lama'),
                    self::postString($request, 'password_baru'),
                    self::postString($request, 'password_konfirmasi')
                );
            } catch (\Throwable $e) {
                Logger::exception($e, 'Ganti password gagal diproses');
                $result = ['ok' => false, 'message' => self::PESAN_SISTEM];
            }

            if ($result['ok']) {
                Flash::set('success', $result['message']);
                Response::redirect('/');
            }

            $error = $result['message'];
        }

        View::render('auth/password', [
            'title' => 'Ganti Password',
            'error' => $error,
        ], 'app');
    }

    private static function postString(Request $request, string $key): string
    {
        $value = $request->post($key, '');

        return is_string($value) ? $value : '';
    }
}
