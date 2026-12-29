<?php if (!empty($flashes)): ?>
<div class="toast-stack" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <?php
        $type = in_array($flash['type'] ?? 'info', ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
        $iconName = match ($type) {
            'success' => 'check-circle',
            'error', 'warning' => 'alert',
            default => 'sparkles',
        };
        ?>
        <div class="toast toast-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>" data-toast>
            <span class="toast-icon"><?= icon($iconName) ?></span>
            <p><?= e($flash['message'] ?? '') ?></p>
            <button type="button" class="toast-close" data-toast-close aria-label="<?= e(t('Dismiss notification')) ?>"><?= icon('x') ?></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
