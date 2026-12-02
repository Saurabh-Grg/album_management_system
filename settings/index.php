<?php
/**
 * Chinook Management System
 * Settings overview page.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/permissions.php';

requirePermission('settings.view');

$pageTitle = 'Settings';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard/index.php'],
    ['label' => 'Settings'],
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <section class="page-heading settings-heading">
        <div>
            <h1>Settings</h1>
            <p>Manage your application settings and personal preferences.</p>
        </div>
    </section>

    <section class="settings-grid">

        <?php if (hasRole('admin')): ?>
            <a href="<?= e(url('settings/general.php')) ?>"
               class="settings-card">

                <div class="settings-card-icon settings-icon-general">
                    <span aria-hidden="true">⚙</span>
                </div>

                <div class="settings-card-content">
                    <h2>General Settings</h2>
                    <p>Manage general application configuration and system information.</p>
                    <span class="settings-card-link">Open general settings →</span>
                </div>
            </a>
        <?php endif; ?>

        <a href="<?= e(url('settings/profile.php')) ?>"
           class="settings-card">

            <div class="settings-card-icon settings-icon-profile">
                <span aria-hidden="true">♙</span>
            </div>

            <div class="settings-card-content">
                <h2>Profile Settings</h2>
                <p>View and manage your account information and profile details.</p>
                <span class="settings-card-link">Open profile settings →</span>
            </div>

        </a>

        <a href="<?= e(url('settings/preferences.php')) ?>"
           class="settings-card">

            <div class="settings-card-icon settings-icon-preferences">
                <span aria-hidden="true">☼</span>
            </div>

            <div class="settings-card-content">
                <h2>Preferences</h2>
                <p>Customise your experience, including the application appearance and theme.</p>
                <span class="settings-card-link">Manage preferences →</span>
            </div>

        </a>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
