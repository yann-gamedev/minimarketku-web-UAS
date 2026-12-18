<?php
declare(strict_types=1);

use App\Core\Csrf;

/** @var array<string, string> $old */
/** @var array<string, string> $errors */
$errUsername = $errors['username'] ?? null;
$errNama = $errors['nama_lengkap'] ?? null;
$errPeran = $errors['peran'] ?? null;
$errPassword = $errors['password'] ?? null;
?>
<section class="card card-form" aria-labelledby="tambah-pengguna-heading">
    <h2 class="card-title" id="tambah-pengguna-heading">Tambah Pengguna</h2>
    <p class="text-muted">Buat akun baru untuk admin atau kasir. Password awal minimal 8 karakter.</p>

    <form method="post" action="/pengguna/tambah" novalidate>
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="username">Username</label>
            <input id="username" name="username" type="text"
                   value="<?= e($old['username']) ?>" maxlength="50" required autofocus
                   autocomplete="off" spellcheck="false"
                   aria-describedby="hint-username<?= $errUsername !== null ? ' err-username' : '' ?>"<?= $errUsername !== null ? ' class="is-invalid" aria-invalid="true"' : '' ?>>
            <p class="field-hint field-hint-block" id="hint-username">Huruf kecil, angka, titik, atau garis bawah. Contoh: kasir.pagi</p>
            <?php if ($errUsername !== null): ?>
                <p class="form-error" id="err-username"><?= e($errUsername) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="nama_lengkap">Nama lengkap</label>
            <input id="nama_lengkap" name="nama_lengkap" type="text"
                   value="<?= e($old['nama_lengkap']) ?>" maxlength="100" required
                   autocomplete="off"<?= $errNama !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-nama_lengkap"' : '' ?>>
            <?php if ($errNama !== null): ?>
                <p class="form-error" id="err-nama_lengkap"><?= e($errNama) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="peran">Peran</label>
            <select id="peran" name="peran" required
                    <?= $errPeran !== null ? 'class="is-invalid" aria-invalid="true" aria-describedby="err-peran"' : '' ?>>
                <option value="kasir"<?= $old['peran'] === 'kasir' ? ' selected' : '' ?>>Kasir</option>
                <option value="admin"<?= $old['peran'] === 'admin' ? ' selected' : '' ?>>Admin</option>
            </select>
            <?php if ($errPeran !== null): ?>
                <p class="form-error" id="err-peran"><?= e($errPeran) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password">Password awal</label>
            <input id="password" name="password" type="password" minlength="8" required
                   autocomplete="new-password"<?= $errPassword !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-password"' : '' ?>>
            <?php if ($errPassword !== null): ?>
                <p class="form-error" id="err-password"><?= e($errPassword) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="password_konfirmasi">Konfirmasi password awal</label>
            <input id="password_konfirmasi" name="password_konfirmasi" type="password" minlength="8" required
                   autocomplete="new-password">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan pengguna</button>
            <a class="btn btn-secondary" href="/pengguna">Batal</a>
        </div>
    </form>
</section>
