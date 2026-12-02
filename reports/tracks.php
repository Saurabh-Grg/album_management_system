<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('reports.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';

$pdo = getPDO();

// --------------------------------------------------
// 1. Search
// --------------------------------------------------

$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';

// --------------------------------------------------
// 2. Filters
// --------------------------------------------------

$albumId = filter_var(
    is_scalar($_GET['album'] ?? null) ? $_GET['album'] : '',
    FILTER_VALIDATE_INT
);

$artistId = filter_var(
    is_scalar($_GET['artist'] ?? null) ? $_GET['artist'] : '',
    FILTER_VALIDATE_INT
);

$genreId = filter_var(
    is_scalar($_GET['genre'] ?? null) ? $_GET['genre'] : '',
    FILTER_VALIDATE_INT
);

$mediaTypeId = filter_var(
    is_scalar($_GET['media_type'] ?? null) ? $_GET['media_type'] : '',
    FILTER_VALIDATE_INT
);

$albumId = ($albumId !== false && $albumId > 0) ? $albumId : null;
$artistId = ($artistId !== false && $artistId > 0) ? $artistId : null;
$genreId = ($genreId !== false && $genreId > 0) ? $genreId : null;
$mediaTypeId = ($mediaTypeId !== false && $mediaTypeId > 0) ? $mediaTypeId : null;

// --------------------------------------------------
// 3. Sorting
// --------------------------------------------------

$allowedSorts = [
    'id' => 't.TrackId',
    'name' => 't.Name',
    'album' => 'al.Title',
    'artist' => 'ar.Name',
    'duration' => 't.Milliseconds',
    'price' => 't.UnitPrice'
];

$sort = $_GET['sort'] ?? 'name';

if (!is_string($sort) || !array_key_exists($sort, $allowedSorts)) {
    $sort = 'name';
}

$sortColumn = $allowedSorts[$sort];

$direction = strtolower(requestString($_GET['direction'] ?? null) ?? 'asc');

if (!is_string($direction) || !in_array($direction, ['asc', 'desc'], true)) {
    $direction = 'asc';
}

$orderDirection = strtoupper($direction);

// --------------------------------------------------
// 4. Pagination
// --------------------------------------------------

$perPage = 10;

$page = filter_var(
    is_scalar($_GET['page'] ?? null) ? $_GET['page'] : 1,
    FILTER_VALIDATE_INT
);

if ($page === false || $page < 1) {
    $page = 1;
}

// --------------------------------------------------
// 5. Build search and filter conditions
// --------------------------------------------------

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(
        t.Name LIKE :search_name
        OR t.Composer LIKE :search_composer
        OR al.Title LIKE :search_album
        OR ar.Name LIKE :search_artist
    )';

    $searchValue = '%' . $search . '%';

    $params['search_name'] = $searchValue;
    $params['search_composer'] = $searchValue;
    $params['search_album'] = $searchValue;
    $params['search_artist'] = $searchValue;
}

if ($albumId !== null) {
    $conditions[] = 't.AlbumId = :album_id';
    $params['album_id'] = $albumId;
}

if ($artistId !== null) {
    $conditions[] = 'al.ArtistId = :artist_id';
    $params['artist_id'] = $artistId;
}

if ($genreId !== null) {
    $conditions[] = 't.GenreId = :genre_id';
    $params['genre_id'] = $genreId;
}

if ($mediaTypeId !== null) {
    $conditions[] = 't.MediaTypeId = :media_type_id';
    $params['media_type_id'] = $mediaTypeId;
}

$whereSQL = '';

if (!empty($conditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $conditions);
}

// --------------------------------------------------
// 6. Load dropdown options
// --------------------------------------------------

$albums = $pdo->query("
    SELECT AlbumId, Title
    FROM albums
    ORDER BY Title ASC
")->fetchAll(PDO::FETCH_ASSOC);

$artists = $pdo->query("
    SELECT ArtistId, Name
    FROM artists
    ORDER BY Name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$genres = $pdo->query("
    SELECT GenreId, Name
    FROM genres
    ORDER BY Name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$mediaTypes = $pdo->query("
    SELECT MediaTypeId, Name
    FROM media_types
    ORDER BY Name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// 7. Count matching tracks
// --------------------------------------------------

$countSQL = "
    SELECT COUNT(*)
    FROM tracks t
    LEFT JOIN albums al
        ON t.AlbumId = al.AlbumId
    LEFT JOIN artists ar
        ON al.ArtistId = ar.ArtistId
    LEFT JOIN genres g
        ON t.GenreId = g.GenreId
    LEFT JOIN media_types mt
        ON t.MediaTypeId = mt.MediaTypeId
    $whereSQL
";

$countStatement = $pdo->prepare($countSQL);
$countStatement->execute($params);

$totalTracks = (int) $countStatement->fetchColumn();

// --------------------------------------------------
// 8. Summary information
// --------------------------------------------------

$summarySQL = "
    SELECT
        COUNT(*) AS TrackCount,
        COALESCE(SUM(t.Milliseconds), 0) AS TotalMilliseconds,
        COALESCE(AVG(t.UnitPrice), 0) AS AveragePrice
    FROM tracks t
    LEFT JOIN albums al
        ON t.AlbumId = al.AlbumId
    LEFT JOIN artists ar
        ON al.ArtistId = ar.ArtistId
    LEFT JOIN genres g
        ON t.GenreId = g.GenreId
    LEFT JOIN media_types mt
        ON t.MediaTypeId = mt.MediaTypeId
    $whereSQL
";

$summaryStatement = $pdo->prepare($summarySQL);
$summaryStatement->execute($params);

$summary = $summaryStatement->fetch(PDO::FETCH_ASSOC);

// --------------------------------------------------
// 9. Calculate pagination
// --------------------------------------------------

$totalPages = max(
    1,
    (int) ceil($totalTracks / $perPage)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// --------------------------------------------------
// 10. Retrieve tracks
// --------------------------------------------------

$reportSQL = "
    SELECT
        t.TrackId,
        t.Name AS TrackName,
        t.Composer,
        t.Milliseconds,
        t.UnitPrice,
        al.AlbumId,
        al.Title AS AlbumTitle,
        ar.ArtistId,
        ar.Name AS ArtistName,
        g.Name AS GenreName,
        mt.Name AS MediaTypeName
    FROM tracks t
    LEFT JOIN albums al
        ON t.AlbumId = al.AlbumId
    LEFT JOIN artists ar
        ON al.ArtistId = ar.ArtistId
    LEFT JOIN genres g
        ON t.GenreId = g.GenreId
    LEFT JOIN media_types mt
        ON t.MediaTypeId = mt.MediaTypeId
    $whereSQL
    ORDER BY $sortColumn $orderDirection, t.TrackId ASC
    LIMIT :limit OFFSET :offset
";

$reportStatement = $pdo->prepare($reportSQL);

foreach ($params as $key => $value) {
    $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;

    $reportStatement->bindValue(':' . $key, $value, $type);
}

$reportStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$reportStatement->bindValue(':offset', $offset, PDO::PARAM_INT);

$reportStatement->execute();

$tracks = $reportStatement->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// 11. Format track duration
// --------------------------------------------------

function formatTrackDuration($milliseconds): string
{
    $seconds = (int) floor((int) $milliseconds / 1000);

    $minutes = intdiv($seconds, 60);
    $remainingSeconds = $seconds % 60;

    return sprintf('%d:%02d', $minutes, $remainingSeconds);
}

// --------------------------------------------------
// 12. Pagination URL helper
// --------------------------------------------------

function trackReportPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);

    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('reports/tracks.php') . '?' . http_build_query($query);
}

// --------------------------------------------------
// 13. Shared layout configuration
// --------------------------------------------------

$pageTitle = 'Track Report';

$breadcrumbs = [
    ['label' => 'Reports', 'url' => url('reports/index.php')],
    ['label' => 'Track Report']
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';

?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <?php flash_render(); ?>

    <!-- Page heading -->

    <div class="page-head">

        <div>
            <h1>Track Report</h1>

            <p class="page-description">
                Explore tracks, their albums, artists, genres, media types and prices.
            </p>
        </div>

        <div class="page-actions">

            <a href="<?= e(url('tracks/index.php')) ?>" class="btn btn-outline">
                Manage Tracks
            </a>

            <a href="<?= e(url('reports/index.php')) ?>" class="btn btn-outline">
                Back to Reports
            </a>

        </div>

    </div>

    <!-- Summary cards -->

    <section class="reports-summary-grid reports-tracks-summary">

        <div class="card reports-summary-card">

            <div>
                <p>Total Matching Tracks</p>
                <h2><?= number_format((int) $summary['TrackCount']) ?></h2>
            </div>

        </div>

        <div class="card reports-summary-card">

            <div>
                <p>Total Duration</p>
                <h2><?= e(formatTrackDuration($summary['TotalMilliseconds'])) ?></h2>
            </div>

        </div>

        <div class="card reports-summary-card">

            <div>
                <p>Average Unit Price</p>
                <h2>&pound;<?= number_format((float) $summary['AveragePrice'], 2) ?></h2>
            </div>

        </div>

    </section>

    <!-- Search and filters -->

    <section class="card filter-card">

        <div class="card-header">
            <h2>Search and Filter Tracks</h2>
        </div>

        <div class="card-body">

            <form
                method="GET"
                action="<?= e(url('reports/tracks.php')) ?>"
                class="filter-form reports-tracks-filter-form"
            >

                <div class="form-group">

                    <label for="search">Search</label>

                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="form-control"
                        placeholder="Track, composer, album or artist..."
                        value="<?= e($search) ?>"
                    >

                </div>

                <div class="form-group">

                    <label for="album">Album</label>

                    <select name="album" id="album" class="form-control">

                        <option value="">All Albums</option>

                        <?php foreach ($albums as $album): ?>

                            <option
                                value="<?= e($album['AlbumId']) ?>"
                                <?= $albumId === (int) $album['AlbumId'] ? 'selected' : '' ?>
                            >
                                <?= e($album['Title']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="artist">Artist</label>

                    <select name="artist" id="artist" class="form-control">

                        <option value="">All Artists</option>

                        <?php foreach ($artists as $artist): ?>

                            <option
                                value="<?= e($artist['ArtistId']) ?>"
                                <?= $artistId === (int) $artist['ArtistId'] ? 'selected' : '' ?>
                            >
                                <?= e($artist['Name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="genre">Genre</label>

                    <select name="genre" id="genre" class="form-control">

                        <option value="">All Genres</option>

                        <?php foreach ($genres as $genre): ?>

                            <option
                                value="<?= e($genre['GenreId']) ?>"
                                <?= $genreId === (int) $genre['GenreId'] ? 'selected' : '' ?>
                            >
                                <?= e($genre['Name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="media_type">Media Type</label>

                    <select name="media_type" id="media_type" class="form-control">

                        <option value="">All Media Types</option>

                        <?php foreach ($mediaTypes as $mediaType): ?>

                            <option
                                value="<?= e($mediaType['MediaTypeId']) ?>"
                                <?= $mediaTypeId === (int) $mediaType['MediaTypeId'] ? 'selected' : '' ?>
                            >
                                <?= e($mediaType['Name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="sort">Sort By</label>

                    <select name="sort" id="sort" class="form-control">

                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>
                            Track Name
                        </option>

                        <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>
                            Track ID
                        </option>

                        <option value="album" <?= $sort === 'album' ? 'selected' : '' ?>>
                            Album
                        </option>

                        <option value="artist" <?= $sort === 'artist' ? 'selected' : '' ?>>
                            Artist
                        </option>

                        <option value="duration" <?= $sort === 'duration' ? 'selected' : '' ?>>
                            Duration
                        </option>

                        <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>
                            Unit Price
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="direction">Order</label>

                    <select name="direction" id="direction" class="form-control">

                        <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>
                            Ascending
                        </option>

                        <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>
                            Descending
                        </option>

                    </select>

                </div>

                <div class="filter-actions">

                    <button type="submit" class="btn btn-primary">
                        Apply Filters
                    </button>

                    <a href="<?= e(url('reports/tracks.php')) ?>" class="btn btn-outline">
                        Reset
                    </a>

                </div>

            </form>

            <div class="report-export-actions">

                <a
                    class="btn btn-success"
                    data-export-link
                    href="<?= e(url('reports/export.php') . '?' . http_build_query(array_merge($_GET, ['report' => 'tracks']))) ?>"
                >
                    Export CSV
                </a>

            </div>

        </div>

    </section>

    <!-- Track report table -->

    <section class="card">

        <div class="card-header">

            <h2>Track Results</h2>

            <span class="results-count">
                <?= number_format($totalTracks) ?> matching tracks
            </span>

        </div>

        <div class="card-body">

            <p class="results-info">
                Showing
                <?= $totalTracks > 0 ? $offset + 1 : 0 ?>
                to
                <?= min($offset + $perPage, $totalTracks) ?>
                of
                <?= number_format($totalTracks) ?>
                tracks.
            </p>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Track ID</th>
                            <th>Track Name</th>
                            <th>Album</th>
                            <th>Artist</th>
                            <th>Genre</th>
                            <th>Media Type</th>
                            <th>Duration</th>
                            <th>Unit Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($tracks)): ?>

                            <tr>
                                <td colspan="9" class="empty-cell">
                                    No tracks found matching your criteria.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($tracks as $track): ?>

                                <tr>

                                    <td>
                                        <?= e($track['TrackId']) ?>
                                    </td>

                                    <td>
                                        <?= e($track['TrackName']) ?>
                                    </td>

                                    <td>

                                        <?php if ($track['AlbumId'] !== null): ?>

                                            <a href="<?= e(url('albums/view.php?id=' . $track['AlbumId'])) ?>">
                                                <?= e($track['AlbumTitle'] ?? 'N/A') ?>
                                            </a>

                                        <?php else: ?>

                                            N/A

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($track['ArtistId'] !== null): ?>

                                            <a href="<?= e(url('artists/view.php?id=' . $track['ArtistId'])) ?>">
                                                <?= e($track['ArtistName'] ?? 'N/A') ?>
                                            </a>

                                        <?php else: ?>

                                            N/A

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= e($track['GenreName'] ?? 'N/A') ?>
                                    </td>

                                    <td>
                                        <?= e($track['MediaTypeName'] ?? 'N/A') ?>
                                    </td>

                                    <td>
                                        <?= e(formatTrackDuration($track['Milliseconds'] ?? 0)) ?>
                                    </td>

                                    <td>
                                        &pound;<?= number_format((float) $track['UnitPrice'], 2) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="<?= e(url('tracks/view.php?id=' . $track['TrackId'])) ?>"
                                            class="btn btn-outline btn-sm"
                                        >
                                            View Track
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Pagination -->

            <?php if ($totalTracks > 0): ?>

                <div class="pagination">

                    <?php if ($page > 1): ?>

                        <a href="<?= e(trackReportPageUrl(['page' => $page - 1])) ?>">
                            Previous
                        </a>

                    <?php else: ?>

                        <span class="disabled">Previous</span>

                    <?php endif; ?>

                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    ?>

                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                        <?php if ($i === $page): ?>

                            <span class="active"><?= $i ?></span>

                        <?php else: ?>

                            <a href="<?= e(trackReportPageUrl(['page' => $i])) ?>">
                                <?= $i ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>

                        <a href="<?= e(trackReportPageUrl(['page' => $page + 1])) ?>">
                            Next
                        </a>

                    <?php else: ?>

                        <span class="disabled">Next</span>

                    <?php endif; ?>

                </div>

                <p class="results-info">
                    Page <?= $page ?> of <?= $totalPages ?>
                    (<?= $perPage ?> records per page)
                </p>

            <?php endif; ?>

        </div>

    </section>

</main>

<!-- CSV download frame and success dialog -->

<iframe
    id="report-download-frame"
    name="report-download-frame"
    title="Report download"
    style="display: none;"
></iframe>

<dialog id="download-success-dialog">

    <div class="download-dialog-content">

        <div class="download-success-icon">&#10003;</div>

        <h2>Download successful!</h2>

        <p>Your report has been downloaded successfully.</p>

        <button type="button" id="close-download-dialog">
            OK
        </button>

    </div>

</dialog>

<script src="<?= e(url('assets/js/report-export.js')) ?>"></script>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
