<?php
declare(strict_types=1);

use App\Core\Format;
use App\Core\View;

/** @var list<array<string, mixed>> $transaksi */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */
/** @var bool $isAdmin */
/** @var string $dari */
/** @var string $sampai */
/** @var string $sumber */
/** @var string $cari */
$adaFilter = $dari !== '' || $sampai !== '' || $sumber !== '' || $cari !== '';
$totalHalaman = $total === 0 ? 1 : (int) ceil($total / $perPage);
$barisAwal = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$barisAkhir = min($total, $page * $perPage);

$urlHalaman = static function (int $target) use ($dari, $sampai, $sumber, $cari): string {
    $params = array_filter(
        [
            'dari' => $dari,
            'sampai' => $sampai,
            'sumber' => $sumber,
            'cari' => $cari,
            'page' => $target > 1 ? (string) $target : '',
        ],
        static fn (string $value): bool => $value !== ''
    );

    return '/transaksi' . ($params === [] ? '' : '?' . http_build_query($params));
};
?>
<section aria-labelledby="transaksi-heading">
    <h2 class="sr-only" id="transaksi-heading">Riwayat transaksi</h2>

    <?php if (!$isAdmin): ?>
        <div class="alert alert-info page-note" role="status">
            <span class="alert-message">Anda hanya melihat transaksi milik Anda hari ini.</span>
        </div>
    <?php endif; ?>

    <div class="page-toolbar">
        <form method="get" action="/transaksi" class="filter-form transaksi-filter" role="search">
            <?php if ($isAdmin): ?>
                <div class="filter-field has-label filter-date">
                    <label for="filter-dari">Dari tanggal</label>
                    <input id="filter-dari" name="dari" type="date" value="<?= e($dari) ?>">
                </div>
                <div class="filter-field has-label filter-date">
                    <label for="filter-sampai">Sampai tanggal</label>
                    <input id="filter-sampai" name="sampai" type="date" value="<?= e($sampai) ?>">
                </div>
                <div class="filter-field has-label">
                    <label for="filter-sumber">Sumber</label>
                    <select id="filter-sumber" name="sumber">
                        <option value="">Semua sumber</option>
                        <option value="WEB"<?= $sumber === 'WEB' ? ' selected' : '' ?>>WEB</option>
                        <option value="BOT"<?= $sumber === 'BOT' ? ' selected' : '' ?>>BOT</option>
                        <option value="DATASET"<?= $sumber === 'DATASET' ? ' selected' : '' ?>>DATASET</option>
                    </select>
                </div>
            <?php endif; ?>

            <div class="filter-field<?= $isAdmin ? ' has-label' : '' ?> filter-search transaksi-search">
                <label for="filter-cari"<?= $isAdmin ? '' : ' class="sr-only"' ?>>Cari ID atau pelanggan</label>
                <span class="input-icon" aria-hidden="true"><?= View::icon('search', 16) ?></span>
                <input id="filter-cari" name="cari" type="search" value="<?= e($cari) ?>"
                       placeholder="Cari ID atau pelanggan" maxlength="100" autocomplete="off">
            </div>

            <button type="submit" class="btn btn-secondary transaksi-filter-submit">Terapkan</button>
            <?php if ($adaFilter): ?>
                <a class="btn btn-ghost transaksi-filter-submit" href="/transaksi">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($transaksi === []): ?>
        <div class="table-card">
            <div class="empty-state">
                <?php if ($isAdmin && $adaFilter): ?>
                    <p>Tidak ada transaksi yang cocok dengan filter.</p>
                    <a class="btn btn-secondary" href="/transaksi">Reset filter</a>
                <?php elseif ($isAdmin): ?>
                    <p>Belum ada transaksi.</p>
                    <a class="btn btn-primary" href="/pos">Buka kasir</a>
                <?php else: ?>
                    <p>Belum ada transaksi hari ini.</p>
                    <a class="btn btn-primary" href="/pos">Buka kasir</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Sumber</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Kasir</th>
                            <th scope="col" class="num">Item</th>
                            <th scope="col" class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksi as $row): ?>
                            <?php
                            $idTrx = (string) $row['id_transaksi'];
                            $namaKasir = trim((string) ($row['nama_kasir'] ?? ''));
                            if ($namaKasir === '') {
                                $namaKasir = 'Bot Telegram';
                            }
                            ?>
                            <tr>
                                <td>
                                    <a class="mono" href="/transaksi/<?= e(rawurlencode($idTrx)) ?>"><?= e($idTrx) ?></a>
                                </td>
                                <td><?= e(Format::tanggalWaktu((string) $row['created_at'])) ?></td>
                                <td><?php View::partial('partials/badge-sumber', ['sumber' => (string) $row['sumber']]); ?></td>
                                <td><?= e((string) $row['nama_pelanggan']) ?></td>
                                <td><?= e($namaKasir) ?></td>
                                <td class="num"><?= e(Format::angka((int) $row['total_item'])) ?></td>
                                <td class="num"><?= e(Format::rupiah((int) $row['total_harga'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <nav class="pagination" aria-label="Halaman riwayat transaksi">
            <p class="pagination-info">
                Menampilkan <?= e((string) $barisAwal) ?>–<?= e((string) $barisAkhir) ?> dari <?= e(Format::angka($total)) ?>
            </p>
            <div class="pagination-actions">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e($urlHalaman($page - 1)) ?>">Sebelumnya</a>
                <?php else: ?>
                    <span class="btn btn-secondary btn-sm is-disabled" aria-disabled="true">Sebelumnya</span>
                <?php endif; ?>
                <?php if ($page < $totalHalaman): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e($urlHalaman($page + 1)) ?>">Berikutnya</a>
                <?php else: ?>
                    <span class="btn btn-secondary btn-sm is-disabled" aria-disabled="true">Berikutnya</span>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</section>
