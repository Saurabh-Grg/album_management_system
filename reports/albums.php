<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('reports.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';

// --------------------------------------------------
// 1. Database connection
// --------------------------------------------------

$pdo = getPDO();

// --------------------------------------------------
// 2. Pagination
// --------------------------------------------------

$recordsPerPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

// --------------------------------------------------
// 3. Search
// --------------------------------------------------

$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';

// --------------------------------------------------
// 4. Artist filter
// --------------------------------------------------

$artistId = filter_input(INPUT_GET, 'artist_id', FILTER_VALIDATE_INT);

$artistId = ($artistId && $artistId > 0)
    ? $artistId
    : null;

// --------------------------------------------------
// 5. Sorting
// --------------------------------------------------

$allowedSortColumns = [
    'id' => 'a.AlbumId',
    'title' => 'a.Title',
    'artist' => 'ar.Name',
    'tracks' => 'TrackCount'
];

$sort = $_GET['sort'] ?? 'id';

if (!is_string($sort) || !array_key_exists($sort, $allowedSortColumns)) {
    $sort = 'id';
}

$order = $_GET['order'] ?? 'asc';

if (!is_string($order) || !in_array($order, ['asc', 'desc'], true)) {
    $order = 'asc';
}

$orderColumn = $allowedSortColumns[$sort];

// --------------------------------------------------
// 6. Load artist options
// --------------------------------------------------

$artists = $pdo->query("
    SELECT ArtistId, Name
    FROM artists
    ORDER BY Name ASC
")->fetchAll();

// --------------------------------------------------
// 7. Build search and filter conditions
// --------------------------------------------------

$whereConditions = [];
$params = [];

if ($search !== '') {
    $whereConditions[] = "(
        a.Title LIKE :search_title
        OR ar.Name LIKE :search_artist
    )";

    $searchValue = '%' . $search . '%';

    $params['search_title'] = $searchValue;
    $params['search_artist'] = $searchValue;
}

if ($artistId !== null) {
    $whereConditions[] = 'a.ArtistId = :artist_id';
    $params['artist_id'] = $artistId;
}

$whereSQL = '';

if (!empty($whereConditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $whereConditions);
}

// --------------------------------------------------
// 8. Count matching albums
// --------------------------------------------------

$countSQL = "
    SELECT COUNT(*)
    FROM albums a
    LEFT JOIN artists ar ON a.ArtistId = ar.ArtistId
    $whereSQL
";

$countStatement = $pdo->prepare($countSQL);
$countStatement->execute($params);

$totalRecords = (int) $countStatement->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($totalRecords / $recordsPerPage)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $recordsPerPage;

// --------------------------------------------------
// 9. Retrieve albums
// --------------------------------------------------

$albumSQL = "
    SELECT
        a.AlbumId,
        a.Title,
        a.ArtistId,
        ar.Name AS ArtistName,
        COUNT(t.TrackId) AS TrackCount
    FROM albums a
    LEFT JOIN artists ar ON a.ArtistId = ar.ArtistId
    LEFT JOIN tracks t ON a.AlbumId = t.AlbumId
    $whereSQL
    GROUP BY
        a.AlbumId,
        a.Title,
        a.ArtistId,
        ar.Name
    ORDER BY $orderColumn $order, a.AlbumId ASC
    LIMIT :limit OFFSET :offset
";

$albumStatement = $pdo->prepare($albumSQL);

foreach ($params as $key => $value) {
    $albumStatement->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$albumStatement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$albumStatement->bindValue(':offset', $offset, PDO::PARAM_INT);

$albumStatement->execute();

$albums = $albumStatement->fetchAll();

// --------------------------------------------------
// 10. Calculate total tracks in matching albums
// --------------------------------------------------

$trackCountSQL = "
    SELECT COUNT(t.TrackId)
    FROM albums a
    LEFT JOIN artists ar ON a.ArtistId = ar.ArtistId
    LEFT JOIN tracks t ON a.AlbumId = t.AlbumId
    $whereSQL
";

$trackCountStatement = $pdo->prepare($trackCountSQL);
$trackCountStatement->execute($params);

$totalTracksInAlbums = (int) $trackCountStatement->fetchColumn();

// --------------------------------------------------
// 11. Pagination URL helper
// --------------------------------------------------

function albumReportPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);

    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('reports/albums.php') . '?' . http_build_query($query);
}

// --------------------------------------------------
// 12. Shared layout configuration
// --------------------------------------------------

$pageTitle = 'Album Report';

$breadcrumbs = [
    ['label' => 'Reports', 'url' => url('reports/index.php')],
    ['label' => 'Album Report']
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
            <h1>Album Report</h1>

            <p class="page-description">
                View albums, their artists and the number of tracks in each album.
            </p>
        </div>

        <div class="page-actions">

            <a href="<?= e(url('albums/index.php')) ?>" class="btn btn-outline">
                Manage Albums
            </a>

            <a href="<?= e(url('reports/index.php')) ?>" class="btn btn-outline">
                Back to Reports
            </a>

        </div>

    </div>

    <!-- Summary cards -->

    <section class="reports-summary-grid">

        <div class="card reports-summary-card">

            <div>
                <p>Matching Albums</p>
                <h2><?= number_format($totalRecords) ?></h2>
            </div>

        </div>

        <div class="card reports-summary-card">

            <div>
                <p>Tracks in Matching Albums</p>
                <h2><?= number_format($totalTracksInAlbums) ?></h2>
            </div>

        </div>

    </section>

    <!-- Search and filters -->

    <section class="card filter-card">

        <div class="card-header">
            <h2>Search and Filter Albums</h2>
        </div>

        <div class="card-body">

            <form method="GET" action="<?= e(url('reports/albums.php')) ?>" class="filter-form">

                <div class="form-group">

                    <label for="search">Search</label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        class="form-control"
                        placeholder="Search album or artist..."
                        value="<?= e($search) ?>"
                    >

                </div>

                <div class="form-group">

                    <label for="artist_id">Artist</label>

                    <select
                        name="artist_id"
                        id="artist_id"
                        class="form-control"
                    >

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

                    <label for="sort">Sort By</label>

                    <select name="sort" id="sort" class="form-control">

                        <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>
                            Album ID
                        </option>

                        <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>
                            Album Title
                        </option>

                        <option value="artist" <?= $sort === 'artist' ? 'selected' : '' ?>>
                            Artist
                        </option>

                        <option value="tracks" <?= $sort === 'tracks' ? 'selected' : '' ?>>
                            Track Count
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="order">Order</label>

                    <select name="order" id="order" class="form-control">

                        <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>
                            Ascending
                        </option>

                        <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>
                            Descending
                        </option>

                    </select>

                </div>

                <div class="filter-actions">

                    <button type="submit" class="btn btn-primary">
                        Apply Filters
                    </button>

                    <a href="<?= e(url('reports/albums.php')) ?>" class="btn btn-outline">
                        Reset
                    </a>

                </div>

            </form>

            <div class="report-export-actions">

                <a
                    class="btn btn-success"
                    data-export-link
                    href="<?= e(url('reports/export.php') . '?' . http_build_query(array_merge($_GET, ['report' => 'albums']))) ?>"
                >
                    Export CSV
                </a>

            </div>

        </div>

    </section>

    <!-- Album report table -->

    <section class="card">

        <div class="card-header">

            <h2>Album Results</h2>

            <span class="results-count">
                <?= number_format($totalRecords) ?> matching albums
            </span>

        </div>

        <div class="card-body">

            <p class="results-info">
                Showing <?= count($albums) ?> of <?= number_format($totalRecords) ?> matching albums.
            </p>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Album ID</th>
                            <th>Album Title</th>
                            <th>Artist</th>
                            <th>Track Count</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($albums)): ?>

                            <tr>
                                <td colspan="5" class="empty-cell">
                                    No albums found matching your search.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($albums as $album): ?>

                                <tr>

                                    <td>
                                        <?= e($album['AlbumId']) ?>
                                    </td>

                                    <td>
                                        <a href="<?= e(url('albums/view.php?id=' . $album['AlbumId'])) ?>">
                                            <?= e($album['Title']) ?>
                                        </a>
                                    </td>

                                    <td>

                                        <?php if ($album['ArtistId'] !== null): ?>

                                            <a href="<?= e(url('artists/view.php?id=' . $album['ArtistId'])) ?>">
                                                <?= e($album['ArtistName'] ?? 'Unknown Artist') ?>
                                            </a>

                                        <?php else: ?>

                                            Unknown Artist

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= number_format((int) $album['TrackCount']) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="<?= e(url('albums/view.php?id=' . $album['AlbumId'])) ?>"
                                            class="btn btn-outline btn-sm"
                                        >
                                            View Album
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Pagination -->

            <?php if ($totalRecords > 0): ?>

                <div class="pagination">

                    <?php if ($page > 1): ?>

                        <a href="<?= e(albumReportPageUrl(['page' => $page - 1])) ?>">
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

                            <a href="<?= e(albumReportPageUrl(['page' => $i])) ?>">
                                <?= $i ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>

                        <a href="<?= e(albumReportPageUrl(['page' => $page + 1])) ?>">
                            Next
                        </a>

                    <?php else: ?>

                        <span class="disabled">Next</span>

                    <?php endif; ?>

                </div>

                <p class="results-info">
                    Page <?= $page ?> of <?= $totalPages ?>
                    (<?= $recordsPerPage ?> records per page)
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
