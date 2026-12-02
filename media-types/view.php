<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/errors.php';
requirePermission('media_types.view');

$id = $_GET['id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Media Type', 'The media type ID in the address is not valid.', 'media-types/index.php', 'Back to Media Types');
}

try {
    $statement = getPDO()->prepare(
        'SELECT m.MediaTypeId, m.Name, COUNT(t.TrackId) AS TotalTracks
         FROM media_types m
         LEFT JOIN tracks t ON t.MediaTypeId = m.MediaTypeId
         WHERE m.MediaTypeId = :id
         GROUP BY m.MediaTypeId, m.Name'
    );
    $statement->execute(['id' => (int) $id]);
    $mediaType = $statement->fetch();
} catch (PDOException $e) {
    error_log('Media type detail lookup failed: ' . $e->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve media type information.', 'media-types/index.php', 'Back to Media Types');
}

if (!$mediaType) {
    render_error_page(404, 'Media Type Not Found', 'The requested media type could not be found.', 'media-types/index.php', 'Back to Media Types');
}

$pageTitle = $mediaType['Name'];
$breadcrumbs = [
    ['label' => 'Media Types', 'url' => 'media-types/index.php'],
    ['label' => $mediaType['Name']]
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
            <h1><?= e($mediaType['Name']) ?></h1>
            <p class="page-description">Media type record #<?= (int) $mediaType['MediaTypeId'] ?></p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('media-types/index.php')) ?>" class="btn btn-outline">Back to Media Types</a>
            <?php if (userCan('media_types.update')): ?>
                <a href="<?= e(url('media-types/edit.php?id=' . (int) $mediaType['MediaTypeId'])) ?>" class="btn">Edit Media Type</a>
            <?php endif; ?>
        </div>
    </div>

    <section class="card">
        <div class="card-header"><div><h2>Media type details</h2><p>Usage and catalogue information</p></div></div>
        <div class="card-body">
            <p><strong>Media Type ID:</strong> <?= (int) $mediaType['MediaTypeId'] ?></p>
            <p><strong>Name:</strong> <?= e($mediaType['Name']) ?></p>
            <p><strong>Tracks using this media type:</strong> <?= number_format((int) $mediaType['TotalTracks']) ?></p>
        </div>
    </section>

    <?php if (userCan('media_types.delete')): ?>
        <section class="card form-card">
            <div class="card-header"><div><h2>Delete media type</h2><p>A media type in use by tracks cannot be deleted.</p></div></div>
            <div class="card-body">
                <form action="<?= e(url('media-types/delete.php')) ?>" method="POST"
                      data-confirm
                      data-confirm-entity="media type"
                      data-confirm-name="<?= e($mediaType['Name']) ?>"
                      data-confirm-message="A media type can only be deleted when no tracks use it.">
                    <?= csrfField() ?>
                    <input type="hidden" name="media_type_id" value="<?= (int) $mediaType['MediaTypeId'] ?>">
                    <button type="submit" class="btn btn-danger">Delete Media Type</button>
                </form>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
