<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;

/**
 * Halaman dashboard (konten lengkap ditambahkan pada Fase 4).
 */
final class DashboardController
{
    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        View::render('dashboard/index', [
            'title' => 'Dashboard',
        ], 'app');
    }
}
