<?php
require_once __DIR__ . '/../includes/permissions.php';
requirePermission('reports.view');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

// --------------------------------------------------
// 1. Database connection
// --------------------------------------------------

$pdo = getPDO();

// --------------------------------------------------
// 2. Load report summary statistics
// --------------------------------------------------

$totalAlbums = (int) $pdo->query("
    SELECT COUNT(*) FROM albums
")->fetchColumn();

$totalArtists = (int) $pdo->query("
    SELECT COUNT(*) FROM artists
")->fetchColumn();

$totalTracks = (int) $pdo->query("
    SELECT COUNT(*) FROM tracks
")->fetchColumn();

$totalInvoices = (int) $pdo->query("
    SELECT COUNT(*) FROM invoices
")->fetchColumn();

$totalCustomers = (int) $pdo->query("
    SELECT COUNT(*) FROM customers
")->fetchColumn();

// --------------------------------------------------
// 3. Calculate total sales
// --------------------------------------------------

$totalSales = (float) $pdo->query("
    SELECT COALESCE(SUM(Total), 0)
    FROM invoices
")->fetchColumn();

// --------------------------------------------------
// 4. Page settings and shared layout
// --------------------------------------------------

$pageTitle = 'Reports';

$breadcrumbs = [
    ['label' => 'Reports']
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
            <h1>Reports</h1>
            <p class="page-description">
                Generate reports and review information from your Chinook database.
            </p>
        </div>

        <div class="page-actions">

            <a href="<?= e(url('dashboard/analytics.php')) ?>" class="btn">
                <?= ui_icon('chart', 18) ?> View Analytics
            </a>

        </div>

    </div>

    <!-- Summary statistics -->

    <!-- <section class="stats-grid reports-overview-stats" aria-label="Database summary">

        <article class="stat-card tone-1">
            <span class="stat-card-icon"><?= ui_icon('albums', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Total Albums</span>
                <span class="stat-card-value"><?= number_format($totalAlbums) ?></span>
            </span>
        </article>

        <article class="stat-card tone-2">
            <span class="stat-card-icon"><?= ui_icon('artists', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Total Artists</span>
                <span class="stat-card-value"><?= number_format($totalArtists) ?></span>
            </span>
        </article>

        <article class="stat-card tone-3">
            <span class="stat-card-icon"><?= ui_icon('tracks', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Total Tracks</span>
                <span class="stat-card-value"><?= number_format($totalTracks) ?></span>
            </span>
        </article>

        <article class="stat-card tone-4">
            <span class="stat-card-icon"><?= ui_icon('customers', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Total Customers</span>
                <span class="stat-card-value"><?= number_format($totalCustomers) ?></span>
            </span>
        </article>

        <article class="stat-card tone-5">
            <span class="stat-card-icon"><?= ui_icon('activity', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Total Invoices</span>
                <span class="stat-card-value"><?= number_format($totalInvoices) ?></span>
            </span>
        </article>

        <article class="stat-card tone-6">
            <span class="stat-card-icon"><?= ui_icon('reports', 22) ?></span>
            <span class="stat-card-body">
                <span class="stat-card-label">Total Sales</span>
                <span class="stat-card-value">£<?= number_format($totalSales, 2) ?></span>
            </span>
        </article>

    </section> -->

    <!-- Available reports -->

    <section class="reports-section">

        <div class="reports-section-heading">
            <div>
                <h2>Available Reports</h2>
                <p class="text-muted">
                    Select a report to explore or export database information.
                </p>
            </div>
        </div>

        <div class="reports-grid">

            <!-- Album report -->

            <article class="card report-card">

                <div class="report-card-icon">
                    <?= ui_icon('albums', 24) ?>
                </div>

                <h3>Album Report</h3>

                <p>
                    View albums alongside their artists and track counts.
                    Review the album collection in the database.
                </p>

                <a href="<?= e(url('reports/albums.php')) ?>" class="btn btn-outline">
                    View Album Report
                    <?= ui_icon('arrow', 16) ?>
                </a>

            </article>

            <!-- Artist report -->

            <article class="card report-card">

                <div class="report-card-icon">
                    <?= ui_icon('artists', 24) ?>
                </div>

                <h3>Artist Report</h3>

                <p>
                    Review artists and the number of albums associated
                    with each artist.
                </p>

                <a href="<?= e(url('reports/artists.php')) ?>" class="btn btn-outline">
                    View Artist Report
                    <?= ui_icon('arrow', 16) ?>
                </a>

            </article>

            <!-- Track report -->

            <article class="card report-card">

                <div class="report-card-icon">
                    <?= ui_icon('tracks', 24) ?>
                </div>

                <h3>Track Report</h3>

                <p>
                    Explore tracks with album, artist, genre, duration
                    and unit price information.
                </p>

                <a href="<?= e(url('reports/tracks.php')) ?>" class="btn btn-outline">
                    View Track Report
                    <?= ui_icon('arrow', 16) ?>
                </a>

            </article>

            <!-- Sales report -->

            <article class="card report-card">

                <div class="report-card-icon">
                    <?= ui_icon('chart', 24) ?>
                </div>

                <h3>Sales Report</h3>

                <p>
                    Examine invoice records, customer purchases,
                    sales totals and revenue information.
                </p>

                <a href="<?= e(url('reports/sales.php')) ?>" class="btn btn-outline">
                    View Sales Report
                    <?= ui_icon('arrow', 16) ?>
                </a>

            </article>

            <!-- CSV export -->

            <!-- <article class="card report-card">

                <div class="report-card-icon">
                    <?= ui_icon('reports', 24) ?>
                </div>

                <h3>CSV Export</h3>

                <p>
                    Export supported report data into CSV files
                    for use in spreadsheet applications.
                </p>

                <a href="<?= e(url('reports/export.php')) ?>" class="btn btn-outline">
                    Export Reports
                    <?= ui_icon('arrow', 16) ?>
                </a>

            </article> -->

        </div>

    </section>

</main>

<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
