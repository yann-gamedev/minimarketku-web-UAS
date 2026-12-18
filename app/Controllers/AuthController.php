<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

/**
 * Login, logout, dan ganti password pengguna sendiri.
 */
final class AuthController
{
    /**
     * @param array<string, string> $params
     */
    public function login(Request $request, array $params = []): void
    {
        $error = null;
        $username = '';

        if ($request->method() === 'POST') {
            $username = trim((string) $request->post('username', ''));
            $password = (string) $request->post('password', '');

            $result = Auth::attempt($username, $password, $request->ip());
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
            $result = Auth::changePassword(
                (int) Auth::id(),
                (string) $request->post('password_lama', ''),
                (string) $request->post('password_baru', ''),
                (string) $request->post('password_konfirmasi', '')
            );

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
}
