<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/errors.php';

requireRole('admin');
$playlistId = $_GET['id'] ?? '';
if (!isPositiveInteger($playlistId)) {
    render_error_page(400, 'Invalid Playlist', 'The playlist ID in the address is not valid.', 'playlists/index.php', 'Back to Playlists');
}

$pdo = getPDO();
try {
    $playlistQuery = $pdo->prepare(
        'SELECT PlaylistId, Name FROM playlists WHERE PlaylistId = :playlist_id'
    );
    $playlistQuery->execute(['playlist_id' => (int) $playlistId]);
    $playlist = $playlistQuery->fetch();
    if (!$playlist) {
        render_error_page(404, 'Playlist Not Found', 'The requested playlist could not be found.', 'playlists/index.php', 'Back to Playlists');
    }

    $tracks = $pdo->query("
        SELECT t.TrackId, t.Name, a.Title AS AlbumTitle
        FROM tracks t
        LEFT JOIN albums a ON a.AlbumId = t.AlbumId
        ORDER BY t.Name ASC, t.TrackId ASC
    ")->fetchAll();

    $membershipQuery = $pdo->prepare(
        'SELECT TrackId FROM playlist_track WHERE PlaylistId = :playlist_id'
    );
    $membershipQuery->execute(['playlist_id' => (int) $playlistId]);
    $savedTrackIds = array_fill_keys(
        array_map('strval', array_unique(array_map('intval', $membershipQuery->fetchAll(PDO::FETCH_COLUMN)))),
        true
    );
} catch (PDOException $exception) {
    error_log('Playlist edit form error: ' . $exception->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve playlist information. Please try again later.', 'playlists/index.php', 'Back to Playlists');
}

$old = flash_old();
$nameValue = is_scalar($old['name'] ?? null) ? (string) $old['name'] : (string) $playlist['Name'];
$selectedTrackIds = $savedTrackIds;
if (array_key_exists('track_ids', $old) && is_array($old['track_ids'])) {
    $selectedTrackIds = [];
    foreach (array_slice($old['track_ids'], 0, 10000) as $trackId) {
        if (is_scalar($trackId) && ctype_digit((string) $trackId) && (int) $trackId > 0) {
            $selectedTrackIds[(string) (int) $trackId] = true;
        }
    }
}

$pageTitle = 'Edit Playlist';
$breadcrumbs = [
    ['label' => 'Playlists', 'url' => 'playlists/index.php'],
    ['label' => $playlist['Name'], 'url' => 'playlists/view.php?id=' . (int) $playlist['PlaylistId']],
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
            <h1>Edit Playlist</h1>
            <p class="page-description">Update the playlist name and track membership.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('playlists/view.php?id=' . (int) $playlist['PlaylistId'])) ?>"
               class="btn btn-outline">&larr; View Playlist</a>
        </div>
    </div>

    <form id="playlist-form" action="<?= e(url('playlists/update.php')) ?>" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="playlist_id" value="<?= (int) $playlist['PlaylistId'] ?>">

        <section class="card form-card">
            <div class="card-header">
                <div>
                    <h2>Playlist Information</h2>
                    <p>Playlist names can contain up to 26 characters.</p>
                </div>
                <span class="badge">Playlist #<?= (int) $playlist['PlaylistId'] ?></span>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="name">Playlist Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" maxlength="26"
                           required value="<?= e($nameValue) ?>">
                </div>
            </div>
        </section>

        <section class="card form-card">
            <div class="card-header">
                <div>
                    <h2>Track Membership</h2>
                    <p>Select any tracks to add or remove from this playlist.</p>
                </div>
                <span class="badge" id="selected-track-count"><?= count($selectedTrackIds) ?> selected</span>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="track-search">Find tracks</label>
                    <input type="search" id="track-search" class="form-control" placeholder="Search track or album">
                </div>
                <div class="form-group">
                    <label for="track-select">Available Tracks</label>
                    <select id="track-select" class="form-control" multiple size="16" aria-describedby="track-help">
                        <?php foreach ($tracks as $track): ?>
                            <?php $trackId = (string) (int) $track['TrackId']; ?>
                            <option value="<?= e($trackId) ?>"
                                    <?= isset($selectedTrackIds[$trackId]) ? 'selected' : '' ?>>
                                <?= e($track['Name']) ?><?= $track['AlbumTitle'] ? ' — ' . e($track['AlbumTitle']) : '' ?>
                                (Track #<?= e($trackId) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="hint" id="track-help">Use Ctrl (Windows/Linux) or Command (Mac) to select multiple tracks.</p>
                </div>
                <input type="hidden" name="track_ids" id="track-ids"
                       value="<?= e(json_encode(array_map('intval', array_keys($selectedTrackIds)))) ?>">
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= e(url('playlists/view.php?id=' . (int) $playlist['PlaylistId'])) ?>"
               class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-success">Save Changes</button>
        </div>
    </form>
</main>

<script>
(() => {
    const form = document.getElementById('playlist-form');
    const select = document.getElementById('track-select');
    const hidden = document.getElementById('track-ids');
    const search = document.getElementById('track-search');
    const count = document.getElementById('selected-track-count');

    const updateCount = () => {
        const selected = [...select.options].filter(option => option.selected).length;
        count.textContent = `${selected} selected`;
    };

    select.addEventListener('change', updateCount);
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        [...select.options].forEach(option => {
            option.hidden = query !== '' && !option.text.toLocaleLowerCase().includes(query);
        });
    });
    form.addEventListener('submit', () => {
        hidden.value = JSON.stringify([...select.selectedOptions].map(option => Number(option.value)));
    });
})();
</script>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
