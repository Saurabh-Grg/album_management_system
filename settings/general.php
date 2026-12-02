<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireRole('admin');

if (isPostRequest()) {
    requireValidCsrfToken();

    $applicationName = requestString($_POST['application_name'] ?? null) ?? '';
    $applicationName = mb_substr($applicationName, 0, 100);

    if ($applicationName !== '') {
        $_SESSION['chinook_general_settings'] = [
            'application_name' => $applicationName,
        ];
        logActivity(
            'update',
            'Changed general settings: application name to "' . $applicationName . '"',
            'settings',
            'general'
        );
        $_SESSION['settings_flash'] = 'General settings saved.';
        redirect('settings/general.php');
    }

    $_SESSION['settings_error'] = 'Application name is required.';
    redirect('settings/general.php');
}

$currentName = $_SESSION['chinook_general_settings']['application_name'] ?? APP_NAME;
$pageTitle = 'General Settings';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard/index.php'],
    ['label' => 'Settings', 'url' => 'settings/index.php'],
    ['label' => 'General Settings'],
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <section class="page-heading settings-heading">
        <div><h1>General Settings</h1><p>Manage general application information.</p></div>
        <a href="<?= e(url('settings/index.php')) ?>" class="btn btn-secondary">← Back to Settings</a>
    </section>

    <section class="content-card" style="max-width: 720px;">
        <?php if (!empty($_SESSION['settings_flash'])): ?>
            <div class="alert alert-success"><?= e($_SESSION['settings_flash']) ?></div>
            <?php unset($_SESSION['settings_flash']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['settings_error'])): ?>
            <div class="alert alert-danger"><?= e($_SESSION['settings_error']) ?></div>
            <?php unset($_SESSION['settings_error']); ?>
        <?php endif; ?>
        <form method="post" class="form-card">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="application_name">Application name</label>
                <input class="form-control" id="application_name" name="application_name" maxlength="100" required value="<?= e($currentName) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save general settings</button>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
