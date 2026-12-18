<?php
declare(strict_types=1);

/** @var int $status */
/** @var string $heading */
/** @var string $message */
?>
<section class="error-card" aria-labelledby="error-heading">
    <p class="error-code"><?= e($status) ?></p>
    <h1 class="error-heading" id="error-heading"><?= e($heading) ?></h1>
    <p class="error-message"><?= e($message) ?></p>
    <a class="btn btn-primary" href="/">Kembali ke dashboard</a>
</section>
