<?php
declare(strict_types=1);

/** @var int $stok */
$stok = (int) ($stok ?? 0);

if ($stok <= 0) {
    $label = 'Habis';
    $class = 'danger';
} elseif ($stok <= STOK_MENIPIS) {
    $label = 'Menipis';
    $class = 'warning';
} else {
    $label = 'Aman';
    $class = 'success';
}
?>
<span class="badge badge-<?= e($class) ?>"><?= e($label) ?></span>
