
<?php
/**
 * About the Chinook Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

requireLogin();

$pageTitle = 'About the System';

$breadcrumbs = [
    ['label' => 'About']
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content about-page" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <!-- About hero -->

    <section class="about-hero">

        <div class="about-hero-content">

            <span class="about-eyebrow">
                <?= ui_icon('music', 15) ?>
                ABOUT THE APPLICATION
            </span>

            <h1>Chinook Management System</h1>

            <p class="about-hero-description">
                A centralised information management application
                designed to organise, maintain and explore music
                catalogue data through a clean and accessible interface.
            </p>

            <div class="about-hero-meta">
                <span>
                    <?= ui_icon('database', 16) ?>
                    Music Catalogue Management
                </span>

                <span>
                    <?= ui_icon('shield-check', 16) ?>
                    Role-Based Access
                </span>
            </div>

        </div>

        <div class="about-hero-art" aria-hidden="true">

            <div class="about-art-circle circle-one"></div>
            <div class="about-art-circle circle-two"></div>

            <div class="about-art-disc">
                <?= ui_icon('disc-3', 82) ?>
            </div>

            <span class="about-art-note note-one">
                <?= ui_icon('music-2', 25) ?>
            </span>

            <span class="about-art-note note-two">
                <?= ui_icon('audio-lines', 25) ?>
            </span>

        </div>

    </section>


    <!-- Introduction -->

    <section class="about-section">

        <div class="about-section-heading">
            <span class="about-section-label">01 / INTRODUCTION</span>
            <h2>About the System</h2>
        </div>

        <div class="about-intro-grid">

            <div class="about-intro-main">

                <h3>Organising music catalogue information in one place.</h3>

                <p>
                    The Chinook Management System is a web-based
                    application developed to provide a structured
                    interface for accessing and managing music
                    catalogue information.
                </p>

                <p>
                    The application works with the Chinook sample
                    music database, which contains information about
                    artists, albums, tracks, genres, media types,
                    customers, employees, invoices and playlists.
                </p>

                <p>
                    By bringing relevant information together in
                    one application, users can browse catalogue
                    records, maintain permitted information, review
                    reports and explore useful database insights.
                </p>

            </div>

            <aside class="about-purpose-card">

                <span class="about-purpose-icon">
                    <?= ui_icon('target', 25) ?>
                </span>

                <h3>Our Purpose</h3>

                <p>
                    To make music catalogue information easier
                    to access, understand and manage through
                    a consistent and user-friendly interface.
                </p>

            </aside>

        </div>

    </section>


    <!-- Objectives -->

    <section class="about-section">

        <div class="about-section-heading">
            <span class="about-section-label">02 / OBJECTIVES</span>
            <h2>What the System Aims to Achieve</h2>
            <p>
                The application focuses on making catalogue
                management more organised and efficient.
            </p>
        </div>

        <div class="about-objectives-grid">

            <article class="about-objective-card">
                <span class="about-objective-icon">
                    <?= ui_icon('database', 22) ?>
                </span>
                <h3>Centralised Information</h3>
                <p>
                    Provide a common interface for accessing
                    related music catalogue information.
                </p>
            </article>

            <article class="about-objective-card">
                <span class="about-objective-icon">
                    <?= ui_icon('workflow', 22) ?>
                </span>
                <h3>Efficient Management</h3>
                <p>
                    Simplify permitted catalogue operations
                    through organised forms and record views.
                </p>
            </article>

            <article class="about-objective-card">
                <span class="about-objective-icon">
                    <?= ui_icon('chart-no-axes-combined', 22) ?>
                </span>
                <h3>Data Insights</h3>
                <p>
                    Present useful catalogue statistics,
                    comparisons and available reports.
                </p>
            </article>

            <article class="about-objective-card">
                <span class="about-objective-icon">
                    <?= ui_icon('shield-check', 22) ?>
                </span>
                <h3>Controlled Access</h3>
                <p>
                    Use authentication and role-based permissions
                    to control access to application features.
                </p>
            </article>

        </div>

    </section>


    <!-- Key features -->

    <section class="about-section">

        <div class="about-section-heading">
            <span class="about-section-label">03 / CAPABILITIES</span>
            <h2>Key Features</h2>
            <p>
                The main capabilities available within the application.
            </p>
        </div>

        <div class="about-feature-list">

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('disc-3', 23) ?>
                </span>
                <div>
                    <h3>Album Management</h3>
                    <p>
                        Create, view, update and delete eligible
                        album records and maintain artist associations.
                    </p>
                </div>
            </div>

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('users', 23) ?>
                </span>
                <div>
                    <h3>Artist Management</h3>
                    <p>
                        Maintain artist information and explore
                        associated albums.
                    </p>
                </div>
            </div>

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('music', 23) ?>
                </span>
                <div>
                    <h3>Track Management</h3>
                    <p>
                        Maintain track information and its
                        relationships with albums, artists,
                        genres and media types.
                    </p>
                </div>
            </div>

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('chart-no-axes-combined', 23) ?>
                </span>
                <div>
                    <h3>Dashboard & Analytics</h3>
                    <p>
                        View catalogue summaries, statistical
                        comparisons and graphical representations
                        of available information.
                    </p>
                </div>
            </div>

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('file-chart-column', 23) ?>
                </span>
                <div>
                    <h3>Reporting & Export</h3>
                    <p>
                        Review catalogue and sales reports and
                        export supported information in CSV format.
                    </p>
                </div>
            </div>

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('user-cog', 23) ?>
                </span>
                <div>
                    <h3>User Management</h3>
                    <p>
                        Manage application user accounts, roles
                        and account status through authorised
                        administrative features.
                    </p>
                </div>
            </div>

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('clipboard-list', 23) ?>
                </span>
                <div>
                    <h3>Activity Logging</h3>
                    <p>
                        Record supported application activities
                        to assist with monitoring and auditing.
                    </p>
                </div>
            </div>

            <div class="about-feature-item">
                <span class="about-feature-icon">
                    <?= ui_icon('palette', 23) ?>
                </span>
                <div>
                    <h3>Appearance Preferences</h3>
                    <p>
                        Switch between light and dark themes
                        to customise the visual experience.
                    </p>
                </div>
            </div>

        </div>

    </section>


    <!-- Technology -->

    <section class="about-section">

        <div class="about-section-heading">
            <span class="about-section-label">04 / TECHNOLOGY</span>
            <h2>Technology Stack</h2>
            <p>
                Technologies used to develop and operate the application.
            </p>
        </div>

        <div class="about-tech-grid">

            <article class="about-tech-card">
                <span class="about-tech-symbol php">PHP</span>
                <div>
                    <h3>PHP</h3>
                    <p>
                        Handles server-side application logic,
                        request processing and database operations.
                    </p>
                </div>
            </article>

            <article class="about-tech-card">
                <span class="about-tech-symbol mysql">SQL</span>
                <div>
                    <h3>MySQL</h3>
                    <p>
                        Stores the music catalogue and related
                        application information.
                    </p>
                </div>
            </article>

            <article class="about-tech-card">
                <span class="about-tech-symbol html">HTML</span>
                <div>
                    <h3>HTML</h3>
                    <p>
                        Structures the content and interface
                        displayed in the web browser.
                    </p>
                </div>
            </article>

            <article class="about-tech-card">
                <span class="about-tech-symbol css">CSS</span>
                <div>
                    <h3>CSS</h3>
                    <p>
                        Controls the application layout, styling,
                        responsive design and visual themes.
                    </p>
                </div>
            </article>

            <article class="about-tech-card">
                <span class="about-tech-symbol js">JS</span>
                <div>
                    <h3>JavaScript</h3>
                    <p>
                        Supports interactive interface behaviour
                        and client-side functionality.
                    </p>
                </div>
            </article>

            <article class="about-tech-card">
                <span class="about-tech-symbol pdo">PDO</span>
                <div>
                    <h3>PHP Data Objects</h3>
                    <p>
                        Provides database connectivity and
                        prepared-statement support for database queries.
                    </p>
                </div>
            </article>

        </div>

    </section>


    <!-- Database -->

    <section class="about-section">

        <div class="about-section-heading">
            <span class="about-section-label">05 / DATA</span>
            <h2>About the Chinook Database</h2>
        </div>

        <div class="about-database-card">

            <div class="about-database-icon">
                <?= ui_icon('database', 32) ?>
            </div>

            <div class="about-database-content">

                <h3>A relational music store database</h3>

                <p>
                    Chinook is a sample relational database representing
                    a digital music store. It contains interconnected
                    information about music catalogue records and
                    business transactions.
                </p>

                <p>
                    The application uses the existing Chinook database
                    to retrieve and manage relevant information.
                    The original database structure is kept separate
                    from application-specific information such as
                    user accounts and activity logs.
                </p>

                <div class="about-database-tags">
                    <span>Artists</span>
                    <span>Albums</span>
                    <span>Tracks</span>
                    <span>Genres</span>
                    <span>Media Types</span>
                    <span>Customers</span>
                    <span>Employees</span>
                    <span>Invoices</span>
                    <span>Playlists</span>
                </div>

            </div>

        </div>

    </section>


    <!-- Security -->

    <section class="about-section">

        <div class="about-section-heading">
            <span class="about-section-label">06 / SECURITY</span>
            <h2>Security & Data Integrity</h2>
            <p>
                Important practices used to help protect application
                access and maintain reliable information.
            </p>
        </div>

        <div class="about-security-grid">

            <div class="about-security-item">
                <?= ui_icon('lock-keyhole', 22) ?>
                <div>
                    <h3>Authentication</h3>
                    <p>
                        User authentication is required to access
                        protected application areas.
                    </p>
                </div>
            </div>

            <div class="about-security-item">
                <?= ui_icon('shield-check', 22) ?>
                <div>
                    <h3>Role-Based Permissions</h3>
                    <p>
                        Access to selected operations is controlled
                        according to assigned user permissions.
                    </p>
                </div>
            </div>

            <div class="about-security-item">
                <?= ui_icon('database', 22) ?>
                <div>
                    <h3>Prepared Statements</h3>
                    <p>
                        PDO prepared statements are used for
                        parameterised database queries.
                    </p>
                </div>
            </div>

            <div class="about-security-item">
                <?= ui_icon('clipboard-check', 22) ?>
                <div>
                    <h3>Activity Records</h3>
                    <p>
                        Supported user and application activities
                        can be recorded for auditing purposes.
                    </p>
                </div>
            </div>

        </div>

    </section>


    <!-- Closing panel -->

    <section class="about-footer-panel">

        <div>
            <span class="about-footer-icon">
                <?= ui_icon('headphones', 26) ?>
            </span>

            <h2>Explore the Chinook Management System</h2>

            <p>
                Navigate through the application and discover
                the available catalogue management and reporting tools.
            </p>
        </div>

        <div class="about-footer-actions">

            <a href="<?= e(url('dashboard/index.php')) ?>" class="btn">
                <?= ui_icon('layout-dashboard', 17) ?>
                Go to Dashboard
            </a>

            <a href="<?= e(url('help/index.php')) ?>" class="btn btn-outline">
                <?= ui_icon('book-open', 17) ?>
                Help Centre
            </a>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
