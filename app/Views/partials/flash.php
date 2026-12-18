<?php
declare(strict_types=1);

use App\Core\Flash;

$flashes = Flash::pull();
$allowedTypes = ['success', 'error', 'warning', 'info'];
?>
<?php if ($flashes !== []): ?>
    <div class="flash-stack">
        <?php foreach ($flashes as $flash): ?>
            <?php
            $type = in_array($flash['type'], $allowedTypes, true) ? $flash['type'] : 'info';
            $role = $type === 'error' ? 'alert' : 'status';
            ?>
            <div class="alert alert-<?= e($type) ?>" role="<?= e($role) ?>" data-flash="<?= e($type) ?>">
                <span class="alert-message"><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Tutup pesan" data-dismiss-alert>&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
