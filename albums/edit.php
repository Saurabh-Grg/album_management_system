<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('albums.update');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

// Get the album ID from the URL.
$albumId = $_GET['id'] ?? '';

// Validate the album ID.
if (!isPositiveInteger($albumId)) {
    render_error_page(400, 'Invalid Album', 'The album ID in the address is not valid.');
}

$pdo = getPDO();

try {

    // Retrieve the selected album and its artist.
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

    // Check whether the album exists.
    if (!$album) {
        render_error_page(404, 'Album Not Found', 'The requested album could not be found.');
    }

    // Retrieve all available artists.
    $artists = $pdo->query("
        SELECT ArtistId, Name
        FROM artists
        ORDER BY Name ASC
    ")->fetchAll();

    // Retrieve all available genres.
    $genres = $pdo->query("
        SELECT GenreId, Name
        FROM genres
        ORDER BY Name ASC
    ")->fetchAll();

    // Retrieve all available media types.
    $mediaTypes = $pdo->query("
        SELECT MediaTypeId, Name
        FROM media_types
        ORDER BY Name ASC
    ")->fetchAll();

    // Retrieve all tracks belonging to this album.
    $trackQuery = "
        SELECT
            TrackId,
            Name,
            AlbumId,
            MediaTypeId,
            GenreId,
            Composer,
            Milliseconds,
            Bytes,
            UnitPrice
        FROM tracks
        WHERE AlbumId = :album_id
        ORDER BY TrackId ASC
    ";

    $stmt = $pdo->prepare($trackQuery);
    $stmt->execute(['album_id' => $albumId]);

    $tracks = $stmt->fetchAll();

} catch (PDOException $e) {

    error_log('Album edit page error: ' . $e->getMessage());

    render_error_page(
        500,
        'Something Went Wrong',
        'Unable to retrieve album information. Please try again later.'
    );
}

// --------------------------------------------------
// Values from a failed submission (so nothing is lost)
// --------------------------------------------------

$old = flash_old();

$titleValue = requestString($old['title'] ?? null) ?? (string) $album['Title'];
$artistValue = requestString($old['artist_id'] ?? null) ?? (string) $album['ArtistId'];

// Submitted tracks, keyed by track ID.
$oldTracksById = [];

if (isset($old['tracks']) && is_array($old['tracks'])) {
    foreach ($old['tracks'] as $oldTrack) {
        if (is_array($oldTrack) && isset($oldTrack['track_id'])) {
            $oldTracksById[(string) $oldTrack['track_id']] = $oldTrack;
        }
    }
}

// --------------------------------------------------
// Page settings and shared layout
// --------------------------------------------------

$pageTitle = 'Edit Album';

$breadcrumbs = [
    ['label' => 'Albums', 'url' => 'albums/index.php'],
    ['label' => $album['Title'], 'url' => 'albums/view.php?id=' . (int) $album['AlbumId']],
    ['label' => 'Edit']
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content album-edit-page" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <?php flash_render(); ?>

    <div class="page-head album-edit-heading">
        <div>
            <h1>Edit Album</h1>
            <p class="page-description">
                Update the album details and review its tracks.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('albums/view.php?id=' . (int) $album['AlbumId'])) ?>"
               class="btn btn-outline">
                &larr; View Album
            </a>
        </div>
    </div>

    <form action="<?= e(url('albums/update.php')) ?>" method="POST" class="album-edit-form">

        <?= csrfField() ?>

        <input
            type="hidden"
            name="album_id"
            value="<?= e($album['AlbumId']) ?>"
        >

        <!-- Album information -->

        <section class="card form-card">

            <div class="card-header">
                <div>
                    <h2>Album details</h2>
                    <p>Change the catalogue title or assigned artist.</p>
                </div>
                <span class="album-record-id">Album #<?= (int) $album['AlbumId'] ?></span>
            </div>

            <div class="card-body">

                <div class="form-grid">

                    <div class="form-group">
                        <label for="title">
                            Album Title <span class="required">*</span>
                        </label>

                        <input
                            type="text"
                            id="title"
                            name="title"
                            class="form-control"
                            maxlength="95"
                            required
                            value="<?= e($titleValue) ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="artist_id">
                            Artist <span class="required">*</span>
                        </label>

                        <select
                            id="artist_id"
                            name="artist_id"
                            class="form-control"
                            required
                        >

                            <?php foreach ($artists as $artist): ?>

                                <option
                                    value="<?= e($artist['ArtistId']) ?>"
                                    <?= (string) $artist['ArtistId'] === $artistValue ? 'selected' : '' ?>
                                >
                                    <?= e($artist['Name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

            </div>

        </section>


        <!-- Album tracks -->

        <section class="card form-card">

            <div class="card-header">
                <div>
                    <h2>Track details</h2>
                    <p>Review names, metadata, durations, file sizes, and prices.</p>
                </div>

                <span class="badge">
                    <?= count($tracks) ?> <?= count($tracks) === 1 ? 'track' : 'tracks' ?>
                </span>
            </div>

            <div class="card-body">

                <?php if (empty($tracks)): ?>

                    <p class="empty-state album-edit-empty">This album currently has no tracks.</p>

                <?php else: ?>

                    <div class="track-list album-edit-track-list">

                        <?php foreach ($tracks as $index => $track): ?>

                            <?php
                            // Use the values the user just submitted (if any), otherwise the saved values.
                            $submitted = $oldTracksById[(string) $track['TrackId']] ?? null;

                            $value = static function (string $field, $saved) use ($submitted): string {
                                if ($submitted !== null && array_key_exists($field, $submitted)) {
                                    return (string) $submitted[$field];
                                }

                                return (string) ($saved ?? '');
                            };

                            $genreValue     = $value('genre_id', $track['GenreId']);
                            $mediaTypeValue = $value('media_type_id', $track['MediaTypeId']);
                            ?>

                            <div class="track-item album-edit-track">

                                <div class="track-item-head">

                                    <h3>Track <?= $index + 1 ?></h3>

                                    <span class="track-id">Track #<?= (int) $track['TrackId'] ?></span>

                                </div>

                                <input
                                    type="hidden"
                                    name="tracks[<?= $index ?>][track_id]"
                                    value="<?= e($track['TrackId']) ?>"
                                >

                                <div class="track-item-body">

                                    <div class="form-group">
                                        <label for="track-<?= $index ?>-name">
                                            Track Name <span class="required">*</span>
                                        </label>

                                        <input
                                            type="text"
                                            id="track-<?= $index ?>-name"
                                            name="tracks[<?= $index ?>][name]"
                                            class="form-control"
                                            maxlength="123"
                                            required
                                            value="<?= e($value('name', $track['Name'])) ?>"
                                        >
                                    </div>

                                    <div class="form-group">
                                        <label for="track-<?= $index ?>-composer">Composer</label>

                                        <input
                                            type="text"
                                            id="track-<?= $index ?>-composer"
                                            name="tracks[<?= $index ?>][composer]"
                                            class="form-control"
                                            maxlength="188"
                                            value="<?= e($value('composer', $track['Composer'])) ?>"
                                        >
                                    </div>

                                    <div class="form-group">
                                        <label for="track-<?= $index ?>-genre">Genre</label>

                                        <select
                                            id="track-<?= $index ?>-genre"
                                            name="tracks[<?= $index ?>][genre_id]"
                                            class="form-control"
                                        >

                                            <option value="">Select genre</option>

                                            <?php foreach ($genres as $genre): ?>

                                                <option
                                                    value="<?= e($genre['GenreId']) ?>"
                                                    <?= (string) $genre['GenreId'] === $genreValue ? 'selected' : '' ?>
                                                >
                                                    <?= e($genre['Name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="track-<?= $index ?>-media">
                                            Media Type <span class="required">*</span>
                                        </label>

                                        <select
                                            id="track-<?= $index ?>-media"
                                            name="tracks[<?= $index ?>][media_type_id]"
                                            class="form-control"
                                            required
                                        >

                                            <option value="">Select media type</option>

                                            <?php foreach ($mediaTypes as $mediaType): ?>

                                                <option
                                                    value="<?= e($mediaType['MediaTypeId']) ?>"
                                                    <?= (string) $mediaType['MediaTypeId'] === $mediaTypeValue ? 'selected' : '' ?>
                                                >
                                                    <?= e($mediaType['Name']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="track-<?= $index ?>-ms">
                                            Duration (Milliseconds) <span class="required">*</span>
                                        </label>

                                        <input
                                            type="number"
                                            id="track-<?= $index ?>-ms"
                                            name="tracks[<?= $index ?>][milliseconds]"
                                            class="form-control"
                                            min="1"
                                            required
                                            value="<?= e($value('milliseconds', $track['Milliseconds'])) ?>"
                                        >
                                    </div>

                                    <div class="form-group">
                                        <label for="track-<?= $index ?>-bytes">File Size (Bytes)</label>

                                        <input
                                            type="number"
                                            id="track-<?= $index ?>-bytes"
                                            name="tracks[<?= $index ?>][bytes]"
                                            class="form-control"
                                            min="0"
                                            value="<?= e($value('bytes', $track['Bytes'])) ?>"
                                        >
                                    </div>

                                    <div class="form-group">
                                        <label for="track-<?= $index ?>-price">
                                            Unit Price (&pound;) <span class="required">*</span>
                                        </label>

                                        <input
                                            type="number"
                                            id="track-<?= $index ?>-price"
                                            name="tracks[<?= $index ?>][unit_price]"
                                            class="form-control"
                                            min="0"
                                            max="9.99"
                                            step="0.01"
                                            required
                                            value="<?= e($value('unit_price', $track['UnitPrice'])) ?>"
                                        >
                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- Form actions -->

        <div class="form-actions album-edit-actions">

            <a href="<?= e(url('albums/view.php?id=' . (int) $album['AlbumId'])) ?>"
               class="btn btn-outline">
                Cancel
            </a>

            <button type="submit" class="btn btn-success">
                Save Changes
            </button>

        </div>

    </form>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>