<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('reports.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';

$pdo = getPDO();

/*
|--------------------------------------------------------------------------
| Safely read GET parameters
|--------------------------------------------------------------------------
*/

$getString = static function (string $key, string $default = ''): string {
    $value = $_GET[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
};

// Search
$search = $getString('search');

// Date filters
$dateFrom = $getString('date_from');
$dateTo = $getString('date_to');

// Validate date format and actual calendar dates
$isValidDate = static function (string $date): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    [$year, $month, $day] = array_map('intval', explode('-', $date));

    return checkdate($month, $day, $year);
};

if (!$isValidDate($dateFrom)) {
    $dateFrom = '';
}

if (!$isValidDate($dateTo)) {
    $dateTo = '';
}

// Sorting
$allowedSorts = [
    'id' => 'i.InvoiceId',
    'date' => 'i.InvoiceDate',
    'customer' => 'CustomerName',
    'country' => 'i.BillingCountry',
    'total' => 'i.Total',
    'items' => 'ItemQuantity'
];

$sort = $getString('sort', 'date');

if (!isset($allowedSorts[$sort])) {
    $sort = 'date';
}

$sortColumn = $allowedSorts[$sort];

$direction = strtolower($getString('direction', 'desc'));
$direction = $direction === 'asc' ? 'ASC' : 'DESC';

// Pagination
$perPage = 10;

$pageValue = filter_var(
    $_GET['page'] ?? 1,
    FILTER_VALIDATE_INT
);

$page = (
    $pageValue !== false &&
    $pageValue !== null &&
    $pageValue >= 1
) ? $pageValue : 1;

/*
|--------------------------------------------------------------------------
| Build search and date conditions
|--------------------------------------------------------------------------
*/

$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(
        CAST(i.InvoiceId AS CHAR) LIKE :invoice_search
        OR c.FirstName LIKE :first_name_search
        OR c.LastName LIKE :last_name_search
        OR CONCAT(c.FirstName, ' ', c.LastName) LIKE :full_name_search
        OR i.BillingCity LIKE :city_search
        OR i.BillingCountry LIKE :country_search
    )";

    $searchTerm = '%' . $search . '%';

    $params[':invoice_search'] = $searchTerm;
    $params[':first_name_search'] = $searchTerm;
    $params[':last_name_search'] = $searchTerm;
    $params[':full_name_search'] = $searchTerm;
    $params[':city_search'] = $searchTerm;
    $params[':country_search'] = $searchTerm;
}

if ($dateFrom !== '') {
    $conditions[] = 'i.InvoiceDate >= :date_from';
    $params[':date_from'] = $dateFrom . ' 00:00:00';
}

if ($dateTo !== '') {
    $nextDay = (new DateTimeImmutable($dateTo))
        ->modify('+1 day')
        ->format('Y-m-d');

    $conditions[] = 'i.InvoiceDate < :date_to';
    $params[':date_to'] = $nextDay . ' 00:00:00';
}

$whereSQL = '';

if (!empty($conditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $conditions);
}

/*
|--------------------------------------------------------------------------
| Total matching invoices
|--------------------------------------------------------------------------
*/

$countSQL = "
    SELECT COUNT(*)
    FROM invoices i
    LEFT JOIN customers c
        ON i.CustomerId = c.CustomerId
    $whereSQL
";

$countStatement = $pdo->prepare($countSQL);
$countStatement->execute($params);

$totalInvoices = (int) $countStatement->fetchColumn();

/*
|--------------------------------------------------------------------------
| Sales summary
|--------------------------------------------------------------------------
*/

$summarySQL = "
    SELECT
        COUNT(*) AS InvoiceCount,
        COALESCE(SUM(i.Total), 0) AS TotalRevenue,
        COALESCE(AVG(i.Total), 0) AS AverageInvoice
    FROM invoices i
    LEFT JOIN customers c
        ON i.CustomerId = c.CustomerId
    $whereSQL
";

$summaryStatement = $pdo->prepare($summarySQL);
$summaryStatement->execute($params);

$summary = $summaryStatement->fetch(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Pagination calculation
|--------------------------------------------------------------------------
*/

$totalPages = max(1, (int) ceil($totalInvoices / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

/*
|--------------------------------------------------------------------------
| Retrieve invoice report
|--------------------------------------------------------------------------
*/

$reportSQL = "
    SELECT
        i.InvoiceId,
        i.InvoiceDate,
        i.CustomerId,
        CONCAT(c.FirstName, ' ', c.LastName) AS CustomerName,
        i.BillingAddress,
        i.BillingCity,
        i.BillingState,
        i.BillingCountry,
        i.BillingPostalCode,
        i.Total,
        COALESCE(ii.LineCount, 0) AS LineCount,
        COALESCE(ii.ItemQuantity, 0) AS ItemQuantity
    FROM invoices i
    LEFT JOIN customers c
        ON i.CustomerId = c.CustomerId
    LEFT JOIN (
        SELECT
            InvoiceId,
            COUNT(*) AS LineCount,
            SUM(Quantity) AS ItemQuantity
        FROM invoice_items
        GROUP BY InvoiceId
    ) ii
        ON i.InvoiceId = ii.InvoiceId
    $whereSQL
    ORDER BY $sortColumn $direction, i.InvoiceId DESC
    LIMIT :limit OFFSET :offset
";

$reportStatement = $pdo->prepare($reportSQL);

foreach ($params as $key => $value) {
    $reportStatement->bindValue($key, $value, PDO::PARAM_STR);
}

$reportStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$reportStatement->bindValue(':offset', $offset, PDO::PARAM_INT);

$reportStatement->execute();

$invoices = $reportStatement->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Helper functions
|--------------------------------------------------------------------------
*/

function formatInvoiceDate($date): string
{
    if (empty($date)) {
        return 'N/A';
    }

    $timestamp = strtotime($date);

    return $timestamp === false
        ? 'N/A'
        : date('d M Y', $timestamp);
}

function salesReportPageUrl(array $changes = []): string
{
    $query = array_merge($_GET, $changes);

    return url('reports/sales.php') . '?' . http_build_query($query);
}

/*
|--------------------------------------------------------------------------
| Shared layout
|--------------------------------------------------------------------------
*/

$pageTitle = 'Sales Report';

$breadcrumbs = [
    [
        'label' => 'Reports',
        'url' => url('reports/index.php')
    ],
    [
        'label' => 'Sales Report'
    ]
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <?php flash_render(); ?>

    <!-- Page heading -->
    <div class="page-head">
        <div>
            <h1>Sales Report</h1>

            <p class="page-description">
                Analyse invoice revenue, customer purchases and sales activity.
            </p>
        </div>

        <div class="page-actions">
            <a
                href="<?= e(url('reports/index.php')) ?>"
                class="btn btn-outline"
            >
                &larr; Back to Reports
            </a>
        </div>
    </div>

    <!-- Summary cards -->
    <section class="sales-summary-grid">

        <div class="card sales-summary-card">
            <div class="sales-summary-label">Total Revenue</div>

            <div class="sales-summary-value">
                &pound;<?= number_format((float) $summary['TotalRevenue'], 2) ?>
            </div>

            <div class="sales-summary-description">
                Revenue from matching invoices
            </div>
        </div>

        <div class="card sales-summary-card">
            <div class="sales-summary-label">Total Invoices</div>

            <div class="sales-summary-value">
                <?= number_format((int) $summary['InvoiceCount']) ?>
            </div>

            <div class="sales-summary-description">
                Matching customer invoices
            </div>
        </div>

        <div class="card sales-summary-card">
            <div class="sales-summary-label">Average Invoice Value</div>

            <div class="sales-summary-value">
                &pound;<?= number_format((float) $summary['AverageInvoice'], 2) ?>
            </div>

            <div class="sales-summary-description">
                Average value per invoice
            </div>
        </div>

    </section>

    <!-- Report table and filters -->
    <section class="card sales-report-card">

        <div class="sales-report-heading">
            <div>
                <h2>Invoice Records</h2>

                <p class="page-description">
                    Search and filter invoices by customer, location or date.
                </p>
            </div>

            <a
                class="btn btn-primary"
                data-export-link
                href="<?= e(
                    url('reports/export.php') . '?' .
                    http_build_query(array_merge($_GET, ['report' => 'sales']))
                ) ?>"
            >
                &#8681; Export CSV
            </a>
        </div>

        <!-- Search and date filters -->
        <form method="GET" class="sales-report-filters">

            <div class="sales-filter-field sales-search-field">
                <label for="search">Search</label>

                <input
                    type="text"
                    id="search"
                    name="search"
                    placeholder="Invoice, customer or location..."
                    value="<?= e($search) ?>"
                >
            </div>

            <div class="sales-filter-field">
                <label for="date_from">Start Date</label>

                <input
                    type="date"
                    id="date_from"
                    name="date_from"
                    value="<?= e($dateFrom) ?>"
                >
            </div>

            <div class="sales-filter-field">
                <label for="date_to">End Date</label>

                <input
                    type="date"
                    id="date_to"
                    name="date_to"
                    value="<?= e($dateTo) ?>"
                >
            </div>

            <div class="sales-filter-field">
                <label for="sort">Sort By</label>

                <select id="sort" name="sort">
                    <option value="date" <?= $sort === 'date' ? 'selected' : '' ?>>
                        Invoice Date
                    </option>

                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>
                        Invoice ID
                    </option>

                    <option value="customer" <?= $sort === 'customer' ? 'selected' : '' ?>>
                        Customer
                    </option>

                    <option value="country" <?= $sort === 'country' ? 'selected' : '' ?>>
                        Billing Country
                    </option>

                    <option value="total" <?= $sort === 'total' ? 'selected' : '' ?>>
                        Invoice Total
                    </option>

                    <option value="items" <?= $sort === 'items' ? 'selected' : '' ?>>
                        Item Quantity
                    </option>
                </select>
            </div>

            <div class="sales-filter-field">
                <label for="direction">Order</label>

                <select id="direction" name="direction">
                    <option value="desc" <?= $direction === 'DESC' ? 'selected' : '' ?>>
                        Descending
                    </option>

                    <option value="asc" <?= $direction === 'ASC' ? 'selected' : '' ?>>
                        Ascending
                    </option>
                </select>
            </div>

            <div class="sales-filter-actions">
                <button type="submit" class="btn btn-primary">
                    Apply Filters
                </button>

                <a
                    href="<?= e(url('reports/sales.php')) ?>"
                    class="btn btn-outline"
                >
                    Reset
                </a>
            </div>

        </form>

        <!-- Invoice table -->
        <div class="table-wrapper sales-table-wrapper">

            <table class="data-table sales-table">

                <thead>
                    <tr>
                        <th>Invoice ID</th>
                        <th>Invoice Date</th>
                        <th>Customer</th>
                        <th>Billing City</th>
                        <th>Billing Country</th>
                        <th>Line Items</th>
                        <th>Quantity</th>
                        <th>Invoice Total</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($invoices)): ?>

                        <tr>
                            <td colspan="8" class="empty-state">
                                No invoices found matching your criteria.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($invoices as $invoice): ?>

                            <tr>
                                <td>
                                    <span class="sales-invoice-id">
                                        #<?= e($invoice['InvoiceId']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(formatInvoiceDate($invoice['InvoiceDate'])) ?>
                                </td>

                                <td>
                                    <?= e($invoice['CustomerName'] ?? 'Unknown Customer') ?>
                                </td>

                                <td>
                                    <?= e($invoice['BillingCity'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= e($invoice['BillingCountry'] ?? 'N/A') ?>
                                </td>

                                <td>
                                    <?= number_format((int) $invoice['LineCount']) ?>
                                </td>

                                <td>
                                    <?= number_format((int) $invoice['ItemQuantity']) ?>
                                </td>

                                <td>
                                    <strong class="sales-invoice-amount">
                                        &pound;<?= number_format((float) $invoice['Total'], 2) ?>
                                    </strong>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- Pagination -->
        <div class="sales-pagination">

            <div class="sales-pagination-info">
                Showing
                <?= $totalInvoices > 0 ? $offset + 1 : 0 ?>
                to
                <?= min($offset + $perPage, $totalInvoices) ?>
                of
                <?= number_format($totalInvoices) ?>
                invoices
            </div>

            <div class="sales-pagination-links">

                <?php if ($page > 1): ?>

                    <a href="<?= e(salesReportPageUrl(['page' => $page - 1])) ?>">
                        Previous
                    </a>

                <?php endif; ?>

                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);
                ?>

                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                    <?php if ($i === $page): ?>

                        <span class="active" aria-current="page">
                            <?= $i ?>
                        </span>

                    <?php else: ?>

                        <a href="<?= e(salesReportPageUrl(['page' => $i])) ?>">
                            <?= $i ?>
                        </a>

                    <?php endif; ?>

                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>

                    <a href="<?= e(salesReportPageUrl(['page' => $page + 1])) ?>">
                        Next
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </section>

</main>

<!-- Hidden iframe used by the CSV download handler -->
<iframe
    id="report-download-frame"
    name="report-download-frame"
    title="Report download"
    style="display: none;"
></iframe>

<!-- Download success dialog -->
<dialog id="download-success-dialog">
    <div class="download-dialog-content">

        <div class="download-success-icon">
            &#10003;
        </div>

        <h2>Download successful!</h2>

        <p>Your report has been downloaded successfully.</p>

        <button type="button" id="close-download-dialog">
            OK
        </button>

    </div>
</dialog>

<script src="<?= e(url('assets/js/report-export.js')) ?>"></script>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>