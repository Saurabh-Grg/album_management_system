<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/components/search.php';
require_once __DIR__ . '/../includes/components/pagination.php';
require_once __DIR__ . '/../includes/components/empty-state.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

$pdo = getPDO();
requirePermission('albums.view');

// --------------------------------------------------
// 1. Pagination settings
// --------------------------------------------------

$recordsPerPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

// --------------------------------------------------
// 2. Search and filter inputs
// --------------------------------------------------

$search = requestString($_GET['search'] ?? null) ?? '';

$artistId = filter_input(INPUT_GET, 'artist_id', FILTER_VALIDATE_INT);

if (!$artistId || $artistId < 1) {
    $artistId = null;
}

// --------------------------------------------------
// 3. Sorting
// --------------------------------------------------

$allowedSortColumns = [
    'id'     => 'a.AlbumId',
    'title'  => 'a.Title',
    'artist' => 'ar.Name'
];

$sort = requestString($_GET['sort'] ?? null) ?? 'id';

if (!array_key_exists($sort, $allowedSortColumns)) {
    $sort = 'id';
}

$order = requestString($_GET['order'] ?? null) ?? 'asc';

if (!in_array($order, ['asc', 'desc'], true)) {
    $order = 'asc';
}

$orderColumn = $allowedSortColumns[$sort];

// --------------------------------------------------
// 4. Get all artists for the filter dropdown
// --------------------------------------------------

$artistStatement = $pdo->query(
    "SELECT ArtistId, Name
     FROM artists
     ORDER BY Name ASC"
);

$artists = $artistStatement->fetchAll();

// --------------------------------------------------
// 5. Build search and filter conditions
// --------------------------------------------------

$whereConditions = [];
$params = [];

if ($search !== '') {
    $whereConditions[] = "(a.Title LIKE :search_title
                           OR ar.Name LIKE :search_artist)";

    $params['search_title']  = '%' . $search . '%';
    $params['search_artist'] = '%' . $search . '%';
}

if ($artistId !== null) {
    $whereConditions[] = "a.ArtistId = :artist_id";
    $params['artist_id'] = $artistId;
}

$whereSQL = '';

if (!empty($whereConditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $whereConditions);
}

// --------------------------------------------------
// 6. Count matching albums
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

// Keep page within the available range
if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $recordsPerPage;

// --------------------------------------------------
// 7. Fetch albums for the current page
// --------------------------------------------------

$albumSQL = "
    SELECT
        a.AlbumId,
        a.Title,
        a.ArtistId,
        ar.Name AS ArtistName
    FROM albums a
    LEFT JOIN artists ar ON a.ArtistId = ar.ArtistId
    $whereSQL
    ORDER BY $orderColumn $order, a.AlbumId ASC
    LIMIT :limit OFFSET :offset
";

$albumStatement = $pdo->prepare($albumSQL);

foreach ($params as $key => $value) {
    $albumStatement->bindValue(
        ':' . $key,
        $value,
        PDO::PARAM_STR
    );
}

$albumStatement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$albumStatement->bindValue(':offset', $offset, PDO::PARAM_INT);

$albumStatement->execute();

$albums = $albumStatement->fetchAll();

// --------------------------------------------------
// 8. Helpers for pagination and sorting URLs
// --------------------------------------------------

function albumPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);

    // Remove empty optional parameters
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('albums/index.php') . '?' . http_build_query($query);
}

/** Link for a sortable column header: toggles direction when already sorted. */
function albumSortUrl(string $column, string $currentSort, string $currentOrder): string
{
    $nextOrder = ($currentSort === $column && $currentOrder === 'asc') ? 'desc' : 'asc';

    return albumPageUrl(['sort' => $column, 'order' => $nextOrder, 'page' => 1]);
}

/** Small arrow shown next to the column that is currently sorted. */
function albumSortArrow(string $column, string $currentSort, string $currentOrder): string
{
    if ($column !== $currentSort) {
        return '';
    }

    return '<span class="sort-arrow" aria-hidden="true">'
        . ($currentOrder === 'asc' ? '&#9650;' : '&#9660;')
        . '</span>';
}

// Range text, e.g. "Showing 11-20 of 347 albums"
$showingFrom = $totalRecords > 0 ? $offset + 1 : 0;
$showingTo   = min($offset + $recordsPerPage, $totalRecords);

// --------------------------------------------------
// 9. Page settings and shared layout
// --------------------------------------------------

$pageTitle = 'Albums';

$breadcrumbs = [
    ['label' => 'Albums']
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
            <h1>Albums <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">
                Browse, search and manage every album in the catalogue.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('albums/create.php')) ?>" class="btn">
                <?= ui_icon('plus', 18) ?> Add New Album
            </a>
        </div>

    </div>


    <!-- Search and filter -->

    <section class="card filter-card">

        <form method="GET"
              action="<?= e(url('albums/index.php')) ?>"
              class="filter-form">

            <?php render_search_field('search', 'Album or artist name...', $search, 'Search'); ?>

            <div class="form-group">
                <label for="artist_id">Artist</label>
                <select id="artist_id" name="artist_id" class="form-control">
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
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Album ID</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Album Title</option>
                    <option value="artist" <?= $sort === 'artist' ? 'selected' : '' ?>>Artist</option>
                </select>
            </div>

            <div class="form-group">
                <label for="order">Order</label>
                <select id="order" name="order" class="form-control">
                    <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>Ascending</option>
                    <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>Descending</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn">Apply</button>

                <a href="<?= e(url('albums/index.php')) ?>" class="btn btn-outline">
                    Reset
                </a>
            </div>

        </form>

    </section>


    <!-- Albums table -->

    <section class="card">

        <div class="results-bar">
            <span>
                Showing <strong><?= number_format($showingFrom) ?>&ndash;<?= number_format($showingTo) ?></strong>
                of <strong><?= number_format($totalRecords) ?></strong> albums
            </span>

            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>
                            <a class="sort-link <?= $sort === 'id' ? 'is-sorted' : '' ?>"
                               href="<?= e(albumSortUrl('id', $sort, $order)) ?>">
                                ID <?= albumSortArrow('id', $sort, $order) ?>
                            </a>
                        </th>

                        <th>
                            <a class="sort-link <?= $sort === 'title' ? 'is-sorted' : '' ?>"
                               href="<?= e(albumSortUrl('title', $sort, $order)) ?>">
                                Album Title <?= albumSortArrow('title', $sort, $order) ?>
                            </a>
                        </th>

                        <th>
                            <a class="sort-link <?= $sort === 'artist' ? 'is-sorted' : '' ?>"
                               href="<?= e(albumSortUrl('artist', $sort, $order)) ?>">
                                Artist <?= albumSortArrow('artist', $sort, $order) ?>
                            </a>
                        </th>

                        <th class="text-right">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($albums)): ?>
                        <tr>
                            <td colspan="4">
                                <?php render_empty_state(
                                    'No albums found',
                                    'Try a different search or reset the filters.',
                                    'Reset filters',
                                    url('albums/index.php')
                                ); ?>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($albums as $i => $album): ?>

                            <tr>
                                <td class="col-id"><?= (int) $album['AlbumId'] ?></td>

                                <td>
                                    <div class="cell-main">
                                        <span class="recent-avatar tone-<?= ($i % 6) + 1 ?>">
                                            <?= e(ui_initial($album['Title'])) ?>
                                        </span>

                                        <a href="<?= e(url('albums/view.php?id=' . (int) $album['AlbumId'])) ?>">
                                            <?= e($album['Title']) ?>
                                        </a>
                                    </div>
                                </td>

                                <td>
                                    <?php if (!empty($album['ArtistId'])): ?>
                                        <a href="<?= e(url('artists/view.php?id=' . (int) $album['ArtistId'])) ?>">
                                            <?= e($album['ArtistName'] ?? 'Unknown Artist') ?>
                                        </a>
                                    <?php else: ?>
                                        <span>Unknown Artist</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="table-actions">

                                        <a href="<?= e(url('albums/view.php?id=' . (int) $album['AlbumId'])) ?>"
                                           class="btn btn-outline btn-sm">
                                            <?= ui_icon('eye', 16) ?>
                                            View
                                        </a>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- Pagination -->
    <?php render_pagination(
        $page,
        $totalPages,
        $recordsPerPage,
        'albumPageUrl',
        'albums'
    ); ?>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>