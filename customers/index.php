<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/../includes/components/search.php';
require_once __DIR__ . '/../includes/components/pagination.php';
require_once __DIR__ . '/../includes/components/empty-state.php';
require_once __DIR__ . '/../includes/flash.php';

requireRole('admin');
$pdo = getPDO();

$recordsPerPage = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$search = requestString($_GET['search'] ?? null) ?? '';
$sortColumns = [
    'id' => 'c.CustomerId',
    'name' => 'c.LastName',
    'city' => 'c.City',
];
$sort = $_GET['sort'] ?? 'id';
$sort = is_string($sort) && isset($sortColumns[$sort]) ? $sort : 'id';
$order = $_GET['order'] ?? 'asc';
$order = is_string($order) && in_array(strtolower($order), ['asc', 'desc'], true)
    ? strtoupper($order)
    : 'ASC';

$where = '';
$params = [];
if ($search !== '') {
    $where = "WHERE CONCAT_WS(' ', c.FirstName, c.LastName, c.Company, c.Email, c.City) LIKE :search";
    $params['search'] = '%' . $search . '%';
}

$count = $pdo->prepare("SELECT COUNT(*) FROM customers c $where");
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $recordsPerPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $recordsPerPage;

$statement = $pdo->prepare("
    SELECT c.CustomerId, c.FirstName, c.LastName, c.Company, c.City, c.Email,
           c.SupportRepId, e.FirstName AS RepFirstName, e.LastName AS RepLastName
    FROM customers c
    LEFT JOIN employees e ON e.EmployeeId = c.SupportRepId
    $where
    ORDER BY {$sortColumns[$sort]} $order, c.CustomerId ASC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $value) {
    $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$statement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);
$statement->execute();
$customers = $statement->fetchAll();

function customerPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }
    return url('customers/index.php') . '?' . http_build_query($query);
}

$pageTitle = 'Customers';
$breadcrumbs = [['label' => 'Customers']];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>
<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>

    <div class="page-head">
        <div>
            <h1>Customers <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">Browse and manage customer contact details and support assignments.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('customers/create.php')) ?>" class="btn">
                <?= ui_icon('plus', 18) ?> Add New Customer
            </a>
        </div>
    </div>

    <section class="card filter-card">
        <form method="GET" action="<?= e(url('customers/index.php')) ?>" class="filter-form">
            <?php render_search_field('search', 'Name, company, city or email...', $search, 'Search'); ?>
            <div class="form-group">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Customer ID</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Last name</option>
                    <option value="city" <?= $sort === 'city' ? 'selected' : '' ?>>City</option>
                </select>
            </div>
            <div class="form-group">
                <label for="order">Order</label>
                <select id="order" name="order" class="form-control">
                    <option value="asc" <?= $order === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                    <option value="desc" <?= $order === 'DESC' ? 'selected' : '' ?>>Descending</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn">Apply</button>
                <a href="<?= e(url('customers/index.php')) ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="results-bar">
            <span>Showing <strong><?= $totalRecords ? $offset + 1 : 0 ?>&ndash;<?= min($offset + $recordsPerPage, $totalRecords) ?></strong>
                of <strong><?= number_format($totalRecords) ?></strong> customers</span>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Customer</th><th>Company</th><th>City</th><th>Email</th><th>Support representative</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!$customers): ?>
                        <tr><td colspan="7"><?php render_empty_state('No customers found', 'Try another search or reset the filters.', 'Reset filters', url('customers/index.php')); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td class="col-id"><?= (int) $customer['CustomerId'] ?></td>
                                <td><a href="<?= e(url('customers/view.php?id=' . (int) $customer['CustomerId'])) ?>"><?= e(trim(($customer['FirstName'] ?? '') . ' ' . ($customer['LastName'] ?? '')) ?: 'Unnamed customer') ?></a></td>
                                <td><?= e($customer['Company'] ?? '') ?></td>
                                <td><?= e($customer['City'] ?? '') ?></td>
                                <td><?= e($customer['Email'] ?? '') ?></td>
                                <td><?= e(trim(($customer['RepFirstName'] ?? '') . ' ' . ($customer['RepLastName'] ?? '')) ?: '—') ?></td>
                                <td><div class="table-actions">
                                    <a href="<?= e(url('customers/view.php?id=' . (int) $customer['CustomerId'])) ?>" class="btn btn-outline btn-sm"><?= ui_icon('eye', 16) ?> View</a>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php render_pagination($page, $totalPages, $recordsPerPage, 'customerPageUrl', 'customers'); ?>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>