<?php
/**
 * User Management - List users.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/flash.php';

requireRole('admin');

$pageTitle = 'User Management';
$breadcrumbs = [
    ['label' => 'User Management']
];

$pdo = getAppPDO();

$search = $_GET['q'] ?? '';
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';

$search = is_string($search) ? trim($search) : '';
$role = is_string($role) ? $role : '';
$status = is_string($status) ? $status : '';

$allowedRoles = ['admin', 'staff'];
$allowedStatuses = ['active', 'inactive'];

if (!in_array($role, $allowedRoles, true)) {
    $role = '';
}

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

// Pagination.
$perPage = 10;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);

if ($page === false || $page < 1) {
    $page = 1;
}

$where = [];
$params = [];

// Search by name or email.
if ($search !== '') {
    $where[] = '(name LIKE :search_name OR email LIKE :search_email)';
    $params['search_name'] = '%' . $search . '%';
    $params['search_email'] = '%' . $search . '%';
}

// Filter by role.
if ($role !== '') {
    $where[] = 'role = :role';
    $params['role'] = $role;
}

// Filter by account status.
if ($status !== '') {
    $where[] = 'status = :status';
    $params['status'] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    // Total matching users.
    $countSql = "SELECT COUNT(*) FROM users {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);

    $totalUsers = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalUsers / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $perPage;

    // Retrieve users.
    $sql = "
        SELECT
            id,
            name,
            email,
            role,
            status,
            last_login_at,
            created_at
        FROM users
        {$whereSql}
        ORDER BY id DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }

    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    $users = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('User listing error: ' . $e->getMessage());

    $users = [];
    $totalUsers = 0;
    $totalPages = 1;

    $pageError = 'Unable to load users at the moment.';
}

// Pagination URL.
$queryParams = [];

if ($search !== '') {
    $queryParams['q'] = $search;
}

if ($role !== '') {
    $queryParams['role'] = $role;
}

if ($status !== '') {
    $queryParams['status'] = $status;
}

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <div class="page-head">
        <div>
            <h1>User Management</h1>
            <p class="page-description">Manage administrator and staff accounts.</p>
        </div>

        <a href="<?= e(url('users/create.php')) ?>" class="btn">
            <?= ui_icon('plus', 18) ?> Add New User
        </a>
    </div>

    <?php flash_render(); ?>

    <?php if (isset($pageError)): ?>
        <div class="alert alert-danger" role="alert">
            <?= e($pageError) ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <div class="card-header">
            <div>
                <h2>All Users</h2>
                <p>Search and filter account access.</p>
            </div>
            <span class="results-count"><?= number_format($totalUsers) ?> users</span>
        </div>

        <form method="GET" action="<?= e(url('users/index.php')) ?>" class="filter-form">

            <div class="form-group">
                <label for="q">Search</label>
                <input
                    type="search"
                    id="q"
                    name="q"
                    class="form-control"
                    placeholder="Search name or email..."
                    value="<?= e($search) ?>"
                >
            </div>

            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" class="form-control">
                    <option value="">All roles</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>
                        Administrator
                    </option>
                    <option value="staff" <?= $role === 'staff' ? 'selected' : '' ?>>
                        Staff
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">All statuses</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>
                        Active
                    </option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn">Apply Filters</button>
                <a href="<?= e(url('users/index.php')) ?>" class="btn btn-outline">
                    Reset
                </a>
            </div>

        </form>

        <div class="table-wrap">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($users)): ?>

                        <tr>
                            <td colspan="8" class="empty-cell">
                                No users found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($users as $user): ?>

                            <tr>
                                <td><?= (int) $user['id'] ?></td>

                                <td>
                                    <strong><?= e($user['name']) ?></strong>
                                </td>

                                <td><?= e($user['email']) ?></td>

                                <td>
                                    <span class="role-badge role-<?= e($user['role']) ?>">
                                        <?= e(ucfirst($user['role'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= e($user['status']) ?>">
                                        <?= e(ucfirst($user['status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $user['last_login_at']
                                        ? e(date('d M Y, H:i', strtotime($user['last_login_at'])))
                                        : 'Never' ?>
                                </td>

                                <td>
                                    <?= e(date('d M Y', strtotime($user['created_at']))) ?>
                                </td>

                                <td>
                                    <div class="table-actions">

                                        <a
                                            href="<?= e(url('users/edit.php?id=' . (int) $user['id'])) ?>"
                                            class="btn btn-sm btn-outline"
                                        >
                                            <?= ui_icon('edit', 14) ?> Edit
                                        </a>

                                        <?php if ((int) $user['id'] !== (int) currentUser()['id']): ?>

                                            <form
                                                method="POST"
                                                action="<?= e(url('users/delete.php')) ?>"
                                                data-confirm
                                                data-confirm-entity="user"
                                                data-confirm-name="<?= e($user['name']) ?>"
                                                data-confirm-message="This account will lose access immediately. The active account and last active administrator cannot be deleted."
                                            >
                                                <?= csrfField() ?>

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $user['id'] ?>"
                                                >

                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <?= ui_icon('trash', 14) ?> Delete
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if ($totalPages > 1): ?>

            <div class="pagination">

                <?php if ($page > 1): ?>
                    <?php
                    $previousParams = $queryParams;
                    $previousParams['page'] = $page - 1;
                    ?>

                    <a href="<?= e(url('users/index.php?' . http_build_query($previousParams))) ?>">
                        Previous
                    </a>
                <?php endif; ?>

                <span>
                    Page <?= $page ?> of <?= $totalPages ?>
                </span>

                <?php if ($page < $totalPages): ?>
                    <?php
                    $nextParams = $queryParams;
                    $nextParams['page'] = $page + 1;
                    ?>

                    <a href="<?= e(url('users/index.php?' . http_build_query($nextParams))) ?>">
                        Next
                    </a>
                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
