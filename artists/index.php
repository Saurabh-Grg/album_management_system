<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('artists.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/components/search.php';
require_once __DIR__ . '/../includes/components/pagination.php';
require_once __DIR__ . '/../includes/components/empty-state.php';

$pdo = getPDO();

// 1. Pagination
$recordsPerPage = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$page || $page < 1) {
    $page = 1;
}

// 2. Search
$search = requestString($_GET['search'] ?? null) ?? '';

// 3. Sorting
$allowedSortColumns = [
    'id' => 'a.ArtistId',
    'name' => 'a.Name'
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

// 4. Search conditions
$whereSQL = '';
$params = [];

if ($search !== '') {
    $whereSQL = 'WHERE a.Name LIKE :search';
    $params['search'] = '%' . $search . '%';
}

// 5. Count matching artists
$countSQL = "
    SELECT COUNT(*)
    FROM artists a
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

// 6. Retrieve artists and album counts
$artistSQL = "
    SELECT
        a.ArtistId,
        a.Name,
        COUNT(al.AlbumId) AS TotalAlbums
    FROM artists a
    LEFT JOIN albums al ON a.ArtistId = al.ArtistId
    $whereSQL
    GROUP BY a.ArtistId, a.Name
    ORDER BY $orderColumn $order, a.ArtistId ASC
    LIMIT :limit OFFSET :offset
";

$artistStatement = $pdo->prepare($artistSQL);

foreach ($params as $key => $value) {
    $artistStatement->bindValue(
        ':' . $key,
        $value,
        PDO::PARAM_STR
    );
}

$artistStatement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$artistStatement->bindValue(':offset', $offset, PDO::PARAM_INT);

$artistStatement->execute();

$artists = $artistStatement->fetchAll();

// 7. Pagination URL helper
function artistPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);

    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('artists/index.php') . '?' . http_build_query($query);
}

$pageTitle = 'Artists';
$breadcrumbs = [['label' => 'Artists']];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Artists <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">
                Browse artists and see the size of their album catalogue.
            </p>
        </div>

        <div class="page-actions">
            <a href="<?= e(url('artists/create.php')) ?>" class="btn">
                <?= ui_icon('plus', 18) ?> Add New Artist
            </a>
        </div>
    </div>

    <section class="card filter-card">

        <form method="GET"
              action="<?= e(url('artists/index.php')) ?>"
              class="filter-form">

            <?php render_search_field('search', 'Search artist name...', $search, 'Artist'); ?>

            <div class="form-group">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Artist ID</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Artist Name</option>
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
                <a href="<?= e(url('artists/index.php')) ?>" class="btn btn-outline">
                    Reset
                </a>
            </div>

        </form>

    </section>

    <section class="card">

        <div class="results-bar">
            <span><strong><?= number_format($totalRecords) ?></strong> matching artists</span>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>

        <div class="table-wrap">

            <table class="artists-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Artist Name</th>
                        <th>Total Albums</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($artists)): ?>

                        <tr>
                            <td colspan="4">
                                <?php render_empty_state(
                                    'No artists found',
                                    'Try a different search or reset the filters.',
                                    'Reset filters',
                                    url('artists/index.php')
                                ); ?>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($artists as $i => $artist): ?>

                            <tr>
                                <td class="col-id"><?= (int) $artist['ArtistId'] ?></td>

                                <td>
                                    <div class="cell-main">
                                        <span class="recent-avatar tone-<?= ($i % 6) + 1 ?>">
                                            <?= e(ui_initial($artist['Name'])) ?>
                                        </span>
                                        <a href="<?= e(url('artists/view.php?id=' . (int) $artist['ArtistId'])) ?>">
                                            <?= e($artist['Name']) ?>
                                        </a>
                                    </div>
                                </td>

                                <td><?= number_format((int) $artist['TotalAlbums']) ?></td>

                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url('artists/view.php?id=' . (int) $artist['ArtistId'])) ?>"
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

    <?php render_pagination($page, $totalPages, $recordsPerPage, 'artistPageUrl', 'artists'); ?>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
