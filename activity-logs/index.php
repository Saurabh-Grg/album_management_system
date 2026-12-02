<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/components/pagination.php';

requireRole('admin');

$pdo = getAppPDO();

function logsGetString(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function logsValidDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    [$year, $month, $day] = array_map('intval', explode('-', $date));
    return checkdate($month, $day, $year);
}

function logsSafeCsv($value): string
{
    if ($value === null) {
        return '';
    }
    $value = (string) $value;
    if (is_numeric($value)) {
        return $value;
    }
    return preg_match('/^[\s]*[=+\-@]/u', $value)
        ? "'" . $value
        : $value;
}

$search = mb_substr(logsGetString('search'), 0, 100);
$actionFilter = mb_substr(logsGetString('action'), 0, 50);
$moduleFilter = mb_substr(logsGetString('module'), 0, 50);
$userFilter = logsGetString('user');
$dateFrom = logsGetString('date_from');
$dateTo = logsGetString('date_to');

if (!preg_match('/^\d+$/', $userFilter) || (int) $userFilter < 1) {
    $userFilter = '';
}
if (!logsValidDate($dateFrom)) {
    $dateFrom = '';
}
if (!logsValidDate($dateTo)) {
    $dateTo = '';
}



$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = ($page !== false && $page > 0) ? (int) $page : 1;

$perPage = filter_var($_GET['per_page'] ?? 10, FILTER_VALIDATE_INT);
$perPage = in_array($perPage, [10, 25, 50, 100], true) ? (int) $perPage : 10;

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = '(
        user_name LIKE :search_name
        OR user_email LIKE :search_email
        OR description LIKE :search_description
        OR action LIKE :search_action
        OR entity_type LIKE :search_entity
        OR entity_id LIKE :search_entity_id
    )';
    $searchTerm = '%' . $search . '%';
    $params['search_name'] = $searchTerm;
    $params['search_email'] = $searchTerm;
    $params['search_description'] = $searchTerm;
    $params['search_action'] = $searchTerm;
    $params['search_entity'] = $searchTerm;
    $params['search_entity_id'] = $searchTerm;
}
if ($actionFilter !== '') {
    $conditions[] = 'action = :action_filter';
    $params['action_filter'] = $actionFilter;
}
if ($moduleFilter !== '') {
    $conditions[] = 'entity_type = :module_filter';
    $params['module_filter'] = $moduleFilter;
}
if ($userFilter !== '') {
    $conditions[] = 'user_id = :user_filter';
    $params['user_filter'] = (int) $userFilter;
}
if ($dateFrom !== '') {
    $conditions[] = 'created_at >= :date_from';
    $params['date_from'] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $nextDay = (new DateTimeImmutable($dateTo))->modify('+1 day')->format('Y-m-d');
    $conditions[] = 'created_at < :date_to';
    $params['date_to'] = $nextDay . ' 00:00:00';
}

$whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

if (($_GET['export'] ?? '') === '1') {
    $exportSql = "
        SELECT id, user_name, user_email, action, description, entity_type,
               entity_id, ip_address, created_at
        FROM activity_logs
        $whereSql
        ORDER BY created_at DESC, id DESC
    ";
    $exportStatement = $pdo->prepare($exportSql);
    $exportStatement->execute($params);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="activity_logs_' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    $output = fopen('php://output', 'w');
    if ($output === false) {
        http_response_code(500);
        exit('Unable to create the export file.');
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        'ID', 'User', 'Email', 'Action', 'Description', 'Module',
        'Entity ID', 'IP Address', 'Date and Time'
    ]);
    foreach ($exportStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        fputcsv($output, array_map('logsSafeCsv', [
            $row['id'], $row['user_name'], $row['user_email'], $row['action'],
            $row['description'], $row['entity_type'], $row['entity_id'],
            $row['ip_address'], $row['created_at']
        ]));
    }
    fclose($output);
    exit;
}

$countStatement = $pdo->prepare("SELECT COUNT(*) FROM activity_logs $whereSql");
$countStatement->execute($params);
$totalRecords = (int) $countStatement->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;



$listSql = "
    SELECT id, user_id, user_name, user_email, action, description,
           entity_type, entity_id, ip_address, user_agent, created_at
    FROM activity_logs
    $whereSql
    ORDER BY created_at DESC, id DESC
    LIMIT :limit OFFSET :offset
";
$listStatement = $pdo->prepare($listSql);
foreach ($params as $key => $value) {
    $listStatement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStatement->execute();
$logs = $listStatement->fetchAll();

$showingFrom = $logs ? $offset + 1 : 0;
$showingTo = $logs
    ? $showingFrom + count($logs) - 1
    : 0;

$totalActivities = (int) $pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
$activitiesToday = (int) $pdo->query(
    'SELECT COUNT(*) FROM activity_logs WHERE created_at >= CURDATE()'
)->fetchColumn();
$distinctUsers = (int) $pdo->query(
    "SELECT COUNT(DISTINCT COALESCE(CAST(user_id AS CHAR), CONCAT('guest:', user_name)))
     FROM activity_logs"
)->fetchColumn();

$actionOptions = $pdo->query(
    'SELECT DISTINCT action FROM activity_logs WHERE action IS NOT NULL ORDER BY action'
)->fetchAll(PDO::FETCH_COLUMN);
$moduleOptions = $pdo->query(
    'SELECT DISTINCT entity_type FROM activity_logs WHERE entity_type IS NOT NULL AND entity_type <> \'\' ORDER BY entity_type'
)->fetchAll(PDO::FETCH_COLUMN);
$userOptions = $pdo->query(
    'SELECT DISTINCT user_id, user_name, user_email
     FROM activity_logs
     WHERE user_id IS NOT NULL
     ORDER BY user_name'
)->fetchAll();

$viewLog = null;
$viewId = requestString($_GET['view'] ?? null);
if ($viewId !== null && ctype_digit($viewId) && (int) $viewId > 0) {
    $viewStatement = $pdo->prepare('SELECT * FROM activity_logs WHERE id = :id');
    $viewStatement->execute(['id' => (int) $viewId]);
    $viewLog = $viewStatement->fetch();
}

$baseParams = [
    'search' => $search,
    'action' => $actionFilter,
    'module' => $moduleFilter,
    'user' => $userFilter,
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'per_page' => $perPage,
];

$pageUrl = function (array $overrides = []) use ($baseParams): string {
    $params = array_filter(array_merge($baseParams, $overrides), static function ($value) {
        return $value !== '' && $value !== null;
    });
    return url('activity-logs/index.php') . ($params ? '?' . http_build_query($params) : '');
};

$badgeClass = function (string $action): string {
    $map = [
        'create' => 'create', 'update' => 'update', 'delete' => 'delete',
        'login' => 'login', 'logout' => 'logout', 'export' => 'export',
        'activate' => 'create', 'deactivate' => 'delete'
    ];
    return $map[strtolower($action)] ?? 'other';
};

$pageTitle = 'Activity Logs';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard/index.php'],
    ['label' => 'Activity Logs'],
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <section class="page-head">
        <div>
            <h1>Activity Logs <span class="badge"><?= number_format($totalRecords) ?></span></h1>
            <p class="page-description">Review application activity and administrator audit records.</p>
        </div>
        <a class="btn btn-outline" href="<?= e($pageUrl(['export' => '1'])) ?>">Export CSV</a>
    </section>

    <!-- <section class="stats-grid activity-log-stats">
        <article class="stat-card tone-1">
            <span class="stat-card-icon"><?= ui_icon('activity', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Total activities</span>
                <span class="stat-card-value"><?= number_format($totalActivities) ?></span>
            </span>
        </article>
        <article class="stat-card tone-3">
            <span class="stat-card-icon"><?= ui_icon('chart', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Activities today</span>
                <span class="stat-card-value"><?= number_format($activitiesToday) ?></span>
            </span>
        </article>
        <article class="stat-card tone-2">
            <span class="stat-card-icon"><?= ui_icon('users', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Distinct users</span>
                <span class="stat-card-value"><?= number_format($distinctUsers) ?></span>
            </span>
        </article>
    </section> -->

    <section class="card filter-card">
        <div class="card-header">
            <div>
                <h2>Filter activity</h2>
                <p>Find records by user, action, module, or date.</p>
            </div>
        </div>
        <form method="get" action="<?= e(url('activity-logs/index.php')) ?>" class="activity-log-filters">
            <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
            <label>Search
                <input type="search" name="search" value="<?= e($search) ?>" placeholder="User, email, description or entity">
            </label>
            <label>Action
                <select name="action">
                    <option value="">All actions</option>
                    <?php foreach ($actionOptions as $option): ?>
                        <option value="<?= e($option) ?>" <?= $actionFilter === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Module
                <select name="module">
                    <option value="">All modules</option>
                    <?php foreach ($moduleOptions as $option): ?>
                        <option value="<?= e($option) ?>" <?= $moduleFilter === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>User
                <select name="user">
                    <option value="">All users</option>
                    <?php foreach ($userOptions as $option): ?>
                        <option value="<?= e($option['user_id']) ?>" <?= $userFilter === (string) $option['user_id'] ? 'selected' : '' ?>>
                            <?= e($option['user_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Date from
                <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
            </label>
            <label>Date to
                <input type="date" name="date_to" value="<?= e($dateTo) ?>">
            </label>
            <div class="filter-actions">
                <button type="submit" class="btn">Apply filters</button>
                <a class="btn btn-outline" href="<?= e(url('activity-logs/index.php')) ?>">Clear Filters</a>
            </div>
        </form>
    </section>

    <?php if ($viewLog): ?>
        <section class="card activity-log-details" aria-labelledby="activity-details-title">
            <div class="detail-heading">
                <h2 id="activity-details-title">Activity details</h2>
                <a class="btn btn-outline" href="<?= e($pageUrl()) ?>">Close</a>
            </div>
            <dl class="details-grid">
                <div><dt>Activity ID</dt><dd><?= e($viewLog['id']) ?></dd></div>
                <div><dt>User name</dt><dd><?= e($viewLog['user_name']) ?></dd></div>
                <div><dt>User email</dt><dd><?= e($viewLog['user_email'] ?? '—') ?></dd></div>
                <div><dt>Action</dt><dd><?= e(ucfirst($viewLog['action'])) ?></dd></div>
                <div><dt>Description</dt><dd><?= e($viewLog['description']) ?></dd></div>
                <div><dt>Entity type</dt><dd><?= e($viewLog['entity_type'] ?? '—') ?></dd></div>
                <div><dt>Entity ID</dt><dd><?= e($viewLog['entity_id'] ?? '—') ?></dd></div>
                <div><dt>IP address</dt><dd><?= e($viewLog['ip_address'] ?? '—') ?></dd></div>
                <div><dt>Browser / user-agent</dt><dd><?= e($viewLog['user_agent'] ?? '—') ?></dd></div>
                <div><dt>Exact date and time</dt><dd><?= e($viewLog['created_at']) ?></dd></div>
            </dl>
        </section>
    <?php endif; ?>

    <section class="card">
        <div class="results-bar">
            <span>
                Showing <strong><?= number_format($showingFrom) ?>&ndash;<?= number_format($showingTo) ?></strong>
                of <strong><?= number_format($totalRecords) ?></strong> activities
            </span>

            <span>Page <?= $page ?> of <?= $totalPages ?></span>
        </div>
        <div class="table-scroll">
            <table class="data-table activity-log-table">
                <thead>
                    <tr>
                        <th>ID</th><th>User</th><th>Action</th><th>Description</th>
                        <th>Module / Entity</th><th>Entity ID</th><th>IP Address</th>
                        <th>Date and Time</th><th>Details</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$logs): ?>
                    <tr><td colspan="9" class="empty-cell">No activity records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= e($log['id']) ?></td>
                            <td>
                                <strong><?= e($log['user_name']) ?></strong>
                                <?php if ($log['user_email']): ?><br><small><?= e($log['user_email']) ?></small><?php endif; ?>
                            </td>
                            <td><span class="activity-badge activity-badge-<?= e($badgeClass($log['action'])) ?>"><?= e(ucfirst($log['action'])) ?></span></td>
                            <td><?= e($log['description']) ?></td>
                            <td><?= e($log['entity_type'] ?? '—') ?></td>
                            <td><?= e($log['entity_id'] ?? '—') ?></td>
                            <td><?= e($log['ip_address'] ?? '—') ?></td>
                            <td><?= e($log['created_at']) ?></td>
                            <td>
                                <a class="btn btn-outline btn-small" href="<?= e($pageUrl(['view' => $log['id']])) ?>">
                                    <?= ui_icon('eye', 14) ?> View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php render_pagination($page, $totalPages, $perPage, $pageUrl, 'activities'); ?>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
