<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\TransaksiRepository;

/**
 * Riwayat, detail, struk, dan hapus transaksi.
 */
final class TransaksiController
{
    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        $isAdmin = Auth::role() === 'admin';
        $idKasir = $isAdmin ? null : Auth::id();

        $dari = '';
        $sampai = '';
        $sumber = '';
        if ($isAdmin) {
            $dari = self::validTanggal(trim((string) $request->query('dari', '')));
            $sampai = self::validTanggal(trim((string) $request->query('sampai', '')));
            if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
                [$dari, $sampai] = [$sampai, $dari];
            }

            $sumber = strtoupper(trim((string) $request->query('sumber', '')));
            if (!in_array($sumber, ['DATASET', 'BOT', 'WEB'], true)) {
                $sumber = '';
            }
        }

        $cari = trim((string) $request->query('cari', ''));
        if (mb_strlen($cari) > 100) {
            $cari = mb_substr($cari, 0, 100);
        }

        $page = max(1, (int) $request->query('page', 1));

        $repo = new TransaksiRepository();
        $hasil = $repo->findRiwayat([
            'id_kasir' => $idKasir,
            'dari' => $dari,
            'sampai' => $sampai,
            'sumber' => $sumber,
            'cari' => $cari,
            'page' => $page,
        ]);

        View::render('transaksi/index', [
            'title' => 'Transaksi',
            'transaksi' => $hasil['rows'],
            'total' => $hasil['total'],
            'page' => $hasil['page'],
            'perPage' => $hasil['perPage'],
            'isAdmin' => $isAdmin,
            'dari' => $dari,
            'sampai' => $sampai,
            'sumber' => $sumber,
            'cari' => $cari,
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function detail(Request $request, array $params = []): void
    {
        $id = (string) ($params['id'] ?? '');
        if (!self::idValid($id)) {
            (new ErrorController())->notFound($request);

            return;
        }

        $isAdmin = Auth::role() === 'admin';
        $repo = new TransaksiRepository();
        $transaksi = $repo->findById($id, $isAdmin ? null : Auth::id());

        if ($transaksi === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        View::render('transaksi/detail', [
            'title' => 'Detail Transaksi',
            'transaksi' => $transaksi,
            'items' => $repo->findItems($id),
            'isAdmin' => $isAdmin,
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function struk(Request $request, array $params = []): void
    {
        $id = (string) ($params['id'] ?? '');
        if (!self::idValid($id)) {
            (new ErrorController())->notFound($request);

            return;
        }

        $isAdmin = Auth::role() === 'admin';
        $repo = new TransaksiRepository();
        $transaksi = $repo->findById($id, $isAdmin ? null : Auth::id());

        if ($transaksi === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        View::render('transaksi/struk', [
            'title' => 'Struk ' . $id,
            'transaksi' => $transaksi,
            'items' => $repo->findItems($id),
        ], 'print');
    }

    /**
     * @param array<string, string> $params
     */
    public function hapus(Request $request, array $params = []): void
    {
        $id = (string) ($params['id'] ?? '');
        if (!self::idValid($id)) {
            (new ErrorController())->notFound($request);

            return;
        }

        $repo = new TransaksiRepository();
        if ($repo->findById($id, null) === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        $result = $repo->hapus($id);

        if ($result['ok']) {
            Flash::set('success', 'Transaksi ' . $id . ' dihapus, stok dikembalikan.');
            Response::redirect('/transaksi');
        }

        if (($result['reason'] ?? '') === 'ditolak') {
            $pesan = trim((string) ($result['message'] ?? ''));
            Flash::set('error', $pesan !== '' ? $pesan : 'Transaksi tidak dapat dihapus.');
            Response::redirect('/transaksi/' . rawurlencode($id));
        }

        (new ErrorController())->notFound($request);
    }

    private static function idValid(string $id): bool
    {
        return preg_match('/^T[0-9]+$/', $id) === 1;
    }

    private static function validTanggal(string $value): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1) {
            return '';
        }

        if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }

        return $value;
    }
}
