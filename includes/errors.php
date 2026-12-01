<?php
/**
 * Friendly error pages that use the shared layout.
 *
 * render_error_page(404, 'Album Not Found', 'The requested album could not be found.');
 */

require_once __DIR__ . '/layouts/icons.php';

if (!function_exists('render_error_page')) {

    function render_error_page(
        int $code,
        string $title,
        string $message,
        string $backUrl = 'albums/index.php',
        string $backLabel = 'Back to Albums'
    ): void {
        http_response_code($code);

        $pageTitle   = $title;
        $breadcrumbs = [['label' => $title]];

        require __DIR__ . '/layouts/header.php';
        require __DIR__ . '/layouts/sidebar.php';
        require __DIR__ . '/layouts/navbar.php';
        ?>

        <main class="main-content" id="main-content">

            <?php require __DIR__ . '/layouts/breadcrumbs.php'; ?>

            <section class="card">
                <div class="state-box">

                    <div class="state-code"><?= (int) $code ?></div>

                    <h1 class="state-title"><?= e($title) ?></h1>

                    <p class="state-text"><?= e($message) ?></p>

                    <a href="<?= e(url($backUrl)) ?>" class="btn">
                        <?= e($backLabel) ?>
                    </a>

                </div>
            </section>

        </main>

        <?php
        require __DIR__ . '/layouts/footer.php';
        exit;
    }
}