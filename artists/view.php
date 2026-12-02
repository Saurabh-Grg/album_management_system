<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('artists.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

$pdo = getPDO();

// Validate the artist ID from the URL.
$artistId = $_GET['id'] ?? null;

if (!isPositiveInteger($artistId)) {
    http_response_code(400);
    exit('Invalid artist ID.');
}

try {
    // Retrieve the artist.
    $artistQuery = $pdo->prepare("
        SELECT ArtistId, Name
        FROM artists
        WHERE ArtistId = :artist_id
    ");

    $artistQuery->execute([
        'artist_id' => $artistId
    ]);

    $artist = $artistQuery->fetch();

    if (!$artist) {
        http_response_code(404);
        exit('The requested artist could not be found.');
    }

    // Retrieve all albums belonging to this artist.
    $albumQuery = $pdo->prepare("
        SELECT
            AlbumId,
            Title
        FROM albums
        WHERE ArtistId = :artist_id
        ORDER BY AlbumId ASC
    ");

    $albumQuery->execute([
        'artist_id' => $artistId
    ]);

    $albums = $albumQuery->fetchAll();

} catch (PDOException $e) {
    error_log('Artist details error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to retrieve artist details at this time.');
}

$totalAlbums = count($albums);

$pageTitle = 'Artist details';

$breadcrumbs = [
    ['label' => 'Artists', 'url' => 'artists/index.php'],
    ['label' => $artist['Name']]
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
            <h1><?= e($artist['Name']) ?></h1>
            <p class="page-description">
                Artist #<?= (int) $artist['ArtistId'] ?> &middot;
                <?= number_format($totalAlbums) ?>
                <?= $totalAlbums === 1 ? 'album' : 'albums' ?>
            </p>
        </div>

        <div class="page-actions">
            <?php if (userCan('artists.update')): ?>
                <a href="<?= e(url('artists/edit.php?id=' . (int) $artist['ArtistId'])) ?>"
                   class="btn btn-outline">
                    <?= ui_icon('edit', 16) ?>
                    Edit Artist
                </a>
            <?php endif; ?>

            <?php if (userCan('artists.delete')): ?>
                <form
                    action="<?= e(url('artists/delete.php')) ?>"
                    method="POST"
                    data-confirm
                    data-confirm-entity="artist"
                    data-confirm-name="<?= e($artist['Name']) ?>"
                    data-confirm-message="An artist can only be deleted when no albums are linked to them."
                >
                    <?= csrfField() ?>

                    <input
                        type="hidden"
                        name="artist_id"
                        value="<?= e($artist['ArtistId']) ?>"
                    >

                    <button type="submit" class="btn btn-danger">
                        <?= ui_icon('trash', 16) ?>
                        Delete Artist
                    </button>
                </form>
            <?php endif; ?>

            <a href="<?= e(url('artists/index.php')) ?>" class="btn btn-outline">
                Back to Artists
            </a>
        </div>
    </div>

    <section class="card">

        <div class="card-header">
            <div>
                <h2>Albums by this artist</h2>
                <p><?= number_format($totalAlbums) ?> albums in the catalogue</p>
            </div>
        </div>

        <?php if (empty($albums)): ?>

            <p class="empty-state">
                This artist does not currently have any albums.
            </p>

        <?php else: ?>

            <div class="table-wrap">

                <table class="artist-albums-table">
                    <thead>
                        <tr>
                            <th>Album ID</th>
                            <th>Album Title</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($albums as $album): ?>
                            <tr>
                                <td class="col-id"><?= e($album['AlbumId']) ?></td>
                                <td><?= e($album['Title']) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url('albums/view.php?id=' . $album['AlbumId'])) ?>"
                                           class="btn btn-outline btn-sm">
                                            <?= ui_icon('eye', 16) ?>
                                            View Album
                                        </a>
                                    </div>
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
