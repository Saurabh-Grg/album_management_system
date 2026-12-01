<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
requireRole('admin');

$old = flash_old();
$name = isset($old['name']) && is_scalar($old['name']) ? (string) $old['name'] : '';
$pageTitle = 'Create Media Type';
$breadcrumbs = [
    ['label' => 'Media Types', 'url' => 'media-types/index.php'],
    ['label' => 'Create']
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
            <h1>Create Media Type</h1>
            <p class="page-description">Add a media format to classify tracks in the catalogue.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('media-types/index.php')) ?>" class="btn btn-outline">&larr; Back to Media Types</a>
        </div>
    </div>

    <form action="<?= e(url('media-types/store.php')) ?>" method="POST">
        <?= csrfField() ?>
        <section class="card form-card">
            <div class="card-header">
                <div><h2>Media type details</h2><p>Enter a unique name for this media type.</p></div>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="name">Media Type Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" maxlength="27"
                           required autofocus value="<?= e($name) ?>">
                </div>
            </div>
        </section>
        <div class="form-actions">
            <a href="<?= e(url('media-types/index.php')) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn">Save Media Type</button>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
