<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;

/**
 * Halaman log aktivitas (konten lengkap ditambahkan pada Fase 4).
 */
final class LogController
{
    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        View::render('log/index', [
            'title' => 'Log Aktivitas',
        ], 'app');
    }
}
