<?php
declare(strict_types=1);

use App\Core\Format;
use App\Core\View;

/** @var bool $isAdmin */
/** @var array{jumlah_trx: int, item: int, omzet: int|null} $ringkasan */
/** @var list<array<string, mixed>> $stokMenipis */
/** @var list<array<string, mixed>> $terlaris */
/** @var list<array<string, mixed>> $transaksiTerakhir */
/** @var int $ambang */
?>
<section aria-labelledby="dashboard-heading">
    <h2 class="sr-only" id="dashboard-heading">Ringkasan toko hari ini</h2>

    <dl class="stat-grid">
        <div class="stat-card">
            <dt class="stat-label">Transaksi hari ini</dt>
            <dd class="stat-value"><?= e(Format::angka((int) $ringkasan['jumlah_trx'])) ?></dd>
        </div>
        <div class="stat-card">
            <dt class="stat-label">Item terjual hari ini</dt>
            <dd class="stat-value"><?= e(Format::angka((int) $ringkasan['item'])) ?></dd>
        </div>
        <?php if ($isAdmin): ?>
            <div class="stat-card">
                <dt class="stat-label">Omzet hari ini</dt>
                <dd class="stat-value"><?= e(Format::rupiah((int) ($ringkasan['omzet'] ?? 0))) ?></dd>
            </div>
        <?php endif; ?>
    </dl>

    <div class="dashboard-grid">
        <section class="card dashboard-panel" aria-labelledby="stok-heading">
            <h2 class="card-title" id="stok-heading">Stok perlu perhatian</h2>
            <p class="card-subtitle">Stok <?= e((string) $ambang) ?> unit atau kurang</p>

            <?php if ($stokMenipis === []): ?>
                <p class="empty-note">Semua produk stoknya aman.</p>
            <?php else: ?>
                <ul class="stock-list">
                    <?php foreach ($stokMenipis as $item): ?>
                        <li class="stock-row">
                            <span class="stock-product">
                                <span class="mono"><?= e((string) $item['kode_produk']) ?></span>
                                <span><?= e((string) $item['nama_produk']) ?></span>
                            </span>
                            <span class="stock-status">
                                <?php View::partial('partials/badge-stok', ['stok' => (int) $item['stok']]); ?>
                                <span class="stock-count"><?= e(Format::angka((int) $item['stok'])) ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="card dashboard-panel" aria-labelledby="terlaris-heading">
            <h2 class="card-title" id="terlaris-heading">Terlaris 30 hari</h2>
            <p class="card-subtitle">Berdasarkan jumlah item terjual</p>

            <?php if ($terlaris === []): ?>
                <p class="empty-note">Belum ada penjualan dalam 30 hari terakhir.</p>
            <?php else: ?>
                <ol class="top-list">
                    <?php foreach ($terlaris as $index => $item): ?>
                        <li class="top-row">
                            <span class="top-rank"><?= e((string) ($index + 1)) ?></span>
                            <span class="top-name"><?= e((string) $item['nama_produk']) ?></span>
                            <span class="top-qty"><?= e(Format::angka((int) $item['qty'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <section class="card dashboard-panel dashboard-recent" aria-labelledby="terakhir-heading">
        <h2 class="card-title" id="terakhir-heading">Transaksi terakhir</h2>

        <?php if ($transaksiTerakhir === []): ?>
            <div class="empty-state">
                <p>Belum ada transaksi.</p>
                <a class="btn btn-primary" href="/pos">Buka kasir</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Sumber</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col" class="num">Item</th>
                            <th scope="col" class="num">Total</th>
                            <th scope="col">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksiTerakhir as $row): ?>
                            <?php $idTrx = (string) $row['id_transaksi']; ?>
                            <tr>
                                <td>
                                    <a class="mono" href="/transaksi/<?= e(rawurlencode($idTrx)) ?>"><?= e($idTrx) ?></a>
                                </td>
                                <td><?php View::partial('partials/badge-sumber', ['sumber' => (string) $row['sumber']]); ?></td>
                                <td><?= e((string) $row['nama_pelanggan']) ?></td>
                                <td class="num"><?= e(Format::angka((int) $row['total_item'])) ?></td>
                                <td class="num"><?= e(Format::rupiah((int) $row['total_harga'])) ?></td>
                                <td class="nowrap"><?= e(Format::tanggalWaktu((string) $row['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
