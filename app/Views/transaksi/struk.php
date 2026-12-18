<?php
declare(strict_types=1);

use App\Core\Format;

/** @var array<string, mixed> $transaksi */
/** @var list<array<string, mixed>> $items */
$idTrx = (string) $transaksi['id_transaksi'];
$namaKasir = trim((string) ($transaksi['nama_kasir'] ?? ''));
if ($namaKasir === '') {
    $namaKasir = 'Bot Telegram';
}
?>
<div class="struk-actions">
    <a class="btn btn-secondary btn-sm" href="/transaksi/<?= e(rawurlencode($idTrx)) ?>">Kembali</a>
    <button type="button" class="btn btn-primary btn-sm" data-print>Cetak</button>
</div>

<article class="struk-page" aria-label="Struk transaksi <?= e($idTrx) ?>">
    <h1 class="struk-shop">MinimarketKu</h1>
    <div class="struk-row">
        <span>ID</span>
        <span><?= e($idTrx) ?></span>
    </div>
    <div class="struk-row">
        <span>Waktu</span>
        <span><?= e(Format::tanggalWaktu((string) $transaksi['created_at'])) ?></span>
    </div>
    <div class="struk-row">
        <span>Kasir</span>
        <span><?= e($namaKasir) ?></span>
    </div>
    <div class="struk-row">
        <span>Pelanggan</span>
        <span><?= e((string) $transaksi['nama_pelanggan']) ?></span>
    </div>

    <div class="struk-sep" role="presentation"></div>

    <?php foreach ($items as $item): ?>
        <?php
        $qty = (int) $item['qty'];
        $subtotal = (int) $item['subtotal'];
        $hargaSatuan = $qty > 0 ? intdiv($subtotal, $qty) : 0;
        ?>
        <div class="struk-item">
            <div class="struk-item-name"><?= e((string) $item['nama_produk']) ?></div>
            <div class="struk-row">
                <span><?= e((string) $qty) ?> x <?= e(Format::rupiah($hargaSatuan)) ?></span>
                <span><?= e(Format::rupiah($subtotal)) ?></span>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="struk-sep" role="presentation"></div>

    <div class="struk-row struk-total">
        <span>Total (<?= e((string) (int) $transaksi['total_item']) ?> item)</span>
        <span><?= e(Format::rupiah((int) $transaksi['total_harga'])) ?></span>
    </div>

    <p class="struk-thanks">Terima kasih</p>
</article>
