<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Format;
use App\Core\View;

/** @var list<array<string, mixed>> $produk */
/** @var list<string> $kategoriList */
/** @var string $cari */
/** @var string $kategori */
$isAdmin = Auth::role() === 'admin';
$adaFilter = $cari !== '' || $kategori !== '';
?>
<section aria-labelledby="produk-heading">
    <h2 class="sr-only" id="produk-heading">Katalog produk</h2>

    <div class="page-toolbar">
        <form method="get" action="/produk" class="filter-form" role="search">
            <div class="filter-field filter-search">
                <label class="sr-only" for="q">Cari kode atau nama produk</label>
                <span class="input-icon" aria-hidden="true"><?= View::icon('search', 16) ?></span>
                <input id="q" name="q" type="search" value="<?= e($cari) ?>" placeholder="Cari kode/nama" maxlength="100" autocomplete="off">
            </div>
            <div class="filter-field">
                <label class="sr-only" for="kategori">Filter kategori</label>
                <select id="kategori" name="kategori" data-auto-submit>
                    <option value="">Semua kategori</option>
                    <?php foreach ($kategoriList as $item): ?>
                        <option value="<?= e($item) ?>"<?= $item === $kategori ? ' selected' : '' ?>><?= e($item) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="sr-only">Cari</button>
            <?php if ($adaFilter): ?>
                <a class="btn btn-ghost" href="/produk">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($isAdmin): ?>
            <a class="btn btn-primary" href="/produk/tambah">
                <?= View::icon('plus', 16) ?>
                <span>Tambah produk</span>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($produk === []): ?>
        <div class="table-card">
            <div class="empty-state">
                <p><?= $adaFilter ? 'Tidak ada produk yang cocok dengan pencarian.' : 'Belum ada produk.' ?></p>
                <?php if ($adaFilter): ?>
                    <a class="btn btn-secondary" href="/produk">Reset filter</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Kategori</th>
                            <th scope="col" class="num">Harga</th>
                            <th scope="col" class="num">Stok</th>
                            <th scope="col">Status</th>
                            <?php if ($isAdmin): ?>
                                <th scope="col" class="num"><span class="sr-only">Aksi</span></th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produk as $item): ?>
                            <?php $id = (int) $item['id_produk']; ?>
                            <tr>
                                <td class="mono"><?= e((string) $item['kode_produk']) ?></td>
                                <td><?= e((string) $item['nama_produk']) ?></td>
                                <td><?= e((string) $item['kategori']) ?></td>
                                <td class="num"><?= e(Format::rupiah((int) $item['harga'])) ?></td>
                                <td class="num"><?= e(Format::angka((int) $item['stok'])) ?></td>
                                <td><?php View::partial('partials/badge-stok', ['stok' => (int) $item['stok']]); ?></td>
                                <?php if ($isAdmin): ?>
                                    <td>
                                        <div class="row-actions">
                                            <a class="btn btn-secondary btn-sm" href="/produk/<?= $id ?>/edit">
                                                <?= View::icon('pencil', 14) ?>
                                                <span>Edit</span>
                                            </a>
                                            <button type="button" class="btn btn-danger btn-sm"
                                                    data-hapus-produk
                                                    data-id="<?= $id ?>"
                                                    data-nama="<?= e((string) $item['nama_produk']) ?>">
                                                <?= View::icon('trash-2', 14) ?>
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if ($isAdmin): ?>
    <dialog id="dialog-hapus-produk" class="modal" aria-labelledby="dialog-hapus-judul">
        <form method="post" action="" id="form-hapus-produk" class="modal-body">
            <?= Csrf::field() ?>
            <h2 class="modal-title" id="dialog-hapus-judul">Hapus produk?</h2>
            <p class="modal-text">Produk akan dihapus dari katalog. Produk yang sudah pernah terjual tidak bisa dihapus.</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger-solid">Hapus</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>
