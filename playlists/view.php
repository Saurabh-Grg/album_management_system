<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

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

    $trackQuery = $pdo->prepare("
        SELECT DISTINCT t.TrackId, t.Name, t.Composer, t.Milliseconds, a.AlbumId, a.Title AS AlbumTitle
        FROM playlist_track pt
        INNER JOIN tracks t ON t.TrackId = pt.TrackId
        LEFT JOIN albums a ON a.AlbumId = t.AlbumId
        WHERE pt.PlaylistId = :playlist_id
        ORDER BY t.Name ASC, t.TrackId ASC
    ");
    $trackQuery->execute(['playlist_id' => (int) $playlistId]);
    $tracks = $trackQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('Playlist view error: ' . $exception->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve playlist information. Please try again later.', 'playlists/index.php', 'Back to Playlists');
}

if (!function_exists('playlistFormatDuration')) {
    function playlistFormatDuration(int $milliseconds): string
    {
        $seconds = intdiv(max(0, $milliseconds), 1000);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;
        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $remainingSeconds)
            : sprintf('%d:%02d', $minutes, $remainingSeconds);
    }
}

$pageTitle = 'Playlist details';
$breadcrumbs = [
    ['label' => 'Playlists', 'url' => 'playlists/index.php'],
    ['label' => $playlist['Name']]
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
            <h1><?= e($playlist['Name']) ?></h1>
            <p class="page-description">
                <?= number_format(count($tracks)) ?> <?= count($tracks) === 1 ? 'track' : 'tracks' ?>
                <span aria-hidden="true">&middot;</span>
                Playlist #<?= (int) $playlist['PlaylistId'] ?>
            </p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('playlists/edit.php?id=' . (int) $playlist['PlaylistId'])) ?>"
               class="btn btn-outline btn-sm">
                <?= ui_icon('edit', 16) ?> Edit
            </a>
            <form action="<?= e(url('playlists/delete.php')) ?>" method="POST"
                  class="playlist-delete-form"
                  data-confirm
                  data-confirm-entity="playlist"
                  data-confirm-name="<?= e($playlist['Name']) ?>"
                  data-confirm-message="Its track links will be removed, but the tracks will remain in the catalogue.">
                <?= csrfField() ?>
                <input type="hidden" name="playlist_id" value="<?= (int) $playlist['PlaylistId'] ?>">
                <button type="submit" class="btn btn-danger btn-sm">
                    <?= ui_icon('trash', 16) ?> Delete
                </button>
            </form>
        </div>
    </div>

    <section class="card form-card">
        <div class="card-header">
            <div>
                <h2>Tracks</h2>
                <p>Tracks associated with this playlist.</p>
            </div>
            <span class="badge"><?= number_format(count($tracks)) ?></span>
        </div>
        <?php if (!$tracks): ?>
            <div class="card-body">
                <p class="empty-state">No tracks are associated with this playlist.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Track</th>
                            <th scope="col">Album</th>
                            <th scope="col">Composer</th>
                            <th scope="col">Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tracks as $track): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('tracks/view.php?id=' . (int) $track['TrackId'])) ?>">
                                        <?= e($track['Name']) ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if ($track['AlbumId'] !== null): ?>
                                        <a href="<?= e(url('albums/view.php?id=' . (int) $track['AlbumId'])) ?>">
                                            <?= e($track['AlbumTitle'] ?? 'Unknown Album') ?>
                                        </a>
                                    <?php else: ?>
                                        <?= e($track['AlbumTitle'] ?? 'Unknown Album') ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($track['Composer'] ?: 'Unknown') ?></td>
                                <td><?= e(playlistFormatDuration((int) ($track['Milliseconds'] ?? 0))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
