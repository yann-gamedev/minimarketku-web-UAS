<?php
declare(strict_types=1);

/** @var string $jenis */
$jenis = (string) ($jenis ?? '');
$peta = [
    'BEFORE/AFTER INSERT' => 'success',
    'AFTER UPDATE' => 'info',
    'BEFORE DELETE' => 'danger',
];
$kelas = $peta[$jenis] ?? 'neutral';
?>
<span class="badge badge-<?= e($kelas) ?>"><?= e($jenis) ?></span>
