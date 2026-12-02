<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('tracks.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

$pdo = getPDO();

$trackId = $_GET['id'] ?? null;

if (!isPositiveInteger($trackId)) {
    http_response_code(400);
    exit('Invalid track ID.');
}

try {

    $query = $pdo->prepare("
        SELECT
            tracks.*,
            albums.Title AS AlbumTitle,
            artists.Name AS ArtistName,
            genres.Name AS GenreName,
            media_types.Name AS MediaTypeName
        FROM tracks
        LEFT JOIN albums
            ON tracks.AlbumId = albums.AlbumId
        LEFT JOIN artists
            ON albums.ArtistId = artists.ArtistId
        LEFT JOIN genres
            ON tracks.GenreId = genres.GenreId
        LEFT JOIN media_types
            ON tracks.MediaTypeId = media_types.MediaTypeId
        WHERE tracks.TrackId = :track_id
    ");

    $query->execute([
        'track_id' => $trackId
    ]);

    $track = $query->fetch();

    if (!$track) {
        http_response_code(404);
        exit('The requested track could not be found.');
    }

    // Check whether the track has invoice history.
    $invoiceQuery = $pdo->prepare("
        SELECT COUNT(*)
        FROM invoice_items
        WHERE TrackId = :track_id
    ");

    $invoiceQuery->execute([
        'track_id' => $trackId
    ]);

    $hasInvoiceHistory = (int) $invoiceQuery->fetchColumn() > 0;

} catch (PDOException $e) {

    error_log('Track details error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to retrieve track details at this time.');
}

$duration = gmdate(
    'H:i:s',
    (int) floor($track['Milliseconds'] / 1000)
);

$pageTitle = 'Track details';

$breadcrumbs = [
    ['label' => 'Tracks', 'url' => 'tracks/index.php'],
    ['label' => $track['Name']]
];

require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1><?= e($track['Name']) ?></h1>
            <p class="page-description">
                Track #<?= (int) $track['TrackId'] ?>
                &middot; <?= e($duration) ?>
            </p>
        </div>

        <div class="page-actions">
            <?php if (userCan('tracks.update')): ?>
                <a
                    href="<?= e(url('tracks/edit.php?id=' . $track['TrackId'])) ?>"
                    class="btn btn-outline"
                >
                    <?= ui_icon('edit', 16) ?>
                    Edit Track
                </a>
            <?php endif; ?>

            <?php if (userCan('tracks.delete') && !$hasInvoiceHistory): ?>
                <form
                    action="<?= e(url('tracks/delete.php')) ?>"
                    method="POST"
                    data-confirm
                    data-confirm-entity="track"
                    data-confirm-name="<?= e($track['Name']) ?>"
                    data-confirm-message="Playlist links will also be removed. Tracks with invoice history cannot be deleted."
                >
                    <?= csrfField() ?>

                    <input
                        type="hidden"
                        name="track_id"
                        value="<?= e($track['TrackId']) ?>"
                    >

                    <button class="btn btn-danger" type="submit">
                        <?= ui_icon('trash', 16) ?>
                        Delete Track
                    </button>
                </form>
            <?php endif; ?>

            <a href="<?= e(url('tracks/index.php')) ?>" class="btn btn-outline">
                Back to Tracks
            </a>
        </div>
    </div>

    <?php if ($hasInvoiceHistory): ?>
        <div class="alert alert-warning" role="status">
            This track has invoice history. It cannot be deleted because
            purchase records must be preserved.
        </div>
    <?php endif; ?>

    <section class="card">

        <div class="card-header">
            <div>
                <h2>Track Information</h2>
                <p>Catalogue and file details</p>
            </div>
        </div>

        <div class="card-body">

            <dl class="details-grid">
                <div>
                    <dt>Track ID</dt>
                    <dd><?= e($track['TrackId']) ?></dd>
                </div>
                <div>
                    <dt>Track Name</dt>
                    <dd><?= e($track['Name']) ?></dd>
                </div>
                <div>
                    <dt>Album</dt>
                    <dd><?= e($track['AlbumTitle'] ?? 'Unknown') ?></dd>
                </div>
                <div>
                    <dt>Artist</dt>
                    <dd><?= e($track['ArtistName'] ?? 'Unknown') ?></dd>
                </div>
                <div>
                    <dt>Genre</dt>
                    <dd><?= e($track['GenreName'] ?? 'Not specified') ?></dd>
                </div>
                <div>
                    <dt>Media Type</dt>
                    <dd><?= e($track['MediaTypeName'] ?? 'Unknown') ?></dd>
                </div>
                <div>
                    <dt>Composer</dt>
                    <dd><?= e($track['Composer'] ?? 'Not specified') ?></dd>
                </div>
                <div>
                    <dt>Duration</dt>
                    <dd><?= e($duration) ?></dd>
                </div>
                <div>
                    <dt>Milliseconds</dt>
                    <dd><?= e($track['Milliseconds']) ?></dd>
                </div>
                <div>
                    <dt>Bytes</dt>
                    <dd><?= e($track['Bytes'] ?? 'Not specified') ?></dd>
                </div>
                <div>
                    <dt>Unit Price</dt>
                    <dd>&pound;<?= number_format((float) $track['UnitPrice'], 2) ?></dd>
                </div>
            </dl>

        </div>

    </section>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
