<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('albums.create');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

$pdo = getPDO();

$artists = [];
$genres = [];
$mediaTypes = [];
$errorMessage = null;

try {

    // Retrieve existing artists.
    $artists = $pdo->query("
        SELECT ArtistId, Name
        FROM artists
        ORDER BY Name ASC
    ")->fetchAll();

    // Retrieve available genres.
    $genres = $pdo->query("
        SELECT GenreId, Name
        FROM genres
        ORDER BY Name ASC
    ")->fetchAll();

    // Retrieve available media types.
    $mediaTypes = $pdo->query("
        SELECT MediaTypeId, Name
        FROM media_types
        ORDER BY Name ASC
    ")->fetchAll();

} catch (PDOException $e) {

    error_log('Album creation form error: ' . $e->getMessage());

    $errorMessage = 'Unable to load the album creation form. Please try again later.';

}

// --------------------------------------------------
// Values from a failed submission (so nothing is lost)
// --------------------------------------------------

$old = flash_old();

$oldTitle      = (string) ($old['title'] ?? '');
$oldMode       = ($old['artist_mode'] ?? 'existing') === 'new' ? 'new' : 'existing';
$oldArtistId   = (string) ($old['artist_id'] ?? '');
$oldNewArtist  = (string) ($old['new_artist_name'] ?? '');
$oldTracks     = isset($old['tracks']) && is_array($old['tracks'])
    ? array_values($old['tracks'])
    : [];

// --------------------------------------------------
// Page settings and shared layout
// --------------------------------------------------

$pageTitle = 'Create Album';

$breadcrumbs = [
    ['label' => 'Albums', 'url' => 'albums/index.php'],
    ['label' => 'Create Album']
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content album-create-page" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Create New Album</h1>
            <p class="page-description">
                Add an album, choose or create its artist, and enter its tracks.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('albums/index.php')) ?>" class="btn btn-outline">
                &larr; Back to Albums
            </a>
        </div>
    </div>

    <?php if ($errorMessage !== null): ?>

        <div class="alert alert-danger" role="alert">
            <?= e($errorMessage) ?>
        </div>

    <?php else: ?>

        <p class="album-create-guidance" role="note">
            <strong>Before saving:</strong> fields marked * are required. Choose an artist and add between 1 and 50 tracks.
        </p>

        <form action="<?= e(url('albums/store.php')) ?>" method="POST" class="album-create-form">

            <?= csrfField() ?>

            <!-- Album information -->

            <section class="card form-card">

                <div class="card-header">
                    <div>
                        <h2>Album Information</h2>
                        <p>The title shown in the catalogue</p>
                    </div>
                </div>

                <div class="card-body">

                    <div class="form-group album-create-title-field">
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
                            placeholder="Enter album title"
                            value="<?= e($oldTitle) ?>"
                        >
                    </div>

                </div>

            </section>


            <!-- Artist information -->

            <section class="card form-card">

                <div class="card-header">
                    <div>
                        <h2>Artist Information</h2>
                        <p>Pick an existing artist or add a new one</p>
                    </div>
                </div>

                <div class="card-body">

                    <div class="choice-group" role="radiogroup" aria-label="Artist option">

                        <label class="choice" for="existing_artist">
                            <input
                                type="radio"
                                name="artist_mode"
                                id="existing_artist"
                                value="existing"
                                <?= $oldMode === 'existing' ? 'checked' : '' ?>
                            >
                            <span class="choice-mark"></span>
                            <span>
                                <strong>Select existing artist</strong>
                                <small>Choose from the artists already in the catalogue</small>
                            </span>
                        </label>

                        <label class="choice" for="new_artist">
                            <input
                                type="radio"
                                name="artist_mode"
                                id="new_artist"
                                value="new"
                                <?= $oldMode === 'new' ? 'checked' : '' ?>
                            >
                            <span class="choice-mark"></span>
                            <span>
                                <strong>Create new artist</strong>
                                <small>Add a brand new artist with this album</small>
                            </span>
                        </label>

                    </div>

                    <div id="existing_artist_section" class="form-group">

                        <label for="artist_id">
                            Select Artist <span class="required">*</span>
                        </label>

                        <select
                            name="artist_id"
                            id="artist_id"
                            class="form-control"
                            required
                        >

                            <option value="">-- Select an Artist --</option>

                            <?php foreach ($artists as $artist): ?>

                                <option
                                    value="<?= e($artist['ArtistId']) ?>"
                                    <?= $oldArtistId === (string) $artist['ArtistId'] ? 'selected' : '' ?>
                                >
                                    <?= e($artist['Name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div id="new_artist_section" class="form-group" hidden>

                        <label for="new_artist_name">
                            New Artist Name <span class="required">*</span>
                        </label>

                        <input
                            type="text"
                            name="new_artist_name"
                            id="new_artist_name"
                            class="form-control"
                            maxlength="85"
                            disabled
                            placeholder="Enter new artist name"
                            value="<?= e($oldNewArtist) ?>"
                        >

                    </div>

                </div>

            </section>


            <!-- Track information -->

            <section class="card form-card">

                <div class="card-header">
                    <div>
                        <h2>Track Information</h2>
                        <p>Add at least one track, with a maximum of 50 tracks per album.</p>
                    </div>

                    <span class="badge" id="track-count" aria-live="polite">1 / 50 tracks</span>
                </div>

                <div class="card-body">

                    <div id="tracks-container" class="track-list">
                        <!-- Track sections are added here by JavaScript. -->
                    </div>

                    <button
                        type="button"
                        class="btn btn-outline card-add-track"
                        id="add-track"
                    >
                        <?= ui_icon('plus', 18) ?> Add Another Track
                    </button>

                </div>

            </section>


            <!-- Form actions -->

            <div class="form-actions">

                <a href="<?= e(url('albums/index.php')) ?>" class="btn btn-outline">
                    Cancel
                </a>

                <button type="submit" class="btn">
                    Save Album
                </button>

            </div>

        </form>


        <!-- Reusable track form template -->

        <template id="track-template">

            <div class="track-item album-create-track">

                <div class="track-item-head">

                    <h3>
                        <span class="track-badge track-number">1</span>
                        Track
                    </h3>

                    <button type="button" class="btn btn-remove btn-sm remove-track">
                        Remove
                    </button>

                </div>

                <div class="track-item-body">

                    <div class="form-group">
                        <label data-for="name">
                            Track Name <span class="required">*</span>
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            data-field="name"
                            maxlength="123"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label data-for="composer">Composer</label>

                        <input
                            type="text"
                            class="form-control"
                            data-field="composer"
                            maxlength="188"
                            placeholder="Optional"
                        >
                    </div>

                    <div class="form-group">
                        <label data-for="genre_id">
                            Genre <span class="required">*</span>
                        </label>

                        <select class="form-control" data-field="genre_id" required>

                            <option value="">-- Select Genre --</option>

                            <?php foreach ($genres as $genre): ?>

                                <option value="<?= e($genre['GenreId']) ?>">
                                    <?= e($genre['Name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label data-for="media_type_id">
                            Media Type <span class="required">*</span>
                        </label>

                        <select class="form-control" data-field="media_type_id" required>

                            <option value="">-- Select Media Type --</option>

                            <?php foreach ($mediaTypes as $mediaType): ?>

                                <option value="<?= e($mediaType['MediaTypeId']) ?>">
                                    <?= e($mediaType['Name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label data-for="milliseconds">
                            Duration (Milliseconds) <span class="required">*</span>
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            data-field="milliseconds"
                            min="1"
                            max="2147483647"
                            required
                        >

                        <p class="hint">e.g. 210000 = 3 minutes 30 seconds</p>
                    </div>

                    <div class="form-group">
                        <label data-for="bytes">File Size (Bytes)</label>

                        <input
                            type="number"
                            class="form-control"
                            data-field="bytes"
                            min="0"
                            placeholder="Optional"
                        >
                    </div>

                    <div class="form-group">
                        <label data-for="unit_price">
                            Unit Price (&pound;) <span class="required">*</span>
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            data-field="unit_price"
                            min="0"
                            max="9.99"
                            step="0.01"
                            value="0.99"
                            required
                        >
                    </div>

                </div>

            </div>

        </template>


        <script>

        // Tracks returned from a failed submission (empty on a fresh form).
        const oldTracks = <?= json_encode(
            $oldTracks,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        ) ?>;


        // ---------- Artist selection ----------

        const existingArtistRadio   = document.getElementById('existing_artist');
        const newArtistRadio        = document.getElementById('new_artist');
        const existingArtistSection = document.getElementById('existing_artist_section');
        const newArtistSection      = document.getElementById('new_artist_section');
        const artistSelect          = document.getElementById('artist_id');
        const newArtistInput        = document.getElementById('new_artist_name');

        function updateArtistMode() {

            const creatingNewArtist = newArtistRadio.checked;

            existingArtistSection.hidden = creatingNewArtist;
            newArtistSection.hidden = !creatingNewArtist;

            artistSelect.disabled = creatingNewArtist;
            artistSelect.required = !creatingNewArtist;

            newArtistInput.disabled = !creatingNewArtist;
            newArtistInput.required = creatingNewArtist;

        }

        existingArtistRadio.addEventListener('change', updateArtistMode);
        newArtistRadio.addEventListener('change', updateArtistMode);

        updateArtistMode();


        // ---------- Dynamic track sections ----------

        const tracksContainer = document.getElementById('tracks-container');
        const trackTemplate   = document.getElementById('track-template');
        const addTrackButton  = document.getElementById('add-track');
        const trackCountLabel = document.getElementById('track-count');
        const maxTracks = 50;

        let trackCounter = 0;

        function addTrack(values = {}, focusName = false) {

            const clone = trackTemplate.content.cloneNode(true);
            const trackItem = clone.querySelector('.track-item');
            const id = trackCounter;

            // Unique field names and ids so PHP receives tracks[n][field].
            trackItem.querySelectorAll('[data-field]').forEach(field => {

                const fieldName = field.dataset.field;

                field.name = `tracks[${id}][${fieldName}]`;
                field.id = `track-${id}-${fieldName}`;

                if (values[fieldName] !== undefined && values[fieldName] !== '') {
                    field.value = values[fieldName];
                }

            });

            // Connect each label to its field.
            trackItem.querySelectorAll('label[data-for]').forEach(label => {
                label.htmlFor = `track-${id}-${label.dataset.for}`;
            });

            trackItem.querySelector('.remove-track').addEventListener('click', () => {

                trackItem.remove();
                updateTrackNumbers();

            });

            tracksContainer.appendChild(clone);
            trackCounter++;

            updateTrackNumbers();

            if (focusName) {
                trackItem.querySelector('[data-field="name"]').focus();
            }

        }

        function updateTrackNumbers() {

            const items = tracksContainer.querySelectorAll('.track-item');

            items.forEach((track, index) => {

                track.querySelector('.track-number').textContent = index + 1;

                // An album needs at least one track.
                track.querySelector('.remove-track').disabled = items.length === 1;

            });

            trackCountLabel.textContent =
                `${items.length} / ${maxTracks} tracks`;
            addTrackButton.disabled = items.length >= maxTracks;

        }

        addTrackButton.addEventListener('click', () => addTrack({}, true));

        // Rebuild tracks from a failed submission, or start with one empty track.
        if (oldTracks.length > 0) {
            oldTracks.forEach(track => addTrack(track));
        } else {
            addTrack();
        }

        </script>

    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>