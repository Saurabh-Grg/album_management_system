<?php

/**
 * Render a reusable empty state inside data sections.
 */
function render_empty_state(
    string $title,
    string $message,
    string $actionLabel = '',
    string $actionUrl = ''
): void {
    ?>
    <div class="empty-state">
        <span class="empty-state-icon" aria-hidden="true">--</span>
        <h3><?= e($title) ?></h3>
        <p><?= e($message) ?></p>
        <?php if ($actionLabel !== '' && $actionUrl !== ''): ?>
            <a href="<?= e($actionUrl) ?>" class="btn btn-outline btn-sm">
                <?= e($actionLabel) ?>
            </a>
        <?php endif; ?>
    </div>
    <?php
}