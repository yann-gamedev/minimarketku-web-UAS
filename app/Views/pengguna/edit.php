<?php
declare(strict_types=1);

use App\Core\Csrf;

/** @var array<string, mixed> $pengguna */
/** @var array<string, string> $old */
/** @var array<string, string> $errors */
/** @var bool $isSelf */
$id = (int) $pengguna['id_pengguna'];
$username = (string) $pengguna['username'];
$peranSaatIni = (string) $pengguna['peran'];
$aktif = (int) $pengguna['aktif'] === 1;
$errNama = $errors['nama_lengkap'] ?? null;
$errPeran = $errors['peran'] ?? null;
?>
<div class="form-stack">
    <section class="card card-form" aria-labelledby="edit-pengguna-heading">
        <h2 class="card-title" id="edit-pengguna-heading">Edit Pengguna</h2>

        <div class="product-meta">
            <span class="mono"><?= e($username) ?></span>
            <span>&middot; <?= e($aktif ? 'Aktif' : 'Nonaktif') ?></span>
            <?php if ($isSelf): ?>
                <span>&middot; Akun Anda</span>
            <?php endif; ?>
        </div>

        <form method="post" action="/pengguna/<?= $id ?>/edit" novalidate>
            <?= Csrf::field() ?>

            <div class="form-group">
                <label for="nama_lengkap">Nama lengkap</label>
                <input id="nama_lengkap" name="nama_lengkap" type="text"
                       value="<?= e($old['nama_lengkap']) ?>" maxlength="100" required autofocus
                       autocomplete="off"<?= $errNama !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err-nama_lengkap"' : '' ?>>
                <?php if ($errNama !== null): ?>
                    <p class="form-error" id="err-nama_lengkap"><?= e($errNama) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="peran">Peran</label>
                <?php if ($isSelf): ?>
                    <select id="peran" disabled aria-describedby="hint-peran">
                        <option value="admin"<?= $peranSaatIni === 'admin' ? ' selected' : '' ?>>Admin</option>
                        <option value="kasir"<?= $peranSaatIni === 'kasir' ? ' selected' : '' ?>>Kasir</option>
                    </select>
                    <input type="hidden" name="peran" value="<?= e($peranSaatIni) ?>">
                    <p class="field-hint field-hint-block" id="hint-peran">Peran akun sendiri tidak dapat diturunkan.</p>
                    <?php if ($errPeran !== null): ?>
                        <p class="form-error" id="err-peran"><?= e($errPeran) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <select id="peran" name="peran" required
                            <?= $errPeran !== null ? 'class="is-invalid" aria-invalid="true" aria-describedby="err-peran"' : '' ?>>
                        <option value="kasir"<?= $old['peran'] === 'kasir' ? ' selected' : '' ?>>Kasir</option>
                        <option value="admin"<?= $old['peran'] === 'admin' ? ' selected' : '' ?>>Admin</option>
                    </select>
                    <?php if ($errPeran !== null): ?>
                        <p class="form-error" id="err-peran"><?= e($errPeran) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                <a class="btn btn-secondary" href="/pengguna">Batal</a>
            </div>
        </form>
    </section>

    <section class="card card-form" id="reset-password" aria-labelledby="reset-heading">
        <h2 class="card-title" id="reset-heading">Reset Password</h2>

        <?php if ($isSelf): ?>
            <p class="text-muted">Gunakan halaman Ganti Password untuk mengganti password akun sendiri.</p>
            <div class="form-actions">
                <a class="btn btn-secondary" href="/akun/password">Ganti password saya</a>
            </div>
        <?php else: ?>
            <p class="text-muted">Masukkan password baru minimal 8 karakter untuk <?= e($username) ?>. Password lama akan langsung tidak berlaku.</p>
            <form method="post" action="/pengguna/<?= $id ?>/reset" novalidate>
                <?= Csrf::field() ?>
                <div class="form-group">
                    <label for="password_baru">Password baru</label>
                    <input id="password_baru" name="password_baru" type="password" minlength="8" required
                           autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="password_konfirmasi">Konfirmasi password baru</label>
                    <input id="password_konfirmasi" name="password_konfirmasi" type="password" minlength="8" required
                           autocomplete="new-password">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Reset password</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>
