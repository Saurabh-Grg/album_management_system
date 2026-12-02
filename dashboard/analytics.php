<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('dashboard.view');

$pdo = getPDO();

// --------------------------------------------------
// Page configuration
// --------------------------------------------------

$pageTitle = 'Database Analytics';

$breadcrumbs = [
    ['label' => 'Analytics']
];

// --------------------------------------------------
// 1. Catalogue and sales statistics
// --------------------------------------------------

$totalTracks = (int) $pdo->query("
    SELECT COUNT(*) FROM tracks
")->fetchColumn();

$salesSummary = $pdo->query("
    SELECT
        COUNT(*) AS InvoiceCount,
        COALESCE(SUM(i.Total), 0) AS TotalRevenue,
        COALESCE(AVG(i.Total), 0) AS AverageInvoice,
        COUNT(DISTINCT i.CustomerId) AS CustomerCount,
        (
            SELECT COALESCE(SUM(ii.Quantity), 0)
            FROM invoice_items ii
        ) AS ItemsSold
    FROM invoices i
")->fetch();

// --------------------------------------------------
// 2. Genre distribution
// --------------------------------------------------

$genreSQL = "
    SELECT
        g.Name AS GenreName,
        COUNT(t.TrackId) AS TrackCount
    FROM tracks t
    LEFT JOIN genres g ON t.GenreId = g.GenreId
    GROUP BY g.GenreId, g.Name
    ORDER BY TrackCount DESC, GenreName ASC
";

$genreDistribution = $pdo->query($genreSQL)->fetchAll();

$maxGenreTracks = 0;

foreach ($genreDistribution as $genre) {
    $maxGenreTracks = max(
        $maxGenreTracks,
        (int) $genre['TrackCount']
    );
}

// --------------------------------------------------
// 3. Artists with the most albums
// --------------------------------------------------

$artistSQL = "
    SELECT
        ar.ArtistId,
        ar.Name AS ArtistName,
        COUNT(al.AlbumId) AS AlbumCount
    FROM artists ar
    LEFT JOIN albums al ON ar.ArtistId = al.ArtistId
    GROUP BY ar.ArtistId, ar.Name
    HAVING COUNT(al.AlbumId) > 0
    ORDER BY AlbumCount DESC, ArtistName ASC
    LIMIT 10
";

$artistAlbumStats = $pdo->query($artistSQL)->fetchAll();

$maxArtistAlbums = 0;

foreach ($artistAlbumStats as $artist) {
    $maxArtistAlbums = max(
        $maxArtistAlbums,
        (int) $artist['AlbumCount']
    );
}

// --------------------------------------------------
// 4. Albums with the most tracks
// --------------------------------------------------

$albumSQL = "
    SELECT
        al.AlbumId,
        al.Title AS AlbumTitle,
        ar.Name AS ArtistName,
        COUNT(t.TrackId) AS TrackCount
    FROM albums al
    LEFT JOIN artists ar ON al.ArtistId = ar.ArtistId
    LEFT JOIN tracks t ON al.AlbumId = t.AlbumId
    GROUP BY al.AlbumId, al.Title, ar.Name
    ORDER BY TrackCount DESC, AlbumTitle ASC
    LIMIT 10
";

$albumTrackStats = $pdo->query($albumSQL)->fetchAll();

$maxAlbumTracks = 0;

foreach ($albumTrackStats as $album) {
    $maxAlbumTracks = max(
        $maxAlbumTracks,
        (int) $album['TrackCount']
    );
}

// --------------------------------------------------
// 5. Presentation data (built from the results above)
// --------------------------------------------------

$topGenre  = $genreDistribution[0] ?? null;
$topArtist = $artistAlbumStats[0] ?? null;
$topAlbum  = $albumTrackStats[0] ?? null;

// Share of all tracks, used for percentages
$trackTotalForShare = max(1, $totalTracks);

// Genre mix: top 6 genres plus an "Other" segment
$mixLimit    = 6;
$mixSegments = [];
$otherTracks = 0;

foreach ($genreDistribution as $index => $genre) {
    $count = (int) $genre['TrackCount'];

    if ($index < $mixLimit) {
        $mixSegments[] = [
            'name'  => $genre['GenreName'] ?? 'Unassigned',
            'count' => $count,
            'tone'  => 'tone-' . ($index + 1),
        ];
    } else {
        $otherTracks += $count;
    }
}

if ($otherTracks > 0) {
    $mixSegments[] = [
        'name'  => 'Other',
        'count' => $otherTracks,
        'tone'  => 'tone-muted',
    ];
}

// Sales cards complement the catalogue totals on the main dashboard.
$summaryCards = [
    [
        'Total Revenue',
        '£' . number_format((float) $salesSummary['TotalRevenue'], 2),
        'reports',
        1,
    ],
    [
        'Invoices',
        number_format((int) $salesSummary['InvoiceCount']),
        'activity',
        5,
    ],
    [
        'Average Invoice',
        '£' . number_format((float) $salesSummary['AverageInvoice'], 2),
        'chart',
        4,
    ],
    [
        'Customers with Purchases',
        number_format((int) $salesSummary['CustomerCount']),
        'customers',
        2,
    ],
    [
        'Items Sold',
        number_format((int) $salesSummary['ItemsSold']),
        'tracks',
        3,
    ],
];

// --------------------------------------------------
// 6. Shared layout
// --------------------------------------------------

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require_once __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <!-- Page heading -->

    <div class="page-heading">
        <div>
            <h1>Database Analytics</h1>
            <p>
                Review sales performance alongside catalogue distribution and top rankings.
            </p>
        </div>
    </div>

    <!-- Quick navigation -->

    <!-- <div class="toolbar">

        <a href="<?= e(url('dashboard/index.php')) ?>" class="btn btn-outline">
            <?= ui_icon('dashboard', 17) ?> Back to Dashboard
        </a>

        <a href="<?= e(url('albums/index.php')) ?>" class="btn">
            <?= ui_icon('albums', 17) ?> Manage Albums
        </a>

        <a href="<?= e(url('artists/index.php')) ?>" class="btn">
            <?= ui_icon('artists', 17) ?> Manage Artists
        </a>

        <a href="<?= e(url('tracks/index.php')) ?>" class="btn">
            <?= ui_icon('tracks', 17) ?> Manage Tracks
        </a>

    </div> -->

    <!-- Sales performance summary -->

    <section class="stats-grid" aria-label="Sales performance summary">

        <?php foreach ($summaryCards as [$label, $value, $icon, $tone]): ?>

            <div class="stat-card tone-<?= (int) $tone ?>">

                <span class="stat-card-icon"><?= ui_icon($icon, 24) ?></span>

                <span class="stat-card-body">
                    <span class="stat-card-label"><?= e($label) ?></span>
                    <span class="stat-card-value">
                        <?= e($value) ?>
                    </span>
                </span>

            </div>

        <?php endforeach; ?>

    </section>

    <!-- Highlights -->

    <?php if ($topGenre || $topArtist || $topAlbum): ?>

        <section class="highlight-grid" aria-label="Catalogue highlights">

            <?php if ($topGenre): ?>
                <div class="highlight-card tone-1">
                    <div class="highlight-eyebrow">
                        <?= ui_icon('genres', 16) ?> Most popular genre
                    </div>
                    <h3 class="highlight-title">
                        <?= e($topGenre['GenreName'] ?? 'Unassigned') ?>
                    </h3>
                    <p class="highlight-meta">
                        <?= number_format((int) $topGenre['TrackCount']) ?> tracks
                        (<?= number_format(((int) $topGenre['TrackCount'] / $trackTotalForShare) * 100, 1) ?>% of catalogue)
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($topArtist): ?>
                <div class="highlight-card tone-2">
                    <div class="highlight-eyebrow">
                        <?= ui_icon('trophy', 16) ?> Most albums
                    </div>
                    <h3 class="highlight-title">
                        <a href="<?= e(url('artists/view.php?id=' . (int) $topArtist['ArtistId'])) ?>">
                            <?= e($topArtist['ArtistName']) ?>
                        </a>
                    </h3>
                    <p class="highlight-meta">
                        <?= number_format((int) $topArtist['AlbumCount']) ?> albums in the catalogue
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($topAlbum): ?>
                <div class="highlight-card tone-3">
                    <div class="highlight-eyebrow">
                        <?= ui_icon('tracks', 16) ?> Biggest album
                    </div>
                    <h3 class="highlight-title">
                        <a href="<?= e(url('albums/view.php?id=' . (int) $topAlbum['AlbumId'])) ?>">
                            <?= e($topAlbum['AlbumTitle']) ?>
                        </a>
                    </h3>
                    <p class="highlight-meta">
                        <?= number_format((int) $topAlbum['TrackCount']) ?> tracks
                        by <?= e($topAlbum['ArtistName'] ?? 'Unknown Artist') ?>
                    </p>
                </div>
            <?php endif; ?>

        </section>

    <?php endif; ?>

    <!-- Genre distribution -->

    <section class="card analytics-section">

        <div class="card-header">
            <div>
                <h2>Genre Distribution</h2>
                <p>Number of tracks belonging to each music genre.</p>
            </div>
        </div>

        <div class="card-body">

            <?php if (empty($genreDistribution)): ?>

                <p class="empty-state">No genre data available.</p>

            <?php else: ?>

                <!-- Overall mix -->
                <div class="stack-bar" role="img"
                     aria-label="Share of tracks by genre">
                    <?php foreach ($mixSegments as $segment): ?>
                        <?php $segmentShare = ($segment['count'] / $trackTotalForShare) * 100; ?>
                        <span class="stack-seg <?= e($segment['tone']) ?>"
                              style="--w: <?= number_format($segmentShare, 2, '.', '') ?>%;"
                              title="<?= e($segment['name']) ?>"></span>
                    <?php endforeach; ?>
                </div>

                <ul class="legend">
                    <?php foreach ($mixSegments as $segment): ?>
                        <li class="<?= e($segment['tone']) ?>">
                            <span class="legend-dot"></span>
                            <strong><?= e($segment['name']) ?></strong>
                            <em><?= number_format(($segment['count'] / $trackTotalForShare) * 100, 1) ?>%</em>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <hr style="border: 0; border-top: 1px solid var(--border); margin: 24px 0 16px;">

                <!-- Ranked list -->
                <div class="rank-list">

                    <?php foreach ($genreDistribution as $index => $genre): ?>

                        <?php
                        $trackCount = (int) $genre['TrackCount'];

                        $percentage = $maxGenreTracks > 0
                            ? ($trackCount / $maxGenreTracks) * 100
                            : 0;

                        $share = ($trackCount / $trackTotalForShare) * 100;

                        $genreName = $genre['GenreName'] ?? 'Unassigned';
                        ?>

                        <div class="rank-row tone-<?= ($index % 6) + 1 ?>">

                            <span class="rank-pos"><?= $index + 1 ?></span>

                            <div class="rank-label"><?= e($genreName) ?></div>

                            <div class="bar-track">
                                <div class="bar-fill"
                                     style="--w: <?= number_format($percentage, 2, '.', '') ?>%;"></div>
                            </div>

                            <div class="rank-value">
                                <?= number_format($trackCount) ?>
                                <small><?= number_format($share, 1) ?>%</small>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- Artists with most albums -->

    <section class="card analytics-section">

        <div class="card-header">
            <div>
                <h2>Artists with the Most Albums</h2>
                <p>Top 10 artists ranked by their number of albums.</p>
            </div>
        </div>

        <div class="card-body">

            <?php if (empty($artistAlbumStats)): ?>

                <p class="empty-state">No artist data available.</p>

            <?php else: ?>

                <div class="rank-list">

                    <?php foreach ($artistAlbumStats as $index => $artist): ?>

                        <?php
                        $albumCount = (int) $artist['AlbumCount'];

                        $percentage = $maxArtistAlbums > 0
                            ? ($albumCount / $maxArtistAlbums) * 100
                            : 0;
                        ?>

                        <div class="rank-row tone-2">

                            <span class="rank-pos"><?= $index + 1 ?></span>

                            <div class="rank-label">
                                <a href="<?= e(url('artists/view.php?id=' . (int) $artist['ArtistId'])) ?>">
                                    <?= e($artist['ArtistName']) ?>
                                </a>
                            </div>

                            <div class="bar-track">
                                <div class="bar-fill"
                                     style="--w: <?= number_format($percentage, 2, '.', '') ?>%;"></div>
                            </div>

                            <div class="rank-value">
                                <?= number_format($albumCount) ?>
                                <small>albums</small>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- Albums with most tracks -->

    <section class="card analytics-section">

        <div class="card-header">
            <div>
                <h2>Albums with the Most Tracks</h2>
                <p>Top 10 albums ranked by their number of tracks.</p>
            </div>
        </div>

        <div class="card-body">

            <?php if (empty($albumTrackStats)): ?>

                <p class="empty-state">No album data available.</p>

            <?php else: ?>

                <div class="rank-list">

                    <?php foreach ($albumTrackStats as $index => $album): ?>

                        <?php
                        $trackCount = (int) $album['TrackCount'];

                        $percentage = $maxAlbumTracks > 0
                            ? ($trackCount / $maxAlbumTracks) * 100
                            : 0;
                        ?>

                        <div class="rank-row tone-3">

                            <span class="rank-pos"><?= $index + 1 ?></span>

                            <div class="rank-label">
                                <a href="<?= e(url('albums/view.php?id=' . (int) $album['AlbumId'])) ?>">
                                    <?= e($album['AlbumTitle']) ?>
                                </a>
                                <small><?= e($album['ArtistName'] ?? 'Unknown Artist') ?></small>
                            </div>

                            <div class="bar-track">
                                <div class="bar-fill"
                                     style="--w: <?= number_format($percentage, 2, '.', '') ?>%;"></div>
                            </div>

                            <div class="rank-value">
                                <?= number_format($trackCount) ?>
                                <small>tracks</small>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>

<?php
require_once __DIR__ . '/../includes/layouts/footer.php';
?>