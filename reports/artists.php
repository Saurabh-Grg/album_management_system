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
// 2. Sorting
// --------------------------------------------------

$allowedSorts = [
    'id' => 'ar.ArtistId',
    'name' => 'ar.Name',
    'albums' => 'AlbumCount',
    'tracks' => 'TrackCount'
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
// 3. Pagination
// --------------------------------------------------

$perPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

// --------------------------------------------------
// 4. Search condition
// --------------------------------------------------

$whereSQL = '';
$params = [];

if ($search !== '') {
    $whereSQL = 'WHERE ar.Name LIKE :search';
    $params['search'] = '%' . $search . '%';
}

// --------------------------------------------------
// 5. Count matching artists
// --------------------------------------------------

$countSQL = "
    SELECT COUNT(*)
    FROM artists ar
    $whereSQL
";

$countStatement = $pdo->prepare($countSQL);
$countStatement->execute($params);

$totalArtists = (int) $countStatement->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($totalArtists / $perPage)
);

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// --------------------------------------------------
// 6. Summary information for matching artists
// --------------------------------------------------

$summarySQL = "
    SELECT
        COUNT(DISTINCT ar.ArtistId) AS ArtistCount,
        COUNT(DISTINCT al.AlbumId) AS AlbumCount,
        COUNT(DISTINCT t.TrackId) AS TrackCount
    FROM artists ar
    LEFT JOIN albums al
        ON ar.ArtistId = al.ArtistId
    LEFT JOIN tracks t
        ON al.AlbumId = t.AlbumId
    $whereSQL
";

$summaryStatement = $pdo->prepare($summarySQL);
$summaryStatement->execute($params);

$summary = $summaryStatement->fetch(PDO::FETCH_ASSOC);

// --------------------------------------------------
// 7. Retrieve artist report
// --------------------------------------------------

$reportSQL = "
    SELECT
        ar.ArtistId,
        ar.Name,
        COUNT(DISTINCT al.AlbumId) AS AlbumCount,
        COUNT(DISTINCT t.TrackId) AS TrackCount
    FROM artists ar
    LEFT JOIN albums al
        ON ar.ArtistId = al.ArtistId
    LEFT JOIN tracks t
        ON al.AlbumId = t.AlbumId
    $whereSQL
    GROUP BY ar.ArtistId, ar.Name
    ORDER BY $sortColumn $orderDirection, ar.ArtistId ASC
    LIMIT :limit OFFSET :offset
";

$reportStatement = $pdo->prepare($reportSQL);

foreach ($params as $key => $value) {
    $reportStatement->bindValue(
        ':' . $key,
        $value,
        PDO::PARAM_STR
    );
}

$reportStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$reportStatement->bindValue(':offset', $offset, PDO::PARAM_INT);

$reportStatement->execute();

$artists = $reportStatement->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------
// 8. Pagination URL helper
// --------------------------------------------------

function artistReportPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);

    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('reports/artists.php') . '?' . http_build_query($query);
}

// --------------------------------------------------
// 9. Shared layout configuration
// --------------------------------------------------

$pageTitle = 'Artist Report';

$breadcrumbs = [
    ['label' => 'Reports', 'url' => url('reports/index.php')],
    ['label' => 'Artist Report']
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
            <h1>Artist Report</h1>

            <p class="page-description">
                View artists and the number of albums and tracks associated with each artist.
            </p>
        </div>

        <div class="page-actions">

            <a href="<?= e(url('artists/index.php')) ?>" class="btn btn-outline">
                Manage Artists
            </a>

            <a href="<?= e(url('reports/index.php')) ?>" class="btn btn-outline">
                Back to Reports
            </a>

        </div>

    </div>

    <!-- Summary cards -->

    <section class="reports-summary-grid reports-artists-summary">

        <div class="card reports-summary-card">

            <div>
                <p>Total Artists</p>
                <h2><?= number_format((int) $summary['ArtistCount']) ?></h2>
            </div>

        </div>

        <div class="card reports-summary-card">

            <div>
                <p>Total Albums</p>
                <h2><?= number_format((int) $summary['AlbumCount']) ?></h2>
            </div>

        </div>

        <div class="card reports-summary-card">

            <div>
                <p>Total Tracks</p>
                <h2><?= number_format((int) $summary['TrackCount']) ?></h2>
            </div>

        </div>

    </section>

    <!-- Search and sorting -->

    <section class="card filter-card">

        <div class="card-header">
            <h2>Search and Sort Artists</h2>
        </div>

        <div class="card-body">

            <form method="GET" action="<?= e(url('reports/artists.php')) ?>" class="filter-form">

                <div class="form-group">

                    <label for="search">Search Artist</label>

                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="form-control"
                        placeholder="Search artist name..."
                        value="<?= e($search) ?>"
                    >

                </div>

                <div class="form-group">

                    <label for="sort">Sort By</label>

                    <select name="sort" id="sort" class="form-control">

                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>
                            Artist Name
                        </option>

                        <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>
                            Artist ID
                        </option>

                        <option value="albums" <?= $sort === 'albums' ? 'selected' : '' ?>>
                            Number of Albums
                        </option>

                        <option value="tracks" <?= $sort === 'tracks' ? 'selected' : '' ?>>
                            Number of Tracks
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

                    <a href="<?= e(url('reports/artists.php')) ?>" class="btn btn-outline">
                        Reset
                    </a>

                </div>

            </form>

            <div class="report-export-actions">

                <a
                    class="btn btn-success"
                    data-export-link
                    href="<?= e(url('reports/export.php') . '?' . http_build_query(array_merge($_GET, ['report' => 'artists']))) ?>"
                >
                    Export CSV
                </a>

            </div>

        </div>

    </section>

    <!-- Artist report table -->

    <section class="card">

        <div class="card-header">

            <h2>Artist Results</h2>

            <span class="results-count">
                <?= number_format($totalArtists) ?> matching artists
            </span>

        </div>

        <div class="card-body">

            <p class="results-info">
                Showing
                <?= $totalArtists > 0 ? $offset + 1 : 0 ?>
                to
                <?= min($offset + $perPage, $totalArtists) ?>
                of
                <?= number_format($totalArtists) ?>
                artists.
            </p>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>Artist ID</th>
                            <th>Artist Name</th>
                            <th>Number of Albums</th>
                            <th>Number of Tracks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($artists)): ?>

                            <tr>
                                <td colspan="5" class="empty-cell">
                                    No artists found matching your search.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($artists as $artist): ?>

                                <tr>

                                    <td>
                                        <?= e($artist['ArtistId']) ?>
                                    </td>

                                    <td>
                                        <?= e($artist['Name']) ?>
                                    </td>

                                    <td>
                                        <?= number_format((int) $artist['AlbumCount']) ?>
                                    </td>

                                    <td>
                                        <?= number_format((int) $artist['TrackCount']) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="<?= e(url('artists/view.php?id=' . $artist['ArtistId'])) ?>"
                                            class="btn btn-outline btn-sm"
                                        >
                                            View Artist
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Pagination -->

            <?php if ($totalArtists > 0): ?>

                <div class="pagination">

                    <?php if ($page > 1): ?>

                        <a href="<?= e(artistReportPageUrl(['page' => $page - 1])) ?>">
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

                            <a href="<?= e(artistReportPageUrl(['page' => $i])) ?>">
                                <?= $i ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>

                        <a href="<?= e(artistReportPageUrl(['page' => $page + 1])) ?>">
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
