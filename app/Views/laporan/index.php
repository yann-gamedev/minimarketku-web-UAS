<?php
declare(strict_types=1);

use App\Core\Format;

/** @var string $jenis */
/** @var string $dari */
/** @var string $sampai */
/** @var string $sumber */
/** @var string|null $filterError */
/** @var list<array<string, mixed>> $rows */
/** @var array<string, int> $totals */
/** @var string $csvUrl */
$queryFilter = array_filter(
    [
        'dari' => $dari,
        'sampai' => $sampai,
        'sumber' => $sumber,
    ],
    static fn (string $value): bool => $value !== ''
);
$urlJenis = static fn (string $target): string => '/laporan/' . $target
    . ($queryFilter === [] ? '' : '?' . http_build_query($queryFilter));
$sumberLabel = $sumber === '' ? 'Semua sumber' : $sumber;
?>
<section aria-labelledby="laporan-heading">
    <h2 class="sr-only" id="laporan-heading">Laporan penjualan</h2>

    <nav class="report-tabs" aria-label="Jenis laporan">
        <a class="report-tab<?= $jenis === 'harian' ? ' is-active' : '' ?>"
           href="<?= e($urlJenis('harian')) ?>"<?= $jenis === 'harian' ? ' aria-current="page"' : '' ?>>Laporan harian</a>
        <a class="report-tab<?= $jenis === 'produk' ? ' is-active' : '' ?>"
           href="<?= e($urlJenis('produk')) ?>"<?= $jenis === 'produk' ? ' aria-current="page"' : '' ?>>Laporan per produk</a>
    </nav>

    <?php if ($filterError !== null): ?>
        <div class="alert alert-warning page-note" role="status">
            <span class="alert-message"><?= e($filterError) ?></span>
        </div>
    <?php endif; ?>

    <div class="page-toolbar">
        <form method="get" action="/laporan/<?= e($jenis) ?>" class="filter-form laporan-filter">
            <div class="filter-field has-label">
                <label for="filter-dari">Dari tanggal</label>
                <input id="filter-dari" name="dari" type="date" value="<?= e($dari) ?>" required>
            </div>
            <div class="filter-field has-label">
                <label for="filter-sampai">Sampai tanggal</label>
                <input id="filter-sampai" name="sampai" type="date" value="<?= e($sampai) ?>" required>
            </div>
            <div class="filter-field has-label">
                <label for="filter-sumber">Sumber</label>
                <select id="filter-sumber" name="sumber">
                    <option value="">Semua sumber</option>
                    <option value="BOT"<?= $sumber === 'BOT' ? ' selected' : '' ?>>BOT</option>
                    <option value="WEB"<?= $sumber === 'WEB' ? ' selected' : '' ?>>WEB</option>
                    <option value="DATASET"<?= $sumber === 'DATASET' ? ' selected' : '' ?>>DATASET</option>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Terapkan</button>
            <a class="btn btn-ghost" href="/laporan/<?= e($jenis) ?>">Reset</a>
        </form>

        <a class="btn btn-secondary" href="<?= e($csvUrl) ?>">Unduh CSV</a>
    </div>

    <p class="report-meta">
        Periode <?= e(Format::tanggal($dari)) ?> sampai <?= e(Format::tanggal($sampai)) ?>, <?= e($sumberLabel) ?>.
    </p>

    <?php if ($rows === []): ?>
        <div class="table-card">
            <div class="empty-state">
                <p>Belum ada transaksi pada rentang tanggal ini.</p>
            </div>
        </div>
    <?php elseif ($jenis === 'harian'): ?>
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col" class="num">Jumlah transaksi</th>
                            <th scope="col" class="num">Item terjual</th>
                            <th scope="col" class="num">Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= e(Format::tanggal((string) $row['tanggal'])) ?></td>
                                <td class="num"><?= e(Format::angka((int) $row['jumlah_trx'])) ?></td>
                                <td class="num"><?= e(Format::angka((int) $row['item'])) ?></td>
                                <td class="num"><?= e(Format::rupiah((int) $row['omzet'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="num"><?= e(Format::angka((int) $totals['jumlah_trx'])) ?></td>
                            <td class="num"><?= e(Format::angka((int) $totals['item'])) ?></td>
                            <td class="num"><?= e(Format::rupiah((int) $totals['omzet'])) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Nama produk</th>
                            <th scope="col" class="num">Qty terjual</th>
                            <th scope="col" class="num">Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="mono"><?= e((string) $row['kode_produk']) ?></td>
                                <td><?= e((string) $row['nama_produk']) ?></td>
                                <td class="num"><?= e(Format::angka((int) $row['qty'])) ?></td>
                                <td class="num"><?= e(Format::rupiah((int) $row['omzet'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">Total</td>
                            <td class="num"><?= e(Format::angka((int) $totals['qty'])) ?></td>
                            <td class="num"><?= e(Format::rupiah((int) $totals['omzet'])) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
