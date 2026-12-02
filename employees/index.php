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
    'id' => 'e.EmployeeId',
    'name' => 'e.LastName',
    'title' => 'e.Title',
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
    $where = "WHERE CONCAT_WS(' ', e.FirstName, e.LastName, e.Title, e.Email, e.City) LIKE :search";
    $params['search'] = '%' . $search . '%';
}

$count = $pdo->prepare("SELECT COUNT(*) FROM employees e $where");
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $recordsPerPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $recordsPerPage;

$statement = $pdo->prepare("
    SELECT e.EmployeeId, e.FirstName, e.LastName, e.Title, e.City, e.Email, e.ReportsTo,
           manager.FirstName AS ManagerFirstName, manager.LastName AS ManagerLastName
    FROM employees e
    LEFT JOIN employees manager ON manager.EmployeeId = e.ReportsTo
    $where
    ORDER BY {$sortColumns[$sort]} $order, e.EmployeeId ASC
    LIMIT :limit OFFSET :offset
");
foreach ($params as $key => $value) {
    $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$statement->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
$statement->bindValue(':offset', $offset, PDO::PARAM_INT);
$statement->execute();
$employees = $statement->fetchAll();

function employeePageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);
    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }
    return url('employees/index.php') . '?' . http_build_query($query);
}

$pageTitle = 'Employees';
$breadcrumbs = [['label' => 'Employees']];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>
<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>
    <div class="page-head">
        <div>
            <h1>Employees <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">Browse and manage employee details and reporting relationships.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('employees/create.php')) ?>" class="btn">
                <?= ui_icon('plus', 18) ?> Add New Employee
            </a>
        </div>
    </div>
    <section class="card filter-card">
        <form method="GET" action="<?= e(url('employees/index.php')) ?>" class="filter-form">
            <?php render_search_field('search', 'Name, title, city or email...', $search, 'Search'); ?>
            <div class="form-group">
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Employee ID</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Last name</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title</option>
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
                <a href="<?= e(url('employees/index.php')) ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </section>
    <section class="card">
        <div class="results-bar">
            <span>Showing <strong><?= $totalRecords ? $offset + 1 : 0 ?>&ndash;<?= min($offset + $recordsPerPage, $totalRecords) ?></strong>
                of <strong><?= number_format($totalRecords) ?></strong> employees</span>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>ID</th><th>Employee</th><th>Title</th><th>Manager</th><th>City</th><th>Email</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (!$employees): ?>
                        <tr><td colspan="7"><?php render_empty_state('No employees found', 'Try another search or reset the filters.', 'Reset filters', url('employees/index.php')); ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($employees as $employee): ?>
                            <tr>
                                <td class="col-id"><?= (int) $employee['EmployeeId'] ?></td>
                                <td><a href="<?= e(url('employees/view.php?id=' . (int) $employee['EmployeeId'])) ?>"><?= e(trim(($employee['FirstName'] ?? '') . ' ' . ($employee['LastName'] ?? '')) ?: 'Unnamed employee') ?></a></td>
                                <td><?= e($employee['Title'] ?? '') ?></td>
                                <td><?= e(trim(($employee['ManagerFirstName'] ?? '') . ' ' . ($employee['ManagerLastName'] ?? '')) ?: '—') ?></td>
                                <td><?= e($employee['City'] ?? '') ?></td>
                                <td><?= e($employee['Email'] ?? '') ?></td>
                                <td><div class="table-actions">
                                    <a href="<?= e(url('employees/view.php?id=' . (int) $employee['EmployeeId'])) ?>" class="btn btn-outline btn-sm"><?= ui_icon('eye', 16) ?> View</a>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php render_pagination($page, $totalPages, $recordsPerPage, 'employeePageUrl', 'employees'); ?>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>