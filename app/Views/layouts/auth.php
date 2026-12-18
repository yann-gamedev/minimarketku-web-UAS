<?php
declare(strict_types=1);

/** @var string $content */
/** @var string $title */
$pageTitle = isset($title) && $title !== '' ? (string) $title : 'Masuk';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - MinimarketKu</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="auth-body">
    <main class="auth-wrap" id="konten">
        <?php \App\Core\View::partial('partials/flash'); ?>
        <?= $content ?>
    </main>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
