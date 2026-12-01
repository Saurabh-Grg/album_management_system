
<?php
/**
 * Global Search
 * Searches albums, artists and tracks across the Chinook database.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getPDO();

// --------------------------------------------------
// 1. Get and validate the search keyword
// --------------------------------------------------

// The navbar sends the keyword using "q".
// Also accept "search" for compatibility with other pages.
$search = $_GET['q'] ?? $_GET['search'] ?? '';

if (!is_string($search)) {
    $search = '';
}

$search = trim($search);

// Limit the search term to 100 characters.
if (function_exists('mb_substr')) {
    $search = mb_substr($search, 0, 100);
} else {
    $search = substr($search, 0, 100);
}

// --------------------------------------------------
// 2. Prepare result arrays
// --------------------------------------------------

$artists = [];
$albums = [];
$tracks = [];

$totalResults = 0;
$resultsPerCategory = 10;

// --------------------------------------------------
// 3. Search the database
// --------------------------------------------------

if ($search !== '') {

    $searchValue = '%' . $search . '%';

    // ----------------------------------------------
    // Search artists
    // ----------------------------------------------

    $artistSQL = "
        SELECT
            ArtistId,
            Name
        FROM artists
        WHERE Name LIKE :artist_search
        ORDER BY Name ASC
        LIMIT $resultsPerCategory
    ";

    $artistStatement = $pdo->prepare($artistSQL);

    $artistStatement->execute([
        'artist_search' => $searchValue
    ]);

    $artists = $artistStatement->fetchAll(PDO::FETCH_ASSOC);


    // ----------------------------------------------
    // Search albums
    // ----------------------------------------------

    $albumSQL = "
        SELECT
            al.AlbumId,
            al.Title,
            al.ArtistId,
            ar.Name AS ArtistName
        FROM albums al
        LEFT JOIN artists ar
            ON al.ArtistId = ar.ArtistId
        WHERE
            al.Title LIKE :album_title
            OR ar.Name LIKE :album_artist
        ORDER BY al.Title ASC
        LIMIT $resultsPerCategory
    ";

    $albumStatement = $pdo->prepare($albumSQL);

    $albumStatement->execute([
        'album_title' => $searchValue,
        'album_artist' => $searchValue
    ]);

    $albums = $albumStatement->fetchAll(PDO::FETCH_ASSOC);


    // ----------------------------------------------
    // Search tracks
    // ----------------------------------------------

    $trackSQL = "
        SELECT
            t.TrackId,
            t.Name,
            t.Composer,
            t.AlbumId,
            al.Title AS AlbumTitle,
            ar.ArtistId,
            ar.Name AS ArtistName
        FROM tracks t
        LEFT JOIN albums al
            ON t.AlbumId = al.AlbumId
        LEFT JOIN artists ar
            ON al.ArtistId = ar.ArtistId
        WHERE
            t.Name LIKE :track_name
            OR t.Composer LIKE :track_composer
            OR al.Title LIKE :track_album
            OR ar.Name LIKE :track_artist
        ORDER BY t.Name ASC
        LIMIT $resultsPerCategory
    ";

    $trackStatement = $pdo->prepare($trackSQL);

    $trackStatement->execute([
        'track_name' => $searchValue,
        'track_composer' => $searchValue,
        'track_album' => $searchValue,
        'track_artist' => $searchValue
    ]);

    $tracks = $trackStatement->fetchAll(PDO::FETCH_ASSOC);


    // ----------------------------------------------
    // Calculate total displayed results
    // ----------------------------------------------

    $totalResults =
        count($artists) +
        count($albums) +
        count($tracks);
}

// --------------------------------------------------
// 4. Page settings
// --------------------------------------------------

$pageTitle = 'Global Search';

$breadcrumbs = [
    ['label' => 'Search']
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content search-results-page" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <?php flash_render(); ?>

    <!-- Page heading -->

    <div class="page-head">
        <div>
            <h1>Search</h1>
            <p class="page-description">
                Search across albums, artists and tracks in your music catalogue.
            </p>
        </div>
    </div>


    <!-- Search form -->

    <section class="card search-page-form">

        <form
            method="GET"
            action="<?= e(url('search/index.php')) ?>"
            class="filter-form"
        >

            <div class="form-group search-page-input">
                <label for="global-search">Search the catalogue</label>

                <input
                    type="search"
                    id="global-search"
                    name="q"
                    class="form-control"
                    placeholder="Enter an album, artist, track or composer..."
                    value="<?= e($search) ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn">
                    <?= ui_icon('search', 16) ?>
                    Search
                </button>

                <a
                    href="<?= e(url('search/index.php')) ?>"
                    class="btn btn-outline"
                >
                    Clear
                </a>
            </div>

        </form>

    </section>


    <?php if ($search === ''): ?>

        <!-- Initial state -->

        <section class="card search-empty-message">
            <div class="empty-state">
                <div class="empty-state-icon">
                    <?= ui_icon('search', 32) ?>
                </div>

                <h3>Search your music catalogue</h3>

                <p>
                    Enter a keyword above to find matching albums,
                    artists and tracks.
                </p>
            </div>
        </section>


    <?php else: ?>

        <!-- Search summary -->

        <div class="results-bar search-summary">
            <span>
                Results for
                <strong>&ldquo;<?= e($search) ?>&rdquo;</strong>
            </span>

            <span>
                <?= number_format($totalResults) ?>
                displayed results
            </span>
        </div>


        <?php if ($totalResults === 0): ?>

            <!-- No results -->

            <section class="card search-empty-message">
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <?= ui_icon('search', 32) ?>
                    </div>

                    <h3>No results found</h3>

                    <p>
                        We couldn't find any albums, artists or tracks
                        matching &ldquo;<?= e($search) ?>&rdquo;.
                        Try another keyword.
                    </p>
                </div>
            </section>

        <?php else: ?>


            <!-- ================================== -->
            <!-- ARTIST RESULTS -->
            <!-- ================================== -->

            <?php if (!empty($artists)): ?>

                <section class="card search-result-section">

                    <div class="search-section-heading">
                        <div>
                            <h2>Artists</h2>
                            <p>Matching artists in your catalogue.</p>
                        </div>

                        <span class="badge">
                            <?= count($artists) ?>
                        </span>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Artist Name</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($artists as $artist): ?>

                                    <tr>
                                        <td class="col-id">
                                            <?= (int) $artist['ArtistId'] ?>
                                        </td>

                                        <td>
                                            <a href="<?= e(url(
                                                'artists/view.php?id=' . (int) $artist['ArtistId']
                                            )) ?>">
                                                <?= e($artist['Name']) ?>
                                            </a>
                                        </td>

                                        <td>
                                            <div class="table-actions">
                                                <a
                                                    href="<?= e(url(
                                                        'artists/view.php?id=' . (int) $artist['ArtistId']
                                                    )) ?>"
                                                    class="btn btn-outline btn-sm"
                                                >
                                                    <?= ui_icon('eye', 16) ?>
                                                    View
                                                </a>
                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                    <div class="search-section-footer">
                        <a href="<?= e(url(
                            'artists/index.php?' . http_build_query(['search' => $search])
                        )) ?>">
                            Search all artists
                        </a>
                    </div>

                </section>

            <?php endif; ?>


            <!-- ================================== -->
            <!-- ALBUM RESULTS -->
            <!-- ================================== -->

            <?php if (!empty($albums)): ?>

                <section class="card search-result-section">

                    <div class="search-section-heading">
                        <div>
                            <h2>Albums</h2>
                            <p>Matching albums and artist names.</p>
                        </div>

                        <span class="badge">
                            <?= count($albums) ?>
                        </span>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Album Title</th>
                                    <th>Artist</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($albums as $album): ?>

                                    <tr>
                                        <td class="col-id">
                                            <?= (int) $album['AlbumId'] ?>
                                        </td>

                                        <td>
                                            <a href="<?= e(url(
                                                'albums/view.php?id=' . (int) $album['AlbumId']
                                            )) ?>">
                                                <?= e($album['Title']) ?>
                                            </a>
                                        </td>

                                        <td>
                                            <?php if (!empty($album['ArtistId'])): ?>

                                                <a href="<?= e(url(
                                                    'artists/view.php?id=' . (int) $album['ArtistId']
                                                )) ?>">
                                                    <?= e($album['ArtistName'] ?? 'Unknown Artist') ?>
                                                </a>

                                            <?php else: ?>

                                                <?= e($album['ArtistName'] ?? 'Unknown Artist') ?>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <div class="table-actions">
                                                <a
                                                    href="<?= e(url(
                                                        'albums/view.php?id=' . (int) $album['AlbumId']
                                                    )) ?>"
                                                    class="btn btn-outline btn-sm"
                                                >
                                                    <?= ui_icon('eye', 16) ?>
                                                    View
                                                </a>
                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                    <div class="search-section-footer">
                        <a href="<?= e(url(
                            'albums/index.php?' . http_build_query(['search' => $search])
                        )) ?>">
                            Search all albums
                        </a>
                    </div>

                </section>

            <?php endif; ?>


            <!-- ================================== -->
            <!-- TRACK RESULTS -->
            <!-- ================================== -->

            <?php if (!empty($tracks)): ?>

                <section class="card search-result-section">

                    <div class="search-section-heading">
                        <div>
                            <h2>Tracks</h2>
                            <p>Matching track names, composers, albums and artists.</p>
                        </div>

                        <span class="badge">
                            <?= count($tracks) ?>
                        </span>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Track Name</th>
                                    <th>Album</th>
                                    <th>Artist</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($tracks as $track): ?>

                                    <tr>
                                        <td class="col-id">
                                            <?= (int) $track['TrackId'] ?>
                                        </td>

                                        <td>
                                            <a href="<?= e(url(
                                                'tracks/view.php?id=' . (int) $track['TrackId']
                                            )) ?>">
                                                <?= e($track['Name']) ?>
                                            </a>
                                        </td>

                                        <td>
                                            <?php if (!empty($track['AlbumId'])): ?>

                                                <a href="<?= e(url(
                                                    'albums/view.php?id=' . (int) $track['AlbumId']
                                                )) ?>">
                                                    <?= e($track['AlbumTitle'] ?? 'Unknown Album') ?>
                                                </a>

                                            <?php else: ?>

                                                <?= e($track['AlbumTitle'] ?? 'Unknown Album') ?>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if (!empty($track['ArtistId'])): ?>

                                                <a href="<?= e(url(
                                                    'artists/view.php?id=' . (int) $track['ArtistId']
                                                )) ?>">
                                                    <?= e($track['ArtistName'] ?? 'Unknown Artist') ?>
                                                </a>

                                            <?php else: ?>

                                                <?= e($track['ArtistName'] ?? 'Unknown Artist') ?>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <div class="table-actions">
                                                <a
                                                    href="<?= e(url(
                                                        'tracks/view.php?id=' . (int) $track['TrackId']
                                                    )) ?>"
                                                    class="btn btn-outline btn-sm"
                                                >
                                                    <?= ui_icon('eye', 16) ?>
                                                    View
                                                </a>
                                            </div>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                    <div class="search-section-footer">
                        <a href="<?= e(url(
                            'tracks/index.php?' . http_build_query(['search' => $search])
                        )) ?>">
                            Search all tracks
                        </a>
                    </div>

                </section>

            <?php endif; ?>


        <?php endif; ?>

    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
