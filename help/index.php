
<?php
/**
 * Help and User Guide
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layouts/icons.php';

requireLogin();

$pageTitle = 'Help Centre';

$breadcrumbs = [
    ['label' => 'Help Centre']
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content help-page" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <!-- Page heading -->

    <section class="help-hero">

        <div class="help-hero-content">

            <span class="help-eyebrow">
                <?= ui_icon('book-open', 15) ?>
                USER GUIDE
            </span>

            <h1>How can we help you?</h1>

            <p>
                Find guidance on using the Chinook Management System,
                managing your music catalogue and understanding the
                available tools and features.
            </p>

            <div class="help-hero-actions">

                <a href="<?= e(url('dashboard/index.php')) ?>" class="btn">
                    <?= ui_icon('layout-dashboard', 17) ?>
                    Go to Dashboard
                </a>

                <a href="<?= e(url('help/about.php')) ?>" class="btn btn-outline">
                    About the System
                </a>

            </div>

        </div>

        <div class="help-hero-icon" aria-hidden="true">
            <?= ui_icon('headphones', 76) ?>
        </div>

    </section>


    <!-- Quick help categories -->

    <section class="help-section">

        <div class="section-heading">
            <div>
                <h2>Explore the Help Centre</h2>
                <p>Choose a topic to learn more about the system.</p>
            </div>
        </div>

        <div class="help-category-grid">

            <a href="#getting-started" class="help-category-card">
                <span class="help-category-icon mint">
                    <?= ui_icon('rocket', 22) ?>
                </span>
                <div>
                    <h3>Getting Started</h3>
                    <p>Learn the basics and understand the dashboard.</p>
                </div>
                <?= ui_icon('arrow-up-right', 17) ?>
            </a>

            <a href="#catalogue-management" class="help-category-card">
                <span class="help-category-icon lime">
                    <?= ui_icon('disc-3', 22) ?>
                </span>
                <div>
                    <h3>Catalogue Management</h3>
                    <p>Learn how to manage albums, artists and tracks.</p>
                </div>
                <?= ui_icon('arrow-up-right', 17) ?>
            </a>

            <a href="#searching-records" class="help-category-card">
                <span class="help-category-icon sage">
                    <?= ui_icon('search', 22) ?>
                </span>
                <div>
                    <h3>Searching Records</h3>
                    <p>Find records using search, filters and sorting.</p>
                </div>
                <?= ui_icon('arrow-up-right', 17) ?>
            </a>

            <a href="#reports-analytics" class="help-category-card">
                <span class="help-category-icon blue">
                    <?= ui_icon('chart-no-axes-combined', 22) ?>
                </span>
                <div>
                    <h3>Reports & Analytics</h3>
                    <p>Understand catalogue insights and reports.</p>
                </div>
                <?= ui_icon('arrow-up-right', 17) ?>
            </a>

            <a href="#account-management" class="help-category-card">
                <span class="help-category-icon lavender">
                    <?= ui_icon('users', 22) ?>
                </span>
                <div>
                    <h3>Accounts & Permissions</h3>
                    <p>Understand user accounts and access levels.</p>
                </div>
                <?= ui_icon('arrow-up-right', 17) ?>
            </a>

            <a href="#security" class="help-category-card">
                <span class="help-category-icon peach">
                    <?= ui_icon('shield-check', 22) ?>
                </span>
                <div>
                    <h3>Security & Settings</h3>
                    <p>Learn about security and personal preferences.</p>
                </div>
                <?= ui_icon('arrow-up-right', 17) ?>
            </a>

        </div>

    </section>


    <!-- Getting started -->

    <section class="help-section" id="getting-started">

        <div class="section-heading">
            <div>
                <span class="help-section-label">01 / OVERVIEW</span>
                <h2>Getting Started</h2>
                <p>Understand the main areas of the application.</p>
            </div>
        </div>

        <div class="help-content-card">

            <p>
                The Chinook Management System provides a central place
                to browse and manage music catalogue information.
                After signing in, you will arrive at the dashboard.
            </p>

            <div class="help-step-list">

                <div class="help-step">
                    <span class="help-step-number">01</span>
                    <div>
                        <h3>Open the Dashboard</h3>
                        <p>
                            View an overview of the music catalogue,
                            including albums, artists, tracks and other
                            catalogue statistics.
                        </p>
                    </div>
                </div>

                <div class="help-step">
                    <span class="help-step-number">02</span>
                    <div>
                        <h3>Choose a Section</h3>
                        <p>
                            Use the sidebar to navigate to Albums,
                            Artists, Tracks, Reports and other available
                            areas of the application.
                        </p>
                    </div>
                </div>

                <div class="help-step">
                    <span class="help-step-number">03</span>
                    <div>
                        <h3>Find or Manage Records</h3>
                        <p>
                            Use the available search fields, filters,
                            sorting options and record actions to work
                            with catalogue information.
                        </p>
                    </div>
                </div>

                <div class="help-step">
                    <span class="help-step-number">04</span>
                    <div>
                        <h3>Review Your Results</h3>
                        <p>
                            View individual records, explore reports
                            and use analytics to understand the
                            catalogue.
                        </p>
                    </div>
                </div>

            </div>

        </div>

    </section>


    <!-- Navigation guide -->

    <section class="help-section" id="navigation">

        <div class="section-heading">
            <div>
                <span class="help-section-label">02 / NAVIGATION</span>
                <h2>Understanding the Navigation</h2>
                <p>A guide to the main sections of the application.</p>
            </div>
        </div>

        <div class="help-table-wrap">

            <table class="help-table">

                <thead>
                    <tr>
                        <th>Section</th>
                        <th>Purpose</th>
                    </tr>
                </thead>

                <tbody>

                    <tr>
                        <td>
                            <?= ui_icon('layout-dashboard', 17) ?>
                            Dashboard
                        </td>
                        <td>
                            Provides an overview of catalogue statistics
                            and shortcuts to common tasks.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('disc-3', 17) ?>
                            Albums
                        </td>
                        <td>
                            Browse, create, view, update and delete
                            album records.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('users', 17) ?>
                            Artists
                        </td>
                        <td>
                            Browse and manage artist information.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('music', 17) ?>
                            Tracks
                        </td>
                        <td>
                            Browse and manage individual music tracks
                            and their associated information.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('tags', 17) ?>
                            Genres
                        </td>
                        <td>
                            View the genre categories available in
                            the music catalogue.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('audio-lines', 17) ?>
                            Media Types
                        </td>
                        <td>
                            View the different media formats
                            recorded in the database.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('chart-no-axes-combined', 17) ?>
                            Analytics
                        </td>
                        <td>
                            Explore catalogue statistics, distributions
                            and comparisons.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('file-chart-column', 17) ?>
                            Reports
                        </td>
                        <td>
                            Access catalogue and sales reports,
                            including available export options.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('user-round', 17) ?>
                            Customers & Employees
                        </td>
                        <td>
                            Browse customer and employee information
                            stored in the database.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('list-music', 17) ?>
                            Playlists
                        </td>
                        <td>
                            Browse playlist records and their
                            associated catalogue information.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('settings', 17) ?>
                            Settings
                        </td>
                        <td>
                            Access application settings and available
                            personal preferences.
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <?= ui_icon('clipboard-list', 17) ?>
                            Activity Logs
                        </td>
                        <td>
                            Review recorded application activities,
                            where your account has permission.
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </section>


    <!-- Catalogue management -->

    <section class="help-section" id="catalogue-management">

        <div class="section-heading">
            <div>
                <span class="help-section-label">03 / CATALOGUE</span>
                <h2>Managing the Music Catalogue</h2>
                <p>Guidance for working with albums, artists and tracks.</p>
            </div>
        </div>

        <div class="help-feature-grid">

            <article class="help-feature-card">

                <span class="help-feature-icon">
                    <?= ui_icon('disc-3', 24) ?>
                </span>

                <h3>Albums</h3>

                <p>
                    The Albums section allows authorised users to
                    maintain album records and associate them
                    with artists.
                </p>

                <ul>
                    <li>View existing albums.</li>
                    <li>Create new album records.</li>
                    <li>Update album titles and artist associations.</li>
                    <li>View album details and associated tracks.</li>
                    <li>Delete eligible album records.</li>
                </ul>

                <a href="<?= e(url('albums/index.php')) ?>" class="help-text-link">
                    Browse Albums <?= ui_icon('arrow-right', 15) ?>
                </a>

            </article>


            <article class="help-feature-card">

                <span class="help-feature-icon">
                    <?= ui_icon('users', 24) ?>
                </span>

                <h3>Artists</h3>

                <p>
                    The Artists section maintains information about
                    the artists represented in the catalogue.
                </p>

                <ul>
                    <li>Browse existing artists.</li>
                    <li>Add new artist records.</li>
                    <li>Update artist information.</li>
                    <li>View associated albums.</li>
                    <li>Delete eligible artist records.</li>
                </ul>

                <a href="<?= e(url('artists/index.php')) ?>" class="help-text-link">
                    Browse Artists <?= ui_icon('arrow-right', 15) ?>
                </a>

            </article>


            <article class="help-feature-card">

                <span class="help-feature-icon">
                    <?= ui_icon('music', 24) ?>
                </span>

                <h3>Tracks</h3>

                <p>
                    The Tracks section contains individual music
                    records and their related catalogue information.
                </p>

                <ul>
                    <li>Browse available tracks.</li>
                    <li>Add new track records.</li>
                    <li>Update track information.</li>
                    <li>Associate tracks with albums and genres.</li>
                    <li>View track details and related information.</li>
                </ul>

                <a href="<?= e(url('tracks/index.php')) ?>" class="help-text-link">
                    Browse Tracks <?= ui_icon('arrow-right', 15) ?>
                </a>

            </article>

        </div>

        <div class="help-notice">
            <span class="help-notice-icon">
                <?= ui_icon('info', 19) ?>
            </span>
            <p>
                Some records may be linked to other information in the
                database. For example, an album may contain multiple
                tracks, and an artist may be associated with multiple
                albums. Certain deletion operations may therefore be
                restricted to protect related records.
            </p>
        </div>

    </section>


    <!-- Searching records -->

    <section class="help-section" id="searching-records">

        <div class="section-heading">
            <div>
                <span class="help-section-label">04 / FIND RECORDS</span>
                <h2>Searching, Filtering and Sorting</h2>
                <p>Find the information you need more efficiently.</p>
            </div>
        </div>

        <div class="help-content-card">

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('search', 21) ?>
                </span>

                <div>
                    <h3>Search</h3>
                    <p>
                        Use the search field on the Albums, Artists or
                        Tracks pages to find matching records.
                        Enter a word or part of a record name.
                    </p>
                </div>

            </div>

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('sliders-horizontal', 21) ?>
                </span>

                <div>
                    <h3>Filter</h3>
                    <p>
                        Use the available dropdown filters to narrow
                        results. For example, filter albums by artist
                        or tracks by album, artist, genre or media type.
                    </p>
                </div>

            </div>

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('arrow-down-up', 21) ?>
                </span>

                <div>
                    <h3>Sort</h3>
                    <p>
                        Choose a supported sorting option and select
                        ascending or descending order to organise
                        the displayed records.
                    </p>
                </div>

            </div>

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('list', 21) ?>
                </span>

                <div>
                    <h3>Pagination</h3>
                    <p>
                        Records are displayed across multiple pages.
                        Use the pagination controls to move between
                        result pages.
                    </p>
                </div>

            </div>

        </div>

    </section>


    <!-- Reports and analytics -->

    <section class="help-section" id="reports-analytics">

        <div class="section-heading">
            <div>
                <span class="help-section-label">05 / INSIGHTS</span>
                <h2>Reports & Analytics</h2>
                <p>Understand the information available in your database.</p>
            </div>
        </div>

        <div class="help-content-card">

            <div class="help-report-row">
                <span class="help-report-icon">
                    <?= ui_icon('chart-no-axes-combined', 23) ?>
                </span>

                <div>
                    <h3>Database Analytics</h3>
                    <p>
                        Review catalogue statistics, genre distribution,
                        artist rankings, album comparisons and other
                        available analytical summaries.
                    </p>
                </div>
            </div>

            <div class="help-report-row">
                <span class="help-report-icon">
                    <?= ui_icon('file-chart-column', 23) ?>
                </span>

                <div>
                    <h3>Catalogue Reports</h3>
                    <p>
                        Use the available album, artist and track
                        reports to review catalogue information.
                    </p>
                </div>
            </div>

            <div class="help-report-row">
                <span class="help-report-icon">
                    <?= ui_icon('receipt', 23) ?>
                </span>

                <div>
                    <h3>Sales Reports</h3>
                    <p>
                        Review available sales information based on
                        invoice and invoice-line records in the
                        Chinook database.
                    </p>
                </div>
            </div>

            <div class="help-report-row">
                <span class="help-report-icon">
                    <?= ui_icon('download', 23) ?>
                </span>

                <div>
                    <h3>Exporting Reports</h3>
                    <p>
                        Where an export option is provided, use it
                        to download report information in CSV format
                        for further analysis.
                    </p>
                </div>
            </div>

        </div>

    </section>


    <!-- Accounts and permissions -->

    <section class="help-section" id="account-management">

        <div class="section-heading">
            <div>
                <span class="help-section-label">06 / ACCESS</span>
                <h2>Accounts & Permissions</h2>
                <p>Understand how access to the system is managed.</p>
            </div>
        </div>

        <div class="help-role-grid">

            <article class="help-role-card">

                <span class="help-role-label admin">
                    ADMINISTRATOR
                </span>

                <h3>Administrator Account</h3>

                <p>
                    Administrators have access to administrative
                    features and can manage application users.
                </p>

                <ul>
                    <li>Manage user accounts.</li>
                    <li>Assign user roles and account status.</li>
                    <li>Access administrative sections.</li>
                    <li>Manage catalogue records.</li>
                    <li>Access available reports and settings.</li>
                </ul>

            </article>

            <article class="help-role-card">

                <span class="help-role-label staff">
                    STAFF
                </span>

                <h3>Staff Account</h3>

                <p>
                    Staff members have access to permitted
                    application features according to their
                    assigned permissions.
                </p>

                <ul>
                    <li>Access the dashboard.</li>
                    <li>Browse permitted catalogue sections.</li>
                    <li>Manage permitted album, artist and track records.</li>
                    <li>Access available reports.</li>
                    <li>Use permitted application features.</li>
                </ul>

            </article>

        </div>

        <div class="help-notice">
            <span class="help-notice-icon">
                <?= ui_icon('lock', 19) ?>
            </span>
            <p>
                Access is controlled by the permissions assigned
                to your account. Some menu items and actions may
                not be available to every user.
            </p>
        </div>

    </section>


    <!-- Security and settings -->

    <section class="help-section" id="security">

        <div class="section-heading">
            <div>
                <span class="help-section-label">07 / PREFERENCES</span>
                <h2>Security & Settings</h2>
                <p>Keep your account secure and customise your experience.</p>
            </div>
        </div>

        <div class="help-content-card">

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('user-round', 21) ?>
                </span>

                <div>
                    <h3>Profile</h3>
                    <p>
                        Access your profile from the user section
                        in the top navigation bar. Available profile
                        options depend on the application configuration.
                    </p>
                </div>

            </div>

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('palette', 21) ?>
                </span>

                <div>
                    <h3>Theme Preferences</h3>
                    <p>
                        Use the theme control to switch between
                        light and dark appearance. Your theme
                        preference is stored in your browser.
                    </p>
                </div>

            </div>

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('shield-check', 21) ?>
                </span>

                <div>
                    <h3>Account Security</h3>
                    <p>
                        Keep your login details private. Always
                        sign out when you finish using the system,
                        particularly on shared computers.
                    </p>
                </div>

            </div>

            <div class="help-instruction">

                <span class="help-instruction-icon">
                    <?= ui_icon('clipboard-list', 21) ?>
                </span>

                <div>
                    <h3>Activity Logs</h3>
                    <p>
                        Application activities may be recorded
                        for auditing and monitoring purposes.
                        Access to activity logs is restricted
                        according to permissions.
                    </p>
                </div>

            </div>

        </div>

    </section>


    <!-- Frequently asked questions -->

    <section class="help-section" id="faq">

        <div class="section-heading">
            <div>
                <span class="help-section-label">08 / SUPPORT</span>
                <h2>Frequently Asked Questions</h2>
                <p>Answers to common questions about the system.</p>
            </div>
        </div>

        <div class="help-faq-list">

            <details class="help-faq-item">
                <summary>
                    How do I add a new album?
                    <span class="help-faq-chevron">
                        <?= ui_icon('chevron-down', 18) ?>
                    </span>
                </summary>
                <div class="help-faq-answer">
                    Open the Albums section and select Add New Album.
                    Complete the required information, associate the
                    album with an artist, and submit the form.
                </div>
            </details>

            <details class="help-faq-item">
                <summary>
                    Why can't I delete a particular record?
                    <span class="help-faq-chevron">
                        <?= ui_icon('chevron-down', 18) ?>
                    </span>
                </summary>
                <div class="help-faq-answer">
                    A record may be linked to other database records.
                    For example, an album may be referenced by tracks
                    or sales information. The system may restrict
                    deletion to protect related information.
                </div>
            </details>

            <details class="help-faq-item">
                <summary>
                    Why can't I access a particular section?
                    <span class="help-faq-chevron">
                        <?= ui_icon('chevron-down', 18) ?>
                    </span>
                </summary>
                <div class="help-faq-answer">
                    Your account may not have the required permission.
                    Contact an administrator if you believe you
                    should have access.
                </div>
            </details>

            <details class="help-faq-item">
                <summary>
                    How can I find a specific album or track?
                    <span class="help-faq-chevron">
                        <?= ui_icon('chevron-down', 18) ?>
                    </span>
                </summary>
                <div class="help-faq-answer">
                    Open the relevant Albums, Artists or Tracks
                    section and use its search field. You can also
                    apply the available filters and sorting options.
                </div>
            </details>

            <details class="help-faq-item">
                <summary>
                    Can I export report information?
                    <span class="help-faq-chevron">
                        <?= ui_icon('chevron-down', 18) ?>
                    </span>
                </summary>
                <div class="help-faq-answer">
                    Reports that provide an export option can be
                    downloaded in CSV format. The exported information
                    can be opened in spreadsheet applications.
                </div>
            </details>

            <details class="help-faq-item">
                <summary>
                    How do I switch between light and dark themes?
                    <span class="help-faq-chevron">
                        <?= ui_icon('chevron-down', 18) ?>
                    </span>
                </summary>
                <div class="help-faq-answer">
                    Use the theme toggle in the top navigation bar
                    or the available theme controls in Settings.
                </div>
            </details>

            <details class="help-faq-item">
                <summary>
                    Does changing the theme modify database information?
                    <span class="help-faq-chevron">
                        <?= ui_icon('chevron-down', 18) ?>
                    </span>
                </summary>
                <div class="help-faq-answer">
                    No. Theme preferences only change the visual
                    appearance of the application. They do not
                    modify catalogue records or database information.
                </div>
            </details>

        </div>

    </section>


    <!-- Final help panel -->

    <section class="help-contact-panel">

        <div class="help-contact-icon">
            <?= ui_icon('message-circle-question', 28) ?>
        </div>

        <div class="help-contact-content">
            <h2>Still need assistance?</h2>
            <p>
                If you cannot access a feature or encounter an issue,
                contact your system administrator for assistance.
            </p>
        </div>

        <a href="<?= e(url('help/about.php')) ?>" class="btn btn-outline">
            About the System
            <?= ui_icon('arrow-right', 16) ?>
        </a>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
