<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('tracks.create');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

$pdo = getPDO();

try {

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

    error_log('Track create form error: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to load track form information.');
}

$old = flash_old();
$oldValue = static function (string $key) use ($old): string {
    return is_scalar($old[$key] ?? null) ? (string) $old[$key] : '';
};

$pageTitle = 'Create Track';

$breadcrumbs = [
    ['label' => 'Tracks', 'url' => 'tracks/index.php'],
    ['label' => 'Create Track']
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
            <h1>Create New Track</h1>
            <p class="page-description">
                Add a track and its catalogue details.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('tracks/index.php')) ?>" class="btn btn-outline">
                &larr; Back to Tracks
            </a>
        </div>
    </div>

    <form action="<?= e(url('tracks/store.php')) ?>" method="POST">

        <?= csrfField() ?>

        <section class="card form-card">

            <div class="card-header">
                <div>
                    <h2>Track Information</h2>
                    <p>Enter the track, album, and file details</p>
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
                        value="<?= e($oldValue('name')) ?>"
                        maxlength="123"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="album_id">
                        Album <span class="required">*</span>
                    </label>
                    <select id="album_id" name="album_id" class="form-control" required>
                        <option value="">Select an album</option>
                        <?php foreach ($albums as $album): ?>
                            <option value="<?= e($album['AlbumId']) ?>"
                                <?= $oldValue('album_id') === (string) $album['AlbumId'] ? 'selected' : '' ?>>
                                <?= e($album['Title']) ?>
                                (ID: <?= e($album['AlbumId']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="media_type_id">
                        Media Type <span class="required">*</span>
                    </label>
                    <select id="media_type_id" name="media_type_id" class="form-control" required>
                        <option value="">Select a media type</option>
                        <?php foreach ($mediaTypes as $mediaType): ?>
                            <option value="<?= e($mediaType['MediaTypeId']) ?>"
                                <?= $oldValue('media_type_id') === (string) $mediaType['MediaTypeId'] ? 'selected' : '' ?>>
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
                            <option value="<?= e($genre['GenreId']) ?>"
                                <?= $oldValue('genre_id') === (string) $genre['GenreId'] ? 'selected' : '' ?>>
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
                        value="<?= e($oldValue('composer')) ?>"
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
                        value="<?= e($oldValue('milliseconds')) ?>"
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
                        value="<?= e($oldValue('bytes')) ?>"
                        min="0"
                    >
                    <p class="text-muted">Optional. Enter the file size in bytes.</p>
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
                        min="0"
                        max="9.99"
                        step="0.01"
                        value="<?= e($oldValue('unit_price') !== '' ? $oldValue('unit_price') : '0.99') ?>"
                        required
                    >
                </div>

                </div>

            </div>

        </section>

        <div class="form-actions">
            <a href="<?= e(url('tracks/index.php')) ?>" class="btn btn-outline">
                Cancel
            </a>
            <button type="submit" class="btn">
                Create Track
            </button>
        </div>

    </form>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
