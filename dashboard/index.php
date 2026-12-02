<?php
/**
 * Chinook Management System
 * Main Dashboard
 */

// --------------------------------------------------
// 1. Required files
// --------------------------------------------------

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

$pdo = getPDO();
requirePermission('dashboard.view');

// --------------------------------------------------
// 2. Dashboard page settings
// --------------------------------------------------

$pageTitle = 'Dashboard';

$breadcrumbs = [
    ['label' => 'Dashboard']
];

// --------------------------------------------------
// 3. Dashboard summary statistics
// --------------------------------------------------

$totalAlbums = (int) $pdo->query("
    SELECT COUNT(*) FROM albums
")->fetchColumn();

$totalArtists = (int) $pdo->query("
    SELECT COUNT(*) FROM artists
")->fetchColumn();

$totalTracks = (int) $pdo->query("
    SELECT COUNT(*) FROM tracks
")->fetchColumn();

$totalGenres = (int) $pdo->query("
    SELECT COUNT(*) FROM genres
")->fetchColumn();

$totalMediaTypes = (int) $pdo->query("
    SELECT COUNT(*) FROM media_types
")->fetchColumn();

// --------------------------------------------------
// 4. Average tracks per album
// --------------------------------------------------

$averageTracks = (float) $pdo->query("
    SELECT
        COUNT(t.TrackId) / NULLIF(COUNT(DISTINCT a.AlbumId), 0)
    FROM albums a
    LEFT JOIN tracks t ON a.AlbumId = t.AlbumId
")->fetchColumn();

// Extra ratios calculated from the totals above (no extra queries needed).
$albumsPerArtist = $totalArtists > 0 ? $totalAlbums / $totalArtists : 0;
$tracksPerArtist = $totalArtists > 0 ? $totalTracks / $totalArtists : 0;

// --------------------------------------------------
// 5. Recent albums
// --------------------------------------------------

$recentAlbums = $pdo->query("
    SELECT
        a.AlbumId,
        a.Title,
        ar.Name AS ArtistName
    FROM albums a
    LEFT JOIN artists ar ON a.ArtistId = ar.ArtistId
    ORDER BY a.AlbumId DESC
    LIMIT 5
")->fetchAll();

// --------------------------------------------------
// 6. Recent artists
// --------------------------------------------------

$recentArtists = $pdo->query("
    SELECT ArtistId, Name
    FROM artists
    ORDER BY ArtistId DESC
    LIMIT 5
")->fetchAll();

// --------------------------------------------------
// 7. Recent tracks
// --------------------------------------------------

$recentTracks = $pdo->query("
    SELECT
        t.TrackId,
        t.Name,
        a.Title AS AlbumTitle
    FROM tracks t
    LEFT JOIN albums a ON t.AlbumId = a.AlbumId
    ORDER BY t.TrackId DESC
    LIMIT 5
")->fetchAll();

// --------------------------------------------------
// 8. Genre distribution for dashboard chart
// --------------------------------------------------

$genreChartData = $pdo->query("
    SELECT
        g.Name AS GenreName,
        COUNT(t.TrackId) AS TrackCount
    FROM genres g
    LEFT JOIN tracks t ON g.GenreId = t.GenreId
    GROUP BY g.GenreId, g.Name
    HAVING COUNT(t.TrackId) > 0
    ORDER BY TrackCount DESC
    LIMIT 8
")->fetchAll();

// --------------------------------------------------
// 9. Presentation data
// --------------------------------------------------

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

// Summary cards: label, value, icon, colour tone (1-6), link
$statCards = [
    ['Total Albums', $totalAlbums,     'albums',    1, 'albums/index.php'],
    ['Total Artists', $totalArtists,   'artists',   2, 'artists/index.php'],
    ['Total Tracks', $totalTracks,     'tracks',    3, 'tracks/index.php'],
    ['Genres', $totalGenres,           'genres',    4, 'genres/index.php'],
    ['Media Types', $totalMediaTypes,  'media',     5, 'media-types/index.php'],
];

// Quick action tiles: title, description, icon, tone, link
$quickActions = [
    ['Add Album',   'Create an album with tracks', 'plus',  1, 'albums/create.php'],
    ['Add Artist',  'Register a new artist',       'plus',  2, 'artists/create.php'],
    ['Add Track',   'Add a track to an album',     'plus',  3, 'tracks/create.php'],
    ['Analytics',   'Charts and top rankings',     'chart', 5, 'dashboard/analytics.php'],
];

$genreChartJson = json_encode(
    $genreChartData,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

// --------------------------------------------------
// 10. Shared application layout
// --------------------------------------------------

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';

?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <!-- Welcome banner -->

    <section class="hero" aria-label="Welcome">

        <div class="hero-body">

            <span class="hero-eyebrow">Catalogue overview</span>

            <h1><?= e($greeting) ?>, welcome back</h1>

            <p>
                Your catalogue holds <strong><?= number_format($totalAlbums) ?> albums</strong>
                and <strong><?= number_format($totalTracks) ?> tracks</strong>
                from <?= number_format($totalArtists) ?> artists.
                Here's a quick look at what's in the Chinook database.
            </p>

            <div class="hero-actions">

                <a href="<?= e(url('albums/create.php')) ?>" class="btn btn-light">
                    <?= ui_icon('plus', 18) ?> Add Album
                </a>

                <a href="<?= e(url('dashboard/analytics.php')) ?>" class="btn btn-ghost">
                    <?= ui_icon('chart', 18) ?> View Analytics
                </a>

            </div>

        </div>

        <!-- Decorative equaliser animation -->
        <div class="hero-eq" aria-hidden="true">
            <span></span><span></span><span></span><span></span>
            <span></span><span></span><span></span>
        </div>

    </section>


    <!-- Summary statistics -->

    <section class="stats-grid" aria-label="Database summary">

        <?php foreach ($statCards as [$label, $value, $icon, $tone, $link]): ?>

            <a href="<?= e(url($link)) ?>" class="stat-card tone-<?= (int) $tone ?>">

                <span class="stat-card-icon"><?= ui_icon($icon, 24) ?></span>

                <span class="stat-card-body">
                    <span class="stat-card-label"><?= e($label) ?></span>
                    <span
    class="stat-card-value js-counter"
    data-count="<?= (int) $value ?>"
>
    <?= number_format($value) ?>
</span>
                </span>

            </a>

        <?php endforeach; ?>

    </section>


    <!-- Quick actions and insights -->

    <div class="dashboard-split">

        <section class="card">

            <div class="card-header">
                <div>
                    <h2>Quick Actions</h2>
                    <p>Jump straight to common tasks</p>
                </div>
            </div>

            <div class="card-body">

                <div class="action-grid">

                    <?php foreach ($quickActions as [$title, $text, $icon, $tone, $link]): ?>

                        <a href="<?= e(url($link)) ?>" class="action-tile tone-<?= (int) $tone ?>">

                            <span class="action-tile-icon"><?= ui_icon($icon, 20) ?></span>

                            <span class="action-tile-content">
                                <strong><?= e($title) ?></strong>
                                <span><?= e($text) ?></span>
                            </span>

                        </a>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>


        <section class="card">

            <div class="card-header">
                <div>
                    <h2>Catalogue Insights</h2>
                    <p>Averages across your library</p>
                </div>
            </div>

            <div class="card-body">

                <div class="insight-list">

                    <div class="insight-row tone-1">
                        <span class="insight-label">
                            <span class="insight-dot"><?= ui_icon('tracks', 18) ?></span>
                            Tracks per album
                        </span>
                        <span class="insight-value"><?= number_format($averageTracks, 2) ?></span>
                    </div>

                    <div class="insight-row tone-2">
                        <span class="insight-label">
                            <span class="insight-dot"><?= ui_icon('albums', 18) ?></span>
                            Albums per artist
                        </span>
                        <span class="insight-value"><?= number_format($albumsPerArtist, 2) ?></span>
                    </div>

                    <div class="insight-row tone-3">
                        <span class="insight-label">
                            <span class="insight-dot"><?= ui_icon('artists', 18) ?></span>
                            Tracks per artist
                        </span>
                        <span class="insight-value"><?= number_format($tracksPerArtist, 2) ?></span>
                    </div>

                </div>

            </div>

        </section>

    </div>

    
    <!-- Genre analytics chart -->
<!-- 
<section class="card dashboard-chart-card" data-reveal>

    <div class="card-header">
        <div>
            <h2>Genre Distribution</h2>
            <p>Track distribution across the most represented genres</p>
        </div>

        <span class="chart-period-label">Top 8 genres</span>
    </div>

    <div class="card-body">
        <?php if (empty($genreChartData)): ?>

            <p class="empty-state">No genre data is available.</p>

        <?php else: ?>

            <div class="dashboard-chart-wrapper">
                <canvas
                    id="genre-chart"
                    aria-label="Bar chart showing the number of tracks in the eight most represented genres"
                    role="img"
                ></canvas>
            </div>

            <script type="application/json" id="genre-chart-data"><?= $genreChartJson ?></script>

        <?php endif; ?>
    </div>

</section>
<div>
        
    </div> -->


    <!-- Recently added records -->

    <div class="dashboard-tables">

        <!-- Recent Albums -->

        <section class="card">

            <div class="card-header">
                <h2>Recent Albums</h2>

                <a href="<?= e(url('albums/index.php')) ?>" class="link-arrow">
                    View all <?= ui_icon('arrow', 14) ?>
                </a>
            </div>

            <?php if (empty($recentAlbums)): ?>

                <p class="empty-state">No albums available.</p>

            <?php else: ?>

                <ul class="recent-list">

                    <?php foreach ($recentAlbums as $i => $album): ?>

                        <li class="recent-item">

                            <span class="recent-avatar tone-<?= ($i % 6) + 1 ?>">
                                <?= e(ui_initial($album['Title'])) ?>
                            </span>

                            <span class="recent-text">
                                <a class="recent-title"
                                   href="<?= e(url('albums/view.php?id=' . (int) $album['AlbumId'])) ?>">
                                    <?= e($album['Title']) ?>
                                </a>
                                <span class="recent-sub">
                                    <?= e($album['ArtistName'] ?? 'Unknown Artist') ?>
                                </span>
                            </span>

                            <span class="recent-id">#<?= (int) $album['AlbumId'] ?></span>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </section>


        <!-- Recent Artists -->

        <section class="card">

            <div class="card-header">
                <h2>Recent Artists</h2>

                <a href="<?= e(url('artists/index.php')) ?>" class="link-arrow">
                    View all <?= ui_icon('arrow', 14) ?>
                </a>
            </div>

            <?php if (empty($recentArtists)): ?>

                <p class="empty-state">No artists available.</p>

            <?php else: ?>

                <ul class="recent-list">

                    <?php foreach ($recentArtists as $i => $artist): ?>

                        <li class="recent-item">

                            <span class="recent-avatar tone-<?= (($i + 1) % 6) + 1 ?>">
                                <?= e(ui_initial($artist['Name'])) ?>
                            </span>

                            <span class="recent-text">
                                <a class="recent-title"
                                   href="<?= e(url('artists/view.php?id=' . (int) $artist['ArtistId'])) ?>">
                                    <?= e($artist['Name']) ?>
                                </a>
                                <span class="recent-sub">Artist</span>
                            </span>

                            <span class="recent-id">#<?= (int) $artist['ArtistId'] ?></span>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </section>


        <!-- Recent Tracks -->

        <section class="card">

            <div class="card-header">
                <h2>Recent Tracks</h2>

                <a href="<?= e(url('tracks/index.php')) ?>" class="link-arrow">
                    View all <?= ui_icon('arrow', 14) ?>
                </a>
            </div>

            <?php if (empty($recentTracks)): ?>

                <p class="empty-state">No tracks available.</p>

            <?php else: ?>

                <ul class="recent-list">

                    <?php foreach ($recentTracks as $i => $track): ?>

                        <li class="recent-item">

                            <span class="recent-avatar tone-<?= (($i + 2) % 6) + 1 ?>">
                                <?= ui_icon('note', 18) ?>
                            </span>

                            <span class="recent-text">
                                <a class="recent-title"
                                   href="<?= e(url('tracks/view.php?id=' . (int) $track['TrackId'])) ?>">
                                    <?= e($track['Name']) ?>
                                </a>
                                <span class="recent-sub">
                                    <?= e($track['AlbumTitle'] ?? 'Unknown Album') ?>
                                </span>
                            </span>

                            <span class="recent-id">#<?= (int) $track['TrackId'] ?></span>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </section>

    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="<?= e(url('assets/js/dashboard.js')) ?>"></script>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>