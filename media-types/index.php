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
requirePermission('media_types.view');

$recordsPerPage = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'id';
$sortColumns = ['id' => 'm.MediaTypeId', 'name' => 'm.Name', 'tracks' => 'TotalTracks'];
$sort = array_key_exists($sort, $sortColumns) ? $sort : 'id';
$order = isset($_GET['order']) && is_string($_GET['order']) ? $_GET['order'] : 'asc';
$order = in_array($order, ['asc', 'desc'], true) ? $order : 'asc';
$where = '';
$params = [];

if ($search !== '') {
    $where = 'WHERE m.Name LIKE :search';
    $params['search'] = '%' . $search . '%';
}

$count = $pdo->prepare("SELECT COUNT(*) FROM media_types m $where");
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $recordsPerPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $recordsPerPage;

$sql = "
    SELECT m.MediaTypeId, m.Name, COUNT(t.TrackId) AS TotalTracks
    FROM media_types m
    LEFT JOIN tracks t ON t.MediaTypeId = m.MediaTypeId
    $where
    GROUP BY m.MediaTypeId, m.Name
    ORDER BY {$sortColumns[$sort]} $order, m.MediaTypeId ASC
    LIMIT :limit OFFSET :offset
";
$statement = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$statement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);
$statement->execute();
$mediaTypes = $statement->fetchAll();

function mediaTypePageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    return url('media-types/index.php') . '?' . http_build_query($query);
}

$pageTitle = 'Media Types';
$breadcrumbs = [['label' => 'Media Types']];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Media Types <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">Browse and manage the media formats assigned to tracks.</p>
        </div>
        <?php if (userCan('media_types.create')): ?>
            <div class="page-actions">
                <a href="<?= e(url('media-types/create.php')) ?>" class="btn">
                    <?= ui_icon('plus', 18) ?> Add New Media Type
                </a>
            </div>
        <?php endif; ?>
    </div>

    <section class="card filter-card">
        <form method="GET" action="<?= e(url('media-types/index.php')) ?>" class="filter-form">
            <?php render_search_field('search', 'Search media type name...', $search, 'Media type'); ?>
            <div class="form-group">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Media Type ID</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Media Type Name</option>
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
                <a href="<?= e(url('media-types/index.php')) ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="results-bar">
            <span><strong><?= number_format($totalRecords) ?></strong> media types</span>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Media Type Name</th><th>Tracks</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!$mediaTypes): ?>
                        <tr><td colspan="4"><?php render_empty_state('No media types found', 'Try another search or reset the filters.', 'Reset filters', url('media-types/index.php')); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($mediaTypes as $mediaType): ?>
                            <tr>
                                <td class="col-id"><?= (int) $mediaType['MediaTypeId'] ?></td>
                                <td><a href="<?= e(url('media-types/view.php?id=' . (int) $mediaType['MediaTypeId'])) ?>"><?= e($mediaType['Name']) ?></a></td>
                                <td><?= number_format((int) $mediaType['TotalTracks']) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url('media-types/view.php?id=' . (int) $mediaType['MediaTypeId'])) ?>" class="btn btn-outline btn-sm"><?= ui_icon('eye', 16) ?> View</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php render_pagination($page, $totalPages, $recordsPerPage, 'mediaTypePageUrl', 'media types'); ?>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>