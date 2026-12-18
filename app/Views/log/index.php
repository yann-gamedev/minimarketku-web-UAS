<?php
declare(strict_types=1);

use App\Core\Format;
use App\Core\View;

/** @var list<array<string, mixed>> $logs */
/** @var list<string> $jenisList */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */
/** @var string $jenis */
$totalHalaman = $total === 0 ? 1 : (int) ceil($total / $perPage);
$barisAwal = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$barisAkhir = min($total, $page * $perPage);

$urlHalaman = static function (int $target) use ($jenis): string {
    $params = array_filter(
        [
            'jenis' => $jenis,
            'page' => $target > 1 ? (string) $target : '',
        ],
        static fn (string $value): bool => $value !== ''
    );

    return '/log' . ($params === [] ? '' : '?' . http_build_query($params));
};
?>
<section aria-labelledby="log-heading">
    <h2 class="sr-only" id="log-heading">Log aktivitas trigger</h2>

    <div class="page-toolbar">
        <form method="get" action="/log" class="filter-form log-filter">
            <div class="filter-field has-label">
                <label for="filter-jenis">Jenis trigger</label>
                <select id="filter-jenis" name="jenis" data-auto-submit>
                    <option value="">Semua jenis trigger</option>
                    <?php foreach ($jenisList as $item): ?>
                        <option value="<?= e($item) ?>"<?= $item === $jenis ? ' selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Terapkan</button>
            <?php if ($jenis !== ''): ?>
                <a class="btn btn-ghost" href="/log">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($logs === []): ?>
        <div class="table-card">
            <div class="empty-state">
                <?php if ($jenis !== ''): ?>
                    <p>Tidak ada log untuk jenis trigger ini.</p>
                    <a class="btn btn-secondary" href="/log">Reset filter</a>
                <?php else: ?>
                    <p>Belum ada log aktivitas.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table data-table-compact">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Jenis trigger</th>
                            <th scope="col">Aksi</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $row): ?>
                            <tr>
                                <td class="log-waktu"><?= e(Format::tanggalWaktu((string) $row['waktu'])) ?></td>
                                <td>
                                    <?php View::partial('partials/badge-jenis-trigger', ['jenis' => (string) $row['jenis_trigger']]); ?>
                                </td>
                                <td class="log-aksi mono"><?= e((string) $row['aksi']) ?></td>
                                <td class="log-keterangan"><?= e((string) $row['keterangan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <nav class="pagination" aria-label="Halaman log aktivitas">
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
