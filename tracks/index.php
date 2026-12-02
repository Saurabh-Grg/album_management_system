<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('tracks.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/components/search.php';
require_once __DIR__ . '/../includes/components/pagination.php';
require_once __DIR__ . '/../includes/components/empty-state.php';

$pdo = getPDO();

// --------------------------------------------------
// 1. Pagination
// --------------------------------------------------

$recordsPerPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

// --------------------------------------------------
// 2. Search
// --------------------------------------------------

$search = requestString($_GET['search'] ?? null) ?? '';

// --------------------------------------------------
// 3. Filters
// --------------------------------------------------

$albumId = filter_input(INPUT_GET, 'album_id', FILTER_VALIDATE_INT);
$artistId = filter_input(INPUT_GET, 'artist_id', FILTER_VALIDATE_INT);
$genreId = filter_input(INPUT_GET, 'genre_id', FILTER_VALIDATE_INT);
$mediaTypeId = filter_input(INPUT_GET, 'media_type_id', FILTER_VALIDATE_INT);

$albumId = ($albumId && $albumId > 0) ? $albumId : null;
$artistId = ($artistId && $artistId > 0) ? $artistId : null;
$genreId = ($genreId && $genreId > 0) ? $genreId : null;
$mediaTypeId = ($mediaTypeId && $mediaTypeId > 0) ? $mediaTypeId : null;

// --------------------------------------------------
// 4. Sorting
// --------------------------------------------------

$allowedSortColumns = [
    'id' => 't.TrackId',
    'name' => 't.Name',
    'album' => 'al.Title',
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
// 5. Load dropdown options
// --------------------------------------------------

$albums = $pdo->query("
    SELECT AlbumId, Title
    FROM albums
    ORDER BY Title ASC
")->fetchAll();

$artists = $pdo->query("
    SELECT ArtistId, Name
    FROM artists
    ORDER BY Name ASC
")->fetchAll();

$genres = $pdo->query("
    SELECT GenreId, Name
    FROM genres
    ORDER BY Name ASC
")->fetchAll();

$mediaTypes = $pdo->query("
    SELECT MediaTypeId, Name
    FROM media_types
    ORDER BY Name ASC
")->fetchAll();

// --------------------------------------------------
// 6. Build search and filter conditions
// --------------------------------------------------

$whereConditions = [];
$params = [];

if ($search !== '') {
    $whereConditions[] = "(
        t.Name LIKE :search_name
        OR t.Composer LIKE :search_composer
        OR ar.Name LIKE :search_artist
    )";

    $searchValue = '%' . $search . '%';

    $params['search_name'] = $searchValue;
    $params['search_composer'] = $searchValue;
    $params['search_artist'] = $searchValue;
}

if ($albumId !== null) {
    $whereConditions[] = 't.AlbumId = :album_id';
    $params['album_id'] = $albumId;
}

if ($artistId !== null) {
    $whereConditions[] = 'al.ArtistId = :artist_id';
    $params['artist_id'] = $artistId;
}

if ($genreId !== null) {
    $whereConditions[] = 't.GenreId = :genre_id';
    $params['genre_id'] = $genreId;
}

if ($mediaTypeId !== null) {
    $whereConditions[] = 't.MediaTypeId = :media_type_id';
    $params['media_type_id'] = $mediaTypeId;
}

$whereSQL = '';

if (!empty($whereConditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $whereConditions);
}

// --------------------------------------------------
// 7. Count matching tracks
// --------------------------------------------------

$countSQL = "
    SELECT COUNT(*)
    FROM tracks t
    LEFT JOIN albums al ON t.AlbumId = al.AlbumId
    LEFT JOIN artists ar ON al.ArtistId = ar.ArtistId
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
// 8. Retrieve tracks
// --------------------------------------------------

$trackSQL = "
    SELECT
        t.TrackId,
        t.Name,
        t.Composer,
        t.Milliseconds,
        t.UnitPrice,
        al.Title AS AlbumTitle,
        ar.Name AS ArtistName
    FROM tracks t
    LEFT JOIN albums al ON t.AlbumId = al.AlbumId
    LEFT JOIN artists ar ON al.ArtistId = ar.ArtistId
    $whereSQL
    ORDER BY $orderColumn $order, t.TrackId ASC
    LIMIT :limit OFFSET :offset
";

$trackStatement = $pdo->prepare($trackSQL);

foreach ($params as $key => $value) {
    $trackStatement->bindValue(
        ':' . $key,
        $value,
        PDO::PARAM_STR
    );
}

$trackStatement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$trackStatement->bindValue(':offset', $offset, PDO::PARAM_INT);

$trackStatement->execute();

$tracks = $trackStatement->fetchAll();

// --------------------------------------------------
// 9. Pagination URL helper
// --------------------------------------------------

function trackPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);

    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('tracks/index.php') . '?' . http_build_query($query);
}

$pageTitle = 'Tracks';
$breadcrumbs = [['label' => 'Tracks']];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Tracks <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">
                Search, filter and manage tracks across the catalogue.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('tracks/create.php')) ?>" class="btn">
                <?= ui_icon('plus', 18) ?> Add New Track
            </a>
        </div>
    </div>

    <section class="card filter-card">

        <form method="GET"
              action="<?= e(url('tracks/index.php')) ?>"
              class="filter-form">

            <?php render_search_field('search', 'Search track, composer or artist...', $search, 'Track'); ?>

            <div class="form-group">
                <label for="album_id">Album</label>
                <select id="album_id" name="album_id" class="form-control">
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
                <label for="genre_id">Genre</label>
                <select id="genre_id" name="genre_id" class="form-control">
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
                <label for="media_type_id">Media Type</label>
                <select id="media_type_id" name="media_type_id" class="form-control">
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
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Track ID</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Track Name</option>
                    <option value="album" <?= $sort === 'album' ? 'selected' : '' ?>>Album</option>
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
                <a href="<?= e(url('tracks/index.php')) ?>" class="btn btn-outline">
                    Reset
                </a>
            </div>

        </form>

    </section>

    <section class="card">

        <div class="results-bar">
            <span><strong><?= number_format($totalRecords) ?></strong> matching tracks</span>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>

        <div class="table-wrap">

            <table class="tracks-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Track Name</th>
                        <th>Composer</th>
                        <th>Album</th>
                        <th>Artist</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($tracks)): ?>

                        <tr>
                            <td colspan="8">
                                <?php render_empty_state(
                                    'No tracks found',
                                    'Try a different search or reset the filters.',
                                    'Reset filters',
                                    url('tracks/index.php')
                                ); ?>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($tracks as $i => $track): ?>

                            <tr>
                                <td class="col-id"><?= (int) $track['TrackId'] ?></td>

                                <td>
                                    <div class="cell-main">
                                        <span class="recent-avatar tone-<?= ($i % 6) + 1 ?>">
                                            <?= ui_icon('note', 18) ?>
                                        </span>
                                        <a href="<?= e(url('tracks/view.php?id=' . (int) $track['TrackId'])) ?>">
                                            <?= e($track['Name']) ?>
                                        </a>
                                    </div>
                                </td>

                                <td><?= e($track['Composer'] ?? 'N/A') ?></td>
                                <td><?= e($track['AlbumTitle'] ?? 'Unknown Album') ?></td>
                                <td><?= e($track['ArtistName'] ?? 'Unknown Artist') ?></td>

                                <td>
                                    <?php
                                    $milliseconds = (int) $track['Milliseconds'];
                                    echo e(gmdate('H:i:s', (int) floor($milliseconds / 1000)));
                                    ?>
                                </td>

                                <td>£<?= e(number_format((float) $track['UnitPrice'], 2)) ?></td>

                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url('tracks/view.php?id=' . (int) $track['TrackId'])) ?>"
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

    <?php render_pagination($page, $totalPages, $recordsPerPage, 'trackPageUrl', 'tracks'); ?>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
