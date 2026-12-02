<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('tracks.update');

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
        SELECT *
        FROM tracks
        WHERE TrackId = :track_id
    ");

    $query->execute([
        'track_id' => $trackId
    ]);

    $track = $query->fetch();

    if (!$track) {
        http_response_code(404);
        exit('The requested track could not be found.');
    }

    $albums = $pdo->query("
        SELECT AlbumId, Title
        FROM albums
        ORDER BY Title ASC
    ")->fetchAll();

    $genres = $pdo->query("
        SELECT GenreId, Name
        FROM genres
        ORDER BY Name ASC
    ")->fetchAll();

    $mediaTypes = $pdo->query("
        SELECT MediaTypeId, Name
        FROM media_types
        ORDER BY Name ASC
    ")->fetchAll();

} catch (PDOException $e) {

    error_log('Track edit page error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to retrieve track information.');
}

$old = flash_old();
$oldValue = static function (string $key, $fallback = '') use ($old): string {
    $value = $old[$key] ?? $fallback;
    return is_scalar($value) ? (string) $value : '';
};

$pageTitle = 'Edit Track';

$breadcrumbs = [
    ['label' => 'Tracks', 'url' => 'tracks/index.php'],
    ['label' => $track['Name'], 'url' => 'tracks/view.php?id=' . (int) $track['TrackId']],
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
            <h1>Edit Track</h1>
            <p class="page-description">
                Update the track's catalogue and file details.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('tracks/view.php?id=' . (int) $track['TrackId'])) ?>"
               class="btn btn-outline">
                &larr; View Track
            </a>
        </div>
    </div>

    <form action="<?= e(url('tracks/update.php')) ?>" method="POST">

        <?= csrfField() ?>

        <input
            type="hidden"
            name="track_id"
            value="<?= e($track['TrackId']) ?>"
        >

        <section class="card form-card">

            <div class="card-header">
                <div>
                    <h2>Track Information</h2>
                    <p>Track #<?= (int) $track['TrackId'] ?></p>
                </div>
            </div>

            <div class="card-body">

                <div class="form-grid">

                <div class="form-group">
                    <label for="name">
                        Track Name <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="<?= e($oldValue('name', $track['Name'])) ?>"
                        maxlength="123"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="album_id">
                        Album <span class="required">*</span>
                    </label>
                    <select id="album_id" name="album_id" class="form-control" required>
                        <?php foreach ($albums as $album): ?>
                            <option
                                value="<?= e($album['AlbumId']) ?>"
                                <?= $oldValue('album_id', $track['AlbumId']) === (string) $album['AlbumId'] ? 'selected' : '' ?>
                            >
                                <?= e($album['Title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="media_type_id">
                        Media Type <span class="required">*</span>
                    </label>
                    <select id="media_type_id" name="media_type_id" class="form-control" required>
                        <?php foreach ($mediaTypes as $mediaType): ?>
                            <option
                                value="<?= e($mediaType['MediaTypeId']) ?>"
                                <?= $oldValue('media_type_id', $track['MediaTypeId']) === (string) $mediaType['MediaTypeId'] ? 'selected' : '' ?>
                            >
                                <?= e($mediaType['Name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="genre_id">Genre</label>
                    <select id="genre_id" name="genre_id" class="form-control">
                        <option value="">No genre selected</option>
                        <?php foreach ($genres as $genre): ?>
                            <option
                                value="<?= e($genre['GenreId']) ?>"
                                <?= $oldValue('genre_id', $track['GenreId'] ?? '') === (string) $genre['GenreId'] ? 'selected' : '' ?>
                            >
                                <?= e($genre['Name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="composer">Composer</label>
                    <input
                        type="text"
                        id="composer"
                        name="composer"
                        class="form-control"
                        value="<?= e($oldValue('composer', $track['Composer'] ?? '')) ?>"
                        maxlength="188"
                    >
                </div>

                <div class="form-group">
                    <label for="milliseconds">
                        Duration (Milliseconds) <span class="required">*</span>
                    </label>
                    <input
                        type="number"
                        id="milliseconds"
                        name="milliseconds"
                        class="form-control"
                        value="<?= e($oldValue('milliseconds', $track['Milliseconds'])) ?>"
                        min="1"
                        max="2147483647"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="bytes">File Size (Bytes)</label>
                    <input
                        type="number"
                        id="bytes"
                        name="bytes"
                        class="form-control"
                        value="<?= e($oldValue('bytes', $track['Bytes'] ?? '')) ?>"
                        min="0"
                    >
                </div>

                <div class="form-group">
                    <label for="unit_price">
                        Unit Price (&pound;) <span class="required">*</span>
                    </label>
                    <input
                        type="number"
                        id="unit_price"
                        name="unit_price"
                        class="form-control"
                        value="<?= e($oldValue('unit_price', $track['UnitPrice'])) ?>"
                        min="0"
                        max="9.99"
                        step="0.01"
                        required
                    >
                </div>

                </div>

            </div>

        </section>

        <div class="form-actions">
            <a
                href="<?= e(url('tracks/view.php?id=' . $track['TrackId'])) ?>"
                class="btn btn-outline"
            >
                Cancel
            </a>
            <button type="submit" class="btn btn-success">
                Update Track
            </button>
        </div>

    </form>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
