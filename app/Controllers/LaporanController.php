<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Repositories\LaporanRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Laporan penjualan (admin): harian, per produk, dan ekspor CSV.
 */
final class LaporanController
{
    /** @var list<string> */
    private const SUMBER = ['BOT', 'WEB', 'DATASET'];

    /** @var list<string> */
    private const JENIS = ['harian', 'produk'];

    private const HARI_DEFAULT = 30;

    /**
     * @param array<string, string> $params
     */
    public function harian(Request $request, array $params = []): void
    {
        $this->tampilkan($request, 'harian');
    }

    /**
     * @param array<string, string> $params
     */
    public function produk(Request $request, array $params = []): void
    {
        $this->tampilkan($request, 'produk');
    }

    /**
     * @param array<string, string> $params
     */
    public function csv(Request $request, array $params = []): void
    {
        $jenis = (string) ($params['jenis'] ?? '');
        if (!in_array($jenis, self::JENIS, true)) {
            (new ErrorController())->notFound($request);

            return;
        }

        $filter = $this->ambilFilter($request);
        $repo = new LaporanRepository();

        if ($jenis === 'harian') {
            $rows = $repo->harian($filter['dari'], $filter['sampai'], $filter['sumber']);
            $totals = self::totalHarian($rows);
        } else {
            $rows = $repo->produk($filter['dari'], $filter['sampai'], $filter['sumber']);
            $totals = self::totalProduk($rows);
        }

        $filename = 'laporan-' . $jenis . '-' . $filter['dari'] . '_' . $filter['sampai'] . '.csv';

        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
        }

        $out = fopen('php://output', 'w');
        if ($out === false) {
            throw new \RuntimeException('Tidak dapat menulis CSV.');
        }

        // BOM UTF-8 agar Excel membaca karakter Indonesia dengan benar.
        fwrite($out, "\xEF\xBB\xBF");

        if ($jenis === 'harian') {
            fputcsv($out, ['Tanggal', 'Jumlah Transaksi', 'Item Terjual', 'Omzet'], ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, [
                    self::selAman((string) $row['tanggal']),
                    (int) $row['jumlah_trx'],
                    (int) $row['item'],
                    (int) $row['omzet'],
                ], ';', '"', '');
            }
            fputcsv($out, ['TOTAL', $totals['jumlah_trx'], $totals['item'], $totals['omzet']], ';', '"', '');
        } else {
            fputcsv($out, ['Kode Produk', 'Nama Produk', 'Qty Terjual', 'Omzet'], ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, [
                    self::selAman((string) $row['kode_produk']),
                    self::selAman((string) $row['nama_produk']),
                    (int) $row['qty'],
                    (int) $row['omzet'],
                ], ';', '"', '');
            }
            fputcsv($out, ['TOTAL', '', $totals['qty'], $totals['omzet']], ';', '"', '');
        }

        fclose($out);
        exit;
    }

    private function tampilkan(Request $request, string $jenis): void
    {
        $filter = $this->ambilFilter($request);
        $repo = new LaporanRepository();

        if ($jenis === 'harian') {
            $rows = $repo->harian($filter['dari'], $filter['sampai'], $filter['sumber']);
            $totals = self::totalHarian($rows);
            $title = 'Laporan Harian';
        } else {
            $rows = $repo->produk($filter['dari'], $filter['sampai'], $filter['sumber']);
            $totals = self::totalProduk($rows);
            $title = 'Laporan per Produk';
        }

        $query = http_build_query([
            'dari' => $filter['dari'],
            'sampai' => $filter['sampai'],
            'sumber' => $filter['sumber'],
        ]);
        $csvUrl = '/laporan/' . $jenis . '/csv?' . $query;

        View::render('laporan/index', [
            'title' => $title,
            'jenis' => $jenis,
            'dari' => $filter['dari'],
            'sampai' => $filter['sampai'],
            'sumber' => $filter['sumber'],
            'filterError' => $filter['error'],
            'rows' => $rows,
            'totals' => $totals,
            'csvUrl' => $csvUrl,
        ], 'app');
    }

    /**
     * Rentang bawaan 30 hari terakhir; input tidak valid kembali ke bawaan.
     *
     * @return array{dari: string, sampai: string, sumber: string, error: string|null}
     */
    private function ambilFilter(Request $request): array
    {
        $today = new DateTimeImmutable('today', new DateTimeZone(APP_TIMEZONE));
        $defaultSampai = $today->format('Y-m-d');
        $defaultDari = $today->modify('-' . (self::HARI_DEFAULT - 1) . ' days')->format('Y-m-d');

        $dariRaw = $request->query('dari', '');
        $sampaiRaw = $request->query('sampai', '');
        $sumberRaw = $request->query('sumber', '');

        $dariRaw = is_string($dariRaw) ? trim($dariRaw) : '';
        $sampaiRaw = is_string($sampaiRaw) ? trim($sampaiRaw) : '';
        $sumberRaw = is_string($sumberRaw) ? trim($sumberRaw) : '';

        $sumber = in_array($sumberRaw, self::SUMBER, true) ? $sumberRaw : '';
        $dari = $defaultDari;
        $sampai = $defaultSampai;
        $error = null;

        if ($dariRaw !== '' || $sampaiRaw !== '') {
            if (!self::tanggalValid($dariRaw) || !self::tanggalValid($sampaiRaw)) {
                $error = 'Rentang tanggal tidak valid. Menampilkan 30 hari terakhir.';
            } elseif ($dariRaw > $sampaiRaw) {
                $error = 'Tanggal "Dari" harus lebih awal atau sama dengan tanggal "Sampai". Menampilkan 30 hari terakhir.';
            } else {
                $dari = $dariRaw;
                $sampai = $sampaiRaw;
            }
        }

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'sumber' => $sumber,
            'error' => $error,
        ];
    }

    private static function tanggalValid(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        return checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
    }

    /**
     * Cegah CSV injection: sel teks berawalan =, +, -, @ diberi awalan kutip.
     */
    private static function selAman(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{jumlah_trx: int, item: int, omzet: int}
     */
    private static function totalHarian(array $rows): array
    {
        $total = ['jumlah_trx' => 0, 'item' => 0, 'omzet' => 0];

        foreach ($rows as $row) {
            $total['jumlah_trx'] += (int) $row['jumlah_trx'];
            $total['item'] += (int) $row['item'];
            $total['omzet'] += (int) $row['omzet'];
        }

        return $total;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array{qty: int, omzet: int}
     */
    private static function totalProduk(array $rows): array
    {
        $total = ['qty' => 0, 'omzet' => 0];

        foreach ($rows as $row) {
            $total['qty'] += (int) $row['qty'];
            $total['omzet'] += (int) $row['omzet'];
        }

        return $total;
    }
}
