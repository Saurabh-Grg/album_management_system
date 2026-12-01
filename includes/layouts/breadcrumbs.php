<?php
/**
 * Shared breadcrumbs component.
 */

require_once __DIR__ . '/icons.php';

$breadcrumbs = $breadcrumbs ?? [];
?>

<?php if (!empty($breadcrumbs)): ?>
    <nav class="breadcrumbs" aria-label="Breadcrumb">

        <?php
        // Display the Dashboard link only once.
        $firstBreadcrumb = $breadcrumbs[0] ?? null;

        if (
            is_array($firstBreadcrumb) &&
            ($firstBreadcrumb['label'] ?? '') === 'Dashboard'
        ) {
            $breadcrumbs = array_slice($breadcrumbs, 1);
        }
        ?>

        <a href="<?= e(url('dashboard/index.php')) ?>">
            <?= ui_icon('home', 15) ?> Dashboard
        </a>

        <?php foreach ($breadcrumbs as $breadcrumb): ?>
            <span class="breadcrumb-separator">/</span>

            <?php if (!empty($breadcrumb['url'])): ?>
                <a href="<?= e(url($breadcrumb['url'])) ?>">
                    <?= e($breadcrumb['label'] ?? '') ?>
                </a>
            <?php else: ?>
                <span aria-current="page">
                    <?= e($breadcrumb['label'] ?? '') ?>
                </span>
            <?php endif; ?>

        <?php endforeach; ?>

    </nav>
<?php endif; ?>