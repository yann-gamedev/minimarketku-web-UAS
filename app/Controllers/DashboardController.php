<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Repositories\DashboardRepository;

/**
 * Dashboard: ringkasan toko hari ini, stok perlu perhatian, terlaris, dan transaksi terakhir.
 */
final class DashboardController
{
    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        $isAdmin = Auth::role() === 'admin';
        $repo = new DashboardRepository();

        View::render('dashboard/index', [
            'title' => 'Dashboard',
            'isAdmin' => $isAdmin,
            'ringkasan' => $repo->ringkasanHariIni($isAdmin),
            'stokMenipis' => $repo->produkPerluPerhatian(STOK_MENIPIS),
            'terlaris' => $repo->terlaris30Hari(),
            'transaksiTerakhir' => $repo->transaksiTerakhir(),
            'ambang' => STOK_MENIPIS,
        ], 'app');
    }
}
