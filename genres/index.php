<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/components/search.php';
require_once __DIR__ . '/../includes/components/pagination.php';
require_once __DIR__ . '/../includes/components/empty-state.php';

$pdo = getPDO();
requirePermission('genres.view');

$recordsPerPage = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'id';
$sortColumns = ['id' => 'g.GenreId', 'name' => 'g.Name', 'tracks' => 'TotalTracks'];
$sort = array_key_exists($sort, $sortColumns) ? $sort : 'id';
$order = isset($_GET['order']) && is_string($_GET['order']) ? $_GET['order'] : 'asc';
$order = in_array($order, ['asc', 'desc'], true) ? $order : 'asc';
$where = '';
$params = [];

if ($search !== '') {
    $where = 'WHERE g.Name LIKE :search';
    $params['search'] = '%' . $search . '%';
}

$count = $pdo->prepare("SELECT COUNT(*) FROM genres g $where");
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $recordsPerPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $recordsPerPage;

$sql = "
    SELECT g.GenreId, g.Name, COUNT(t.TrackId) AS TotalTracks
    FROM genres g
    LEFT JOIN tracks t ON t.GenreId = g.GenreId
    $where
    GROUP BY g.GenreId, g.Name
    ORDER BY {$sortColumns[$sort]} $order, g.GenreId ASC
    LIMIT :limit OFFSET :offset
";
$statement = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$statement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);
$statement->execute();
$genres = $statement->fetchAll();

function genrePageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('genres/index.php') . '?' . http_build_query($query);
}

$pageTitle = 'Genres';
$breadcrumbs = [['label' => 'Genres']];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Genres <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">Browse and manage the genres assigned to tracks.</p>
        </div>
        <?php if (userCan('genres.create')): ?>
            <div class="page-actions">
                <a href="<?= e(url('genres/create.php')) ?>" class="btn">
                    <?= ui_icon('plus', 18) ?> Add New Genre
                </a>
            </div>
        <?php endif; ?>
    </div>

    <section class="card filter-card">
        <form method="GET" action="<?= e(url('genres/index.php')) ?>" class="filter-form">
            <?php render_search_field('search', 'Search genre name...', $search, 'Genre'); ?>
            <div class="form-group">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Genre ID</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Genre Name</option>
                    <option value="tracks" <?= $sort === 'tracks' ? 'selected' : '' ?>>Track Count</option>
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
                <a href="<?= e(url('genres/index.php')) ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="results-bar">
            <span><strong><?= number_format($totalRecords) ?></strong> genres</span>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Genre Name</th><th>Tracks</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!$genres): ?>
                        <tr><td colspan="4"><?php render_empty_state('No genres found', 'Try another search or reset the filters.', 'Reset filters', url('genres/index.php')); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($genres as $genre): ?>
                            <tr>
                                <td class="col-id"><?= (int) $genre['GenreId'] ?></td>
                                <td><a href="<?= e(url('genres/view.php?id=' . (int) $genre['GenreId'])) ?>"><?= e($genre['Name']) ?></a></td>
                                <td><?= number_format((int) $genre['TotalTracks']) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url('genres/view.php?id=' . (int) $genre['GenreId'])) ?>" class="btn btn-outline btn-sm"><?= ui_icon('eye', 16) ?> View</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php render_pagination($page, $totalPages, $recordsPerPage, 'genrePageUrl', 'genres'); ?>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>