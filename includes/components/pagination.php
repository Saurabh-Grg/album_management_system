<?php

/**
 * Render reusable pagination controls.
 */
function render_pagination(
    int $page,
    int $totalPages,
    int $recordsPerPage,
    callable $pageUrl,
    string $itemLabel = 'records'
): void {
    if ($totalPages < 2) {
        return;
    }

    $startPage = max(1, $page - 2);
    $endPage = min($totalPages, $page + 2);
    ?>
    <nav class="pagination" aria-label="<?= e(ucfirst($itemLabel)) ?> pages">
        <?php if ($page > 1): ?>
            <a href="<?= e($pageUrl(['page' => $page - 1])) ?>">Previous</a>
        <?php else: ?>
            <span class="disabled">Previous</span>
        <?php endif; ?>

        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="active" aria-current="page"><?= $i ?></span>
            <?php else: ?>
                <a href="<?= e($pageUrl(['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="<?= e($pageUrl(['page' => $page + 1])) ?>">Next</a>
        <?php else: ?>
            <span class="disabled">Next</span>
        <?php endif; ?>
    </nav>
    <p class="pagination-info">
        <?= $recordsPerPage ?> <?= e($itemLabel) ?> per page
    </p>
    <?php
}