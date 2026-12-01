<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
requireRole('admin');

$id = $_GET['id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Media Type', 'The media type ID in the address is not valid.', 'media-types/index.php', 'Back to Media Types');
}

try {
    $statement = getPDO()->prepare(
        'SELECT MediaTypeId, Name FROM media_types WHERE MediaTypeId = :id'
    );
    $statement->execute(['id' => (int) $id]);
    $mediaType = $statement->fetch();
} catch (PDOException $e) {
    error_log('Media type edit lookup failed: ' . $e->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve media type information.', 'media-types/index.php', 'Back to Media Types');
}

if (!$mediaType) {
    render_error_page(404, 'Media Type Not Found', 'The requested media type could not be found.', 'media-types/index.php', 'Back to Media Types');
}

$old = flash_old();
$name = array_key_exists('name', $old) && is_scalar($old['name'])
    ? (string) $old['name']
    : (string) $mediaType['Name'];
$pageTitle = 'Edit Media Type';
$breadcrumbs = [
    ['label' => 'Media Types', 'url' => 'media-types/index.php'],
    ['label' => $mediaType['Name'], 'url' => 'media-types/view.php?id=' . (int) $mediaType['MediaTypeId']],
    ['label' => 'Edit']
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
            <h1>Edit Media Type</h1>
            <p class="page-description">Update the format name assigned to tracks.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('media-types/view.php?id=' . (int) $mediaType['MediaTypeId'])) ?>" class="btn btn-outline">&larr; View Media Type</a>
        </div>
    </div>

    <form action="<?= e(url('media-types/update.php')) ?>" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="media_type_id" value="<?= (int) $mediaType['MediaTypeId'] ?>">
        <section class="card form-card">
            <div class="card-header">
                <div><h2>Media type details</h2><p>Media type #<?= (int) $mediaType['MediaTypeId'] ?></p></div>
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
            <a href="<?= e(url('media-types/view.php?id=' . (int) $mediaType['MediaTypeId'])) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-success">Save Changes</button>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
