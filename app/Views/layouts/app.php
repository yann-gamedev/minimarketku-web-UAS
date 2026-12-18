<?php
declare(strict_types=1);

/** @var string $content */
/** @var string $title */
/** @var list<string>|null $scripts */
$pageTitle = isset($title) && $title !== '' ? (string) $title : 'MinimarketKu';
$pageScripts = isset($scripts) && is_array($scripts) ? $scripts : [];
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if (!is_string($currentPath) || $currentPath === '') {
    $currentPath = '/';
}
if ($currentPath !== '/') {
    $currentPath = rtrim($currentPath, '/');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - MinimarketKu</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-body">
    <a class="skip-link" href="#konten">Lewati ke konten</a>
    <div class="app-shell">
        <?php \App\Core\View::partial('partials/sidebar', ['currentPath' => $currentPath]); ?>
        <div class="app-main">
            <?php \App\Core\View::partial('partials/topbar', ['title' => $pageTitle]); ?>
            <main class="app-content" id="konten" tabindex="-1">
                <?php \App\Core\View::partial('partials/flash'); ?>
                <?= $content ?>
            </main>
        </div>
    </div>
    <?php foreach ($pageScripts as $script): ?>
        <script src="<?= e((string) $script) ?>" defer></script>
    <?php endforeach; ?>
    <script src="/assets/js/app.js" defer></script>
</body>
</html>
