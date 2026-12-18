<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Format;

/** @var array<string, mixed> $produk */
/** @var array<string, string> $old */
/** @var array<string, string> $errors */
/** @var string|null $conflict */
$errHarga = $errors['harga'] ?? null;
$errStok = $errors['stok'] ?? null;
$errUmum = $errors['umum'] ?? null;
?>
<section class="card card-form" aria-labelledby="edit-heading">
    <h2 class="card-title" id="edit-heading">Edit Produk</h2>

    <div class="product-meta">
        <span class="mono"><?= e((string) $produk['kode_produk']) ?></span>
        <span class="product-meta-name"><?= e((string) $produk['nama_produk']) ?></span>
        <span>&middot; <?= e((string) $produk['kategori']) ?></span>
    </div>

    <?php if ($conflict !== null): ?>
        <div class="alert alert-error" role="alert">
            <span class="alert-message"><?= e($conflict) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($errUmum !== null): ?>
        <div class="alert alert-error" role="alert">
            <span class="alert-message"><?= e($errUmum) ?></span>
        </div>
    <?php endif; ?>

    <p class="form-note">Perubahan dicatat otomatis di log aktivitas.</p>

    <form method="post" action="/produk/<?= (int) $produk['id_produk'] ?>/edit" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="harga_awal" value="<?= e($old['harga_awal']) ?>">
        <input type="hidden" name="stok_awal" value="<?= e($old['stok_awal']) ?>">

        <div class="form-group">
            <label for="harga">
                Harga (Rp)
                <span class="field-hint">Saat ini: <?= e(Format::rupiah((int) $produk['harga'])) ?></span>
            </label>
            <input id="harga" name="harga" type="number" min="1" step="1" inputmode="numeric"
                   value="<?= e($old['harga']) ?>" required autofocus
                   autocomplete="off"<?= $errHarga !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-harga"' : '' ?>>
            <?php if ($errHarga !== null): ?>
                <p class="form-error" id="err-harga"><?= e($errHarga) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="stok">
                Stok
                <span class="field-hint">Saat ini: <?= e(Format::angka((int) $produk['stok'])) ?></span>
            </label>
            <input id="stok" name="stok" type="number" min="0" step="1" inputmode="numeric"
                   value="<?= e($old['stok']) ?>" required
                   autocomplete="off"<?= $errStok !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-stok"' : '' ?>>
            <?php if ($errStok !== null): ?>
                <p class="form-error" id="err-stok"><?= e($errStok) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            <a class="btn btn-secondary" href="/produk">Batal</a>
        </div>
    </form>
</section>
