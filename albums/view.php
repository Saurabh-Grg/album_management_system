<?php
/**
 * Album Details Page
 * Displays album information, summary statistics and tracks.
 */

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('albums.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

// --------------------------------------------------
// Validate album ID
// --------------------------------------------------

$albumId = $_GET['id'] ?? '';

if (!isPositiveInteger($albumId)) {
    render_error_page(
        400,
        'Invalid Album',
        'The album ID in the address is not valid.'
    );
}

$pdo = getPDO();

// --------------------------------------------------
// Retrieve album and tracks
// --------------------------------------------------

try {
    $albumQuery = "
        SELECT
            albums.AlbumId,
            albums.Title,
            albums.ArtistId,
            artists.Name AS ArtistName
        FROM albums
        INNER JOIN artists
            ON albums.ArtistId = artists.ArtistId
        WHERE albums.AlbumId = :album_id
    ";

    $stmt = $pdo->prepare($albumQuery);
    $stmt->execute(['album_id' => $albumId]);

    $album = $stmt->fetch();

    if (!$album) {
        render_error_page(
            404,
            'Album Not Found',
            'The requested album could not be found.'
        );
    }

    $trackQuery = "
        SELECT
            TrackId,
            Name,
            Composer,
            Milliseconds,
            UnitPrice
        FROM tracks
        WHERE AlbumId = :album_id
        ORDER BY TrackId ASC
    ";

    $stmt = $pdo->prepare($trackQuery);
    $stmt->execute(['album_id' => $albumId]);

    $tracks = $stmt->fetchAll();

    $invoiceHistoryQuery = $pdo->prepare("
        SELECT 1
        FROM tracks
        INNER JOIN invoice_items
            ON invoice_items.TrackId = tracks.TrackId
        WHERE tracks.AlbumId = :album_id
        LIMIT 1
    ");
    $invoiceHistoryQuery->execute(['album_id' => $albumId]);
    $hasInvoiceHistory = $invoiceHistoryQuery->fetchColumn() !== false;

} catch (PDOException $e) {
    error_log('Album view error: ' . $e->getMessage());

    render_error_page(
        500,
        'Something Went Wrong',
        'Unable to retrieve album information. Please try again later.'
    );
}

// --------------------------------------------------
// Presentation helpers and totals
// --------------------------------------------------

/**
 * Format milliseconds as m:ss or h:mm:ss.
 */
function albumFormatDuration(int $milliseconds): string
{
    $seconds = intdiv(max(0, $milliseconds), 1000);

    $hours = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $secs = $seconds % 60;

    return $hours > 0
        ? sprintf('%d:%02d:%02d', $hours, $minutes, $secs)
        : sprintf('%d:%02d', $minutes, $secs);
}

$trackCount = count($tracks);

$totalDuration = array_sum(
    array_map(
        static fn ($track) => (int) $track['Milliseconds'],
        $tracks
    )
);

$totalPrice = array_sum(
    array_map(
        static fn ($track) => (float) $track['UnitPrice'],
        $tracks
    )
);

// --------------------------------------------------
// Page settings
// --------------------------------------------------

$pageTitle = 'Album details';

$breadcrumbs = [
    ['label' => 'Albums', 'url' => 'albums/index.php'],
    ['label' => $album['Title']]
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content album-detail-page" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <?php flash_render(); ?>

    <section class="album-detail-heading" aria-labelledby="album-title">
        <div>
            <h1 id="album-title"><?= e($album['Title']) ?></h1>

            <p class="album-detail-meta">
                <a href="<?= e(url('artists/view.php?id=' . (int) $album['ArtistId'])) ?>">
                    <?= e($album['ArtistName']) ?>
                </a>
                <span aria-hidden="true">&middot;</span>
                <span>
                    <?= number_format($trackCount) ?>
                    <?= $trackCount === 1 ? 'track' : 'tracks' ?>
                </span>
                <span aria-hidden="true">&middot;</span>
                <span><?= e(albumFormatDuration($totalDuration)) ?></span>
            </p>
        </div>

        <div class="album-detail-actions">
            <?php if (userCan('albums.update')): ?>
                <a
                    href="<?= e(url('albums/edit.php?id=' . (int) $album['AlbumId'])) ?>"
                    class="btn btn-outline btn-sm"
                >
                    <?= ui_icon('edit', 16) ?>
                    Edit Album
                </a>
            <?php endif; ?>

            <?php if (userCan('albums.delete') && !$hasInvoiceHistory): ?>
                <form
                    action="<?= e(url('albums/delete.php')) ?>"
                    method="POST"
                    class="album-delete-form"
                    data-confirm
                    data-confirm-entity="album"
                    data-confirm-name="<?= e($album['Title']) ?>"
                    data-confirm-message="Its tracks and playlist links will also be deleted."
                >
                    <?= csrfField() ?>

                    <input
                        type="hidden"
                        name="album_id"
                        value="<?= (int) $album['AlbumId'] ?>"
                    >

                    <button type="submit" class="btn btn-danger btn-sm">
                        <?= ui_icon('trash', 16) ?>
                        Delete Album
                    </button>
                </form>
            <?php endif; ?>

            <a href="<?= e(url('albums/index.php')) ?>" class="btn btn-outline">
                Back to Albums
            </a>
        </div>
    </section>

    <?php if ($hasInvoiceHistory): ?>
        <div class="alert alert-warning" role="status">
            <strong>Deletion unavailable.</strong>
            This album cannot be deleted because one or more of its tracks are
            referenced by invoice items. Purchase records must be preserved.
        </div>
    <?php endif; ?>

    <section class="card album-track-card" aria-labelledby="album-tracks-title">
        <div class="album-track-card-header">
            <h2 id="album-tracks-title">Tracks</h2>
            <p>
                Total
                <strong>&pound;<?= e(number_format($totalPrice, 2)) ?></strong>
            </p>
        </div>

        <?php if (empty($tracks)): ?>
            <p class="album-empty">No tracks are associated with this album.</p>
        <?php else: ?>
            <div class="album-table-wrap">
                <table class="album-tracks-table">
                    <thead>
                        <tr>
                            <th scope="col" class="album-track-number">#</th>
                            <th scope="col">Track</th>
                            <th scope="col">Composer</th>
                            <th scope="col">Duration</th>
                            <th scope="col" class="album-track-price">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tracks as $index => $track): ?>
                            <tr>
                                <td class="album-track-number"><?= $index + 1 ?></td>
                                <td class="album-track-title"><?= e($track['Name']) ?></td>
                                <td><?= e($track['Composer'] ?: 'Unknown') ?></td>
                                <td class="album-track-duration">
                                    <?= e(albumFormatDuration((int) $track['Milliseconds'])) ?>
                                </td>
                                <td class="album-track-price">
                                    &pound;<?= e(number_format((float) $track['UnitPrice'], 2)) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
