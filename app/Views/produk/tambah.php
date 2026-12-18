<?php
declare(strict_types=1);

use App\Core\Csrf;

/** @var array<string, string> $old */
/** @var array<string, string> $errors */
$errNama = $errors['nama_produk'] ?? null;
$errKategori = $errors['kategori'] ?? null;
$errHarga = $errors['harga'] ?? null;
$errStok = $errors['stok'] ?? null;
?>
<section class="card card-form" aria-labelledby="tambah-heading">
    <h2 class="card-title" id="tambah-heading">Tambah Produk</h2>
    <p class="text-muted">Kode produk dibuat otomatis dengan format PRD-NN.</p>

    <form method="post" action="/produk/tambah" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="nama_produk">Nama produk</label>
            <input id="nama_produk" name="nama_produk" type="text"
                   value="<?= e($old['nama_produk']) ?>" maxlength="100" required autofocus
                   autocomplete="off"<?= $errNama !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-nama_produk"' : '' ?>>
            <?php if ($errNama !== null): ?>
                <p class="form-error" id="err-nama_produk"><?= e($errNama) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="kategori">Kategori</label>
            <input id="kategori" name="kategori" type="text"
                   value="<?= e($old['kategori']) ?>" maxlength="50" required
                   autocomplete="off"<?= $errKategori !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-kategori"' : '' ?>>
            <?php if ($errKategori !== null): ?>
                <p class="form-error" id="err-kategori"><?= e($errKategori) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="harga">Harga (Rp)</label>
            <input id="harga" name="harga" type="number" min="1" step="1" inputmode="numeric"
                   value="<?= e($old['harga']) ?>" required
                   autocomplete="off"<?= $errHarga !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-harga"' : '' ?>>
            <?php if ($errHarga !== null): ?>
                <p class="form-error" id="err-harga"><?= e($errHarga) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="stok">Stok awal</label>
            <input id="stok" name="stok" type="number" min="0" step="1" inputmode="numeric"
                   value="<?= e($old['stok']) ?>" required
                   autocomplete="off"<?= $errStok !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-stok"' : '' ?>>
            <?php if ($errStok !== null): ?>
                <p class="form-error" id="err-stok"><?= e($errStok) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan produk</button>
            <a class="btn btn-secondary" href="/produk">Batal</a>
        </div>
    </form>
</section>
