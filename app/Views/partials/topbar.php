<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

/** @var string $title */
$user = Auth::user();
$nama = (string) ($user['nama_lengkap'] ?? '');
$peran = (string) ($user['peran'] ?? '');
$peranLabel = match ($peran) {
    'admin' => 'Admin',
    'kasir' => 'Kasir',
    default => 'Pengguna',
};
?>
<header class="topbar">
    <h1 class="topbar-title"><?= e($title ?? 'MinimarketKu') ?></h1>
    <div class="topbar-user">
        <span class="topbar-identity">
            <span class="topbar-name"><?= e($nama) ?></span>
            <span class="topbar-role">· <?= e($peranLabel) ?></span>
        </span>
        <a class="btn btn-secondary btn-sm" href="/akun/password">Ganti password</a>
        <form method="post" action="/logout" class="logout-form">
            <?= Csrf::field() ?>
            <button type="submit" class="btn btn-ghost btn-sm">
                <?= View::icon('log-out', 16) ?>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</header>
