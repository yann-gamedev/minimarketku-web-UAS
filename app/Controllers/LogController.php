<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Repositories\LogRepository;

/**
 * Log aktivitas trigger (admin, baca saja).
 */
final class LogController
{
    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        $jenisRaw = $request->query('jenis', '');
        $jenis = is_string($jenisRaw) ? trim($jenisRaw) : '';
        if (!in_array($jenis, LogRepository::JENIS_TRIGGER, true)) {
            $jenis = '';
        }

        $pageRaw = $request->query('page', 1);
        $page = is_string($pageRaw) || is_int($pageRaw) ? max(1, (int) $pageRaw) : 1;

        $repo = new LogRepository();
        $hasil = $repo->findPaginated($jenis, $page);

        View::render('log/index', [
            'title' => 'Log Aktivitas',
            'logs' => $hasil['rows'],
            'total' => $hasil['total'],
            'page' => $hasil['page'],
            'perPage' => $hasil['perPage'],
            'jenis' => $jenis,
            'jenisList' => LogRepository::JENIS_TRIGGER,
        ], 'app');
    }
}
