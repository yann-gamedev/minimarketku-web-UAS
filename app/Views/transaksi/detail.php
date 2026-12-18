<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Format;
use App\Core\View;

/** @var array<string, mixed> $transaksi */
/** @var list<array<string, mixed>> $items */
/** @var bool $isAdmin */
$idTrx = (string) $transaksi['id_transaksi'];
$sumber = (string) $transaksi['sumber'];
$namaKasir = trim((string) ($transaksi['nama_kasir'] ?? ''));
if ($namaKasir === '') {
    $namaKasir = 'Bot Telegram';
}
$jumlahProduk = count(array_unique(array_map(
    static fn (array $item): int => (int) $item['id_produk'],
    $items
)));
$bolehHapus = $isAdmin && $sumber !== 'DATASET';
?>
<section aria-labelledby="detail-heading">
    <h2 class="sr-only" id="detail-heading">Detail transaksi <?= e($idTrx) ?></h2>

    <div class="page-toolbar">
        <a class="btn btn-secondary btn-sm" href="/transaksi">Kembali ke riwayat</a>
        <div class="row-actions">
            <a class="btn btn-secondary" href="/transaksi/<?= e(rawurlencode($idTrx)) ?>/struk">
                <?= View::icon('receipt-text', 16) ?>
                <span>Cetak Struk</span>
            </a>
            <?php if ($bolehHapus): ?>
                <button type="button" class="btn btn-danger" data-hapus-transaksi>
                    <?= View::icon('trash-2', 16) ?>
                    <span>Hapus</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card detail-card">
        <h2 class="card-title">Transaksi <span class="mono"><?= e($idTrx) ?></span></h2>
        <dl class="meta-grid">
            <div>
                <dt>Tanggal</dt>
                <dd><?= e(Format::tanggalWaktu((string) $transaksi['created_at'])) ?></dd>
            </div>
            <div>
                <dt>Pelanggan</dt>
                <dd><?= e((string) $transaksi['nama_pelanggan']) ?></dd>
            </div>
            <div>
                <dt>Kasir</dt>
                <dd><?= e($namaKasir) ?></dd>
            </div>
            <div>
                <dt>Sumber</dt>
                <dd><?php View::partial('partials/badge-sumber', ['sumber' => $sumber]); ?></dd>
            </div>
        </dl>
    </div>

    <div class="table-card detail-items">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Produk</th>
                        <th scope="col" class="num">Qty</th>
                        <th scope="col" class="num">Harga satuan</th>
                        <th scope="col" class="num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $qty = (int) $item['qty'];
                        $subtotal = (int) $item['subtotal'];
                        $hargaSatuan = $qty > 0 ? intdiv($subtotal, $qty) : 0;
                        ?>
                        <tr>
                            <td>
                                <span class="detail-product">
                                    <span class="mono"><?= e((string) $item['kode_produk']) ?></span>
                                    <span><?= e((string) $item['nama_produk']) ?></span>
                                </span>
                            </td>
                            <td class="num"><?= e(Format::angka($qty)) ?></td>
                            <td class="num"><?= e(Format::rupiah($hargaSatuan)) ?></td>
                            <td class="num"><?= e(Format::rupiah($subtotal)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3">Total (<?= e(Format::angka((int) $transaksi['total_item'])) ?> item)</td>
                        <td class="num"><?= e(Format::rupiah((int) $transaksi['total_harga'])) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <?php if ($isAdmin && $sumber === 'DATASET'): ?>
        <p class="detail-note">Data historis, tidak bisa dihapus.</p>
    <?php endif; ?>
</section>

<?php if ($bolehHapus): ?>
    <dialog id="dialog-hapus-transaksi" class="modal" aria-labelledby="dialog-hapus-transaksi-judul">
        <form method="post" action="/transaksi/<?= e(rawurlencode($idTrx)) ?>/hapus" class="modal-body">
            <?= Csrf::field() ?>
            <h2 class="modal-title" id="dialog-hapus-transaksi-judul">Hapus transaksi <?= e($idTrx) ?>?</h2>
            <p class="modal-text">Stok <?= e((string) $jumlahProduk) ?> produk akan dikembalikan.</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger-solid">Hapus</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>
