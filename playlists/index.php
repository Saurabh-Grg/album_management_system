<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

requireRole('admin');
$pdo = getPDO();

$searchInput = $_GET['search'] ?? '';
$search = is_scalar($searchInput) ? trim((string) $searchInput) : '';
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$perPage = 10;

$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE p.Name LIKE :search';
    $params['search'] = '%' . $search . '%';
}

try {
    $count = $pdo->prepare("SELECT COUNT(*) FROM playlists p $where");
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $statement = $pdo->prepare("
        SELECT p.PlaylistId, p.Name, COUNT(DISTINCT pt.TrackId) AS TrackCount
        FROM playlists p
        LEFT JOIN playlist_track pt ON pt.PlaylistId = p.PlaylistId
        $where
        GROUP BY p.PlaylistId, p.Name
        ORDER BY p.Name ASC, p.PlaylistId ASC
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $key => $value) {
        $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    $playlists = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Playlist list error: ' . $exception->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve playlists. Please try again later.', 'playlists/index.php', 'Back to Playlists');
}

$from = $total > 0 ? $offset + 1 : 0;
$to = min($offset + $perPage, $total);
$pageUrl = static function (int $number) use ($search): string {
    return url('playlists/index.php') . '?' . http_build_query(array_filter([
        'search' => $search,
        'page' => $number
    ], static fn ($value) => $value !== '' && $value !== null));
};

$pageTitle = 'Playlists';
$breadcrumbs = [['label' => 'Playlists']];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Playlists <span class="badge"><?= number_format($total) ?></span></h1>
            <p class="page-description">Browse and manage playlists and their track membership.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('playlists/create.php')) ?>" class="btn">
                <?= ui_icon('plus', 18) ?> Add New Playlist
            </a>
        </div>
    </div>

    <section class="card filter-card">
        <form method="GET" action="<?= e(url('playlists/index.php')) ?>" class="filter-form">
            <div class="form-group">
                <label for="search">Search</label>
                <input type="search" id="search" name="search" class="form-control"
                       placeholder="Playlist name..." value="<?= e($search) ?>">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn">Apply</button>
                <a href="<?= e(url('playlists/index.php')) ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="results-bar">
            <span>Showing <strong><?= number_format($from) ?>&ndash;<?= number_format($to) ?></strong>
                of <strong><?= number_format($total) ?></strong> playlists</span>
            <span>Page <?= $page ?> of <?= $pages ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Playlist Name</th>
                        <th scope="col">Tracks</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$playlists): ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <h2>No playlists found</h2>
                                    <p>Try a different search or create a playlist.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($playlists as $playlist): ?>
                            <?php $id = (int) $playlist['PlaylistId']; ?>
                            <tr>
                                <td class="col-id"><?= $id ?></td>
                                <td>
                                    <a href="<?= e(url('playlists/view.php?id=' . $id)) ?>">
                                        <?= e($playlist['Name']) ?>
                                    </a>
                                </td>
                                <td><?= number_format((int) $playlist['TrackCount']) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url('playlists/view.php?id=' . $id)) ?>"
                                           class="btn btn-outline btn-sm">
                                            <?= ui_icon('eye', 16) ?> View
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

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Playlist pages">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline btn-sm" href="<?= e($pageUrl($page - 1)) ?>">Previous</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-outline btn-sm" href="<?= e($pageUrl($page + 1)) ?>">Next</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
