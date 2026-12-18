<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;

/** @var string $currentPath */
$user = Auth::user();
$peran = (string) ($user['peran'] ?? 'kasir');

$isActive = static function (string $href, bool $exact) use ($currentPath): bool {
    if ($exact) {
        return $currentPath === $href;
    }

    return $currentPath === $href || str_starts_with($currentPath, rtrim($href, '/') . '/');
};

$mainMenu = [
    ['label' => 'Dashboard', 'href' => '/', 'icon' => 'layout-dashboard', 'exact' => true],
    ['label' => 'Kasir (POS)', 'href' => '/pos', 'icon' => 'shopping-cart', 'exact' => false],
    ['label' => 'Produk', 'href' => '/produk', 'icon' => 'package', 'exact' => false],
    ['label' => 'Transaksi', 'href' => '/transaksi', 'icon' => 'receipt-text', 'exact' => false],
];

$adminMenu = [
    ['label' => 'Log', 'href' => '/log', 'icon' => 'scroll-text', 'exact' => false],
    ['label' => 'Laporan', 'href' => '/laporan/harian', 'icon' => 'chart-column', 'exact' => false],
    ['label' => 'Pengguna', 'href' => '/pengguna', 'icon' => 'users', 'exact' => false],
];
?>
<aside class="sidebar" aria-label="Navigasi utama">
    <div class="brand">
        <span class="brand-mark" aria-hidden="true">MK</span>
        <span class="brand-name">MinimarketKu</span>
    </div>
    <nav class="nav" aria-label="Menu">
        <?php foreach ($mainMenu as $item): ?>
            <?php $active = $isActive($item['href'], $item['exact']); ?>
            <a class="nav-link<?= $active ? ' is-active' : '' ?>"
               href="<?= e($item['href']) ?>"
               title="<?= e($item['label']) ?>"
               <?= $active ? 'aria-current="page"' : '' ?>>
                <span class="nav-icon"><?= View::icon($item['icon'], 18) ?></span>
                <span class="nav-label"><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

        <?php if ($peran === 'admin'): ?>
            <div class="nav-divider" role="separator" aria-hidden="true"></div>
            <?php foreach ($adminMenu as $item): ?>
                <?php $active = $isActive($item['href'], $item['exact']); ?>
                <a class="nav-link<?= $active ? ' is-active' : '' ?>"
                   href="<?= e($item['href']) ?>"
                   title="<?= e($item['label']) ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon"><?= View::icon($item['icon'], 18) ?></span>
                    <span class="nav-label"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </nav>
</aside>
