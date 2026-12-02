<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('artists.create');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

$pdo = getPDO();
$old = flash_old();
$oldName = is_scalar($old['name'] ?? null) ? (string) $old['name'] : '';

// --------------------------------------------------
// Page settings and shared layout
// --------------------------------------------------

$pageTitle = 'Create Artist';

$breadcrumbs = [
    ['label' => 'Artists', 'url' => 'artists/index.php'],
    ['label' => 'Create Artist']
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Create New Artist</h1>
            <p class="page-description">
                Add an artist to the catalogue.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('artists/index.php')) ?>" class="btn btn-outline">
                &larr; Back to Artists
            </a>
        </div>
    </div>

    <form action="<?= e(url('artists/store.php')) ?>" method="POST">

        <?= csrfField() ?>

        <section class="card form-card">

            <div class="card-header">
                <div>
                    <h2>Artist Information</h2>
                    <p>The name shown in the catalogue</p>
                </div>
            </div>

            <div class="card-body">

                <div class="form-group">
                    <label for="name">
                        Artist Name <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="<?= e($oldName) ?>"
                        maxlength="85"
                        required
                        placeholder="Enter artist name"
                    >

                    <p class="text-muted">
                        Artist name is required and must not exceed 85 characters.
                    </p>
                </div>

            </div>

        </section>

        <div class="form-actions">
            <a href="<?= e(url('artists/index.php')) ?>" class="btn btn-outline">
                Cancel
            </a>

            <button type="submit" class="btn">
                Create Artist
            </button>
        </div>

    </form>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
