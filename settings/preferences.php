
<?php
/**
 * Chinook Management System
 * User preferences.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireLogin();

if (isPostRequest()) {
    requireValidCsrfToken();
    $theme = $_POST['theme'] ?? '';
    if (in_array($theme, ['light', 'dark'], true)) {
        $_SESSION['chinook_theme'] = $theme;
        logActivity(
            'update',
            'Changed preference: application theme to ' . ucfirst($theme),
            'preference',
            'theme'
        );
    }
    http_response_code(204);
    exit;
}

$pageTitle = 'Preferences';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard/index.php'],
    ['label' => 'Settings', 'url' => 'settings/index.php'],
    ['label' => 'Preferences'],
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <section class="page-heading settings-heading">
        <div>
            <h1>Preferences</h1>
            <p>Customise how the Chinook Management System looks and feels.</p>
        </div>

        <a href="<?= e(url('settings/index.php')) ?>"
           class="btn btn-secondary">
            ← Back to Settings
        </a>
    </section>

    <section class="preferences-layout">

        <div class="preferences-main">

            <div class="content-card preference-card">

                <div class="preference-card-heading">
                    <div>
                        <h2>Appearance</h2>
                        <p>Choose the theme you want to use across the application.</p>
                    </div>
                </div>

                <input type="hidden" id="theme-csrf-token" value="<?= e(generateCsrfToken()) ?>">
                <div class="theme-options" role="group" aria-label="Choose application theme">

                    <button
                        type="button"
                        class="theme-option"
                        data-theme-choice="light"
                        aria-pressed="false"
                    >
                        <span class="theme-option-preview light-preview">
                            <span class="preview-sidebar"></span>
                            <span class="preview-content">
                                <span></span>
                                <span></span>
                                <span></span>
                            </span>
                        </span>

                        <span class="theme-option-details">
                            <strong>Light theme</strong>
                            <small>Use a bright appearance.</small>
                        </span>

                        <span class="theme-option-check" aria-hidden="true">✓</span>
                    </button>

                    <button
                        type="button"
                        class="theme-option"
                        data-theme-choice="dark"
                        aria-pressed="false"
                    >
                        <span class="theme-option-preview dark-preview">
                            <span class="preview-sidebar"></span>
                            <span class="preview-content">
                                <span></span>
                                <span></span>
                                <span></span>
                            </span>
                        </span>

                        <span class="theme-option-details">
                            <strong>Dark theme</strong>
                            <small>Use a darker appearance.</small>
                        </span>

                        <span class="theme-option-check" aria-hidden="true">✓</span>
                    </button>

                </div>

                <p class="preference-status" id="theme-preference-status"
                   role="status" aria-live="polite">
                    Your theme preference is saved automatically.
                </p>

            </div>

        </div>

        <aside class="preferences-sidebar">

            <div class="content-card preference-info-card">
                <div class="preference-info-icon" aria-hidden="true">ⓘ</div>

                <h2>About preferences</h2>

                <p>
                    Your appearance preference is saved in this browser.
                    It will be applied automatically when you revisit the
                    application using the same browser.
                </p>

                <p>
                    You can also switch between Light and Dark themes at
                    any time using the theme button in the top navigation bar.
                </p>
            </div>

        </aside>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
