<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/errors.php';

requireRole('admin');
$pdo = getPDO();

try {
    $tracks = $pdo->query("
        SELECT t.TrackId, t.Name, a.Title AS AlbumTitle
        FROM tracks t
        LEFT JOIN albums a ON a.AlbumId = t.AlbumId
        ORDER BY t.Name ASC, t.TrackId ASC
    ")->fetchAll();
} catch (PDOException $exception) {
    error_log('Playlist creation form error: ' . $exception->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to load available tracks. Please try again later.', 'playlists/index.php', 'Back to Playlists');
}

$old = flash_old();
$nameValue = is_scalar($old['name'] ?? null) ? (string) $old['name'] : '';
$oldTrackIds = [];
if (isset($old['track_ids']) && is_array($old['track_ids'])) {
    foreach (array_slice($old['track_ids'], 0, 10000) as $trackId) {
        if (is_scalar($trackId) && ctype_digit((string) $trackId) && (int) $trackId > 0) {
            $oldTrackIds[(string) (int) $trackId] = true;
        }
    }
}

$pageTitle = 'Create Playlist';
$breadcrumbs = [
    ['label' => 'Playlists', 'url' => 'playlists/index.php'],
    ['label' => 'Create Playlist']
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
            <h1>Create New Playlist</h1>
            <p class="page-description">Name the playlist and choose the tracks it contains.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('playlists/index.php')) ?>" class="btn btn-outline">&larr; Back to Playlists</a>
        </div>
    </div>

    <form id="playlist-form" action="<?= e(url('playlists/store.php')) ?>" method="POST">
        <?= csrfField() ?>
        <section class="card form-card">
            <div class="card-header">
                <div>
                    <h2>Playlist Information</h2>
                    <p>Playlist names can contain up to 26 characters.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="name">Playlist Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" maxlength="26"
                           required placeholder="Enter playlist name" value="<?= e($nameValue) ?>">
                </div>
            </div>
        </section>

        <section class="card form-card">
            <div class="card-header">
                <div>
                    <h2>Track Membership</h2>
                    <p>Select any tracks to add. Use the search field to narrow the list.</p>
                </div>
                <span class="badge" id="selected-track-count"><?= count($oldTrackIds) ?> selected</span>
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
                                    <?= isset($oldTrackIds[$trackId]) ? 'selected' : '' ?>>
                                <?= e($track['Name']) ?><?= $track['AlbumTitle'] ? ' — ' . e($track['AlbumTitle']) : '' ?>
                                (Track #<?= e($trackId) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="hint" id="track-help">Use Ctrl (Windows/Linux) or Command (Mac) to select multiple tracks.</p>
                </div>
                <input type="hidden" name="track_ids" id="track-ids"
                       value="<?= e(json_encode(array_map('intval', array_keys($oldTrackIds)))) ?>">
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= e(url('playlists/index.php')) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn">Save Playlist</button>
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
