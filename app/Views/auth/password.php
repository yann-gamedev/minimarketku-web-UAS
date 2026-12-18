<?php
declare(strict_types=1);

use App\Core\Csrf;

/** @var string|null $error */
?>
<section class="card card-narrow" aria-labelledby="password-heading">
    <h2 class="card-title" id="password-heading">Ganti Password</h2>
    <p class="text-muted">Masukkan password lama, lalu password baru minimal 8 karakter.</p>

    <?php if ($error !== null && $error !== ''): ?>
        <div class="alert alert-error" role="alert">
            <span class="alert-message"><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="/akun/password" novalidate>
        <?= Csrf::field() ?>
        <div class="form-group">
            <label for="password_lama">Password lama</label>
            <input id="password_lama" name="password_lama" type="password" autocomplete="current-password" required autofocus>
        </div>
        <div class="form-group">
            <label for="password_baru">Password baru</label>
            <input id="password_baru" name="password_baru" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <div class="form-group">
            <label for="password_konfirmasi">Konfirmasi password baru</label>
            <input id="password_konfirmasi" name="password_konfirmasi" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan password</button>
            <a class="btn btn-secondary" href="/">Kembali ke dashboard</a>
        </div>
    </form>
</section>
