<?php
declare(strict_types=1);

use App\Core\Csrf;

/** @var string|null $error */
/** @var string $username */
?>
<section class="auth-card" aria-labelledby="login-heading">
    <h1 class="auth-brand" id="login-heading">MinimarketKu</h1>
    <p class="auth-subtitle">Masuk ke sistem kasir</p>

    <?php if ($error !== null && $error !== ''): ?>
        <div class="alert alert-error" role="alert">
            <span class="alert-message"><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="/login" novalidate>
        <?= Csrf::field() ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" value="<?= e($username ?? '') ?>"
                   autocomplete="username" maxlength="50" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
</section>
