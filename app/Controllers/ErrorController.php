<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;

/**
 * Halaman kesalahan 403 dan 404.
 */
final class ErrorController
{
    /**
     * @param array<string, string> $params
     */
    public function forbidden(Request $request, array $params = []): void
    {
        $this->renderError(403, 'Akses ditolak', 'Anda tidak memiliki izin untuk membuka halaman ini.');
    }

    /**
     * @param array<string, string> $params
     */
    public function csrfFailed(Request $request, array $params = []): void
    {
        $this->renderError(
            403,
            'Permintaan tidak valid',
            'Token keamanan tidak valid atau sesi telah berakhir. Muat ulang halaman lalu coba lagi.'
        );
    }

    /**
     * @param array<string, string> $params
     */
    public function notFound(Request $request, array $params = []): void
    {
        $this->renderError(404, 'Halaman tidak ditemukan', 'Halaman yang Anda cari tidak tersedia.');
    }

    private function renderError(int $status, string $heading, string $message): void
    {
        if (!headers_sent()) {
            http_response_code($status);
        }

        View::render('errors/error', [
            'title' => $heading,
            'status' => $status,
            'heading' => $heading,
            'message' => $message,
        ], 'auth');
    }
}
