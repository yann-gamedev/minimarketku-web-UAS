<?php
declare(strict_types=1);

/** @var string $sumber */
$sumber = strtoupper((string) ($sumber ?? ''));
$peta = [
    'WEB' => ['accent', 'WEB'],
    'BOT' => ['info', 'BOT'],
    'DATASET' => ['neutral', 'DATASET'],
];
[$kelas, $label] = $peta[$sumber] ?? ['neutral', $sumber !== '' ? $sumber : '-'];
?>
<span class="badge badge-<?= e($kelas) ?>"><?= e($label) ?></span>
