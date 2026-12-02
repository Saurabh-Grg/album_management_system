<?php
/**
 * Shared application navigation bar.
 */

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/icons.php';

$navbarTitle = $pageTitle ?? 'Dashboard';

// Get the currently logged-in user.
$navbarCurrentUser = currentUser();

$navbarUser = is_string($navbarCurrentUser['name'] ?? null)
    ? $navbarCurrentUser['name']
    : 'Account';

// Generate user initials for the avatar.
$navbarInitials = 'A';

if (is_string($navbarUser) && trim($navbarUser) !== '') {
    $nameParts = preg_split('/\s+/', trim($navbarUser));

    $navbarInitials = strtoupper(substr($nameParts[0], 0, 1));

    if (count($nameParts) > 1) {
        $lastName = $nameParts[count($nameParts) - 1];
        $navbarInitials .= strtoupper(substr($lastName, 0, 1));
    }
}
?>

<div class="main-wrapper">

    <header class="topbar">

        <div class="topbar-left">
            <button
                type="button"
                class="sidebar-toggle"
                id="sidebar-toggle"
                aria-label="Toggle navigation"
                aria-controls="app-sidebar"
                aria-expanded="false"
            >
                <?= ui_icon('menu', 20) ?>
            </button>

            <span class="topbar-title">
                <?= e($navbarTitle) ?>
            </span>

        </div>

        <div class="topbar-right">

            <span class="topbar-date">
                <?= e(date('D, j M Y')) ?>
            </span>

            <form
                action="<?= e(url('search/index.php')) ?>"
                method="GET"
                class="topbar-search"
                role="search"
            >
                <?= ui_icon('search', 16) ?>

                <input
                    type="search"
                    name="q"
                    placeholder="Search albums, artists, tracks..."
                    aria-label="Search the system"
                    value="<?= e(requestString($_GET['q'] ?? null) ?? '') ?>"
                >
            </form>

            <a
                href="<?= e(url('settings/profile.php')) ?>"
                class="topbar-profile"
                aria-label="Open user profile"
            >
                <span class="topbar-avatar">
                    <?= e($navbarInitials) ?>
                </span>

                <span class="topbar-profile-name">
                    <?= e($navbarUser) ?>
                </span>
            </a>

            <button
    type="button"
    class="theme-toggle"
    id="theme-toggle"
    aria-label="Switch to dark theme"
    title="Switch theme"
>
    ☾
</button>

            <form
                id="logout-form"
                action="<?= e(url('logout.php')) ?>"
                method="POST"
                class="topbar-logout-form"
            >
                <?= csrfField() ?>
                <button
                    type="submit"
                    class="topbar-action"
                    title="Logout"
                    aria-label="Logout"
                    aria-haspopup="dialog"
                    aria-controls="logout-confirm-dialog"
                >
                    <?= ui_icon('logout', 18) ?>
                </button>
            </form>

            <dialog
                id="logout-confirm-dialog"
                class="logout-confirm-dialog"
                aria-labelledby="logout-confirm-title"
                aria-describedby="logout-confirm-description"
            >
                <div class="logout-confirm-content">
                    <div class="logout-confirm-heading">
                        <span class="logout-confirm-icon" aria-hidden="true">
                            <?= ui_icon('logout', 20) ?>
                        </span>
                        <h2 id="logout-confirm-title">Sign out?</h2>
                    </div>
                    <p id="logout-confirm-description">
                        Are you sure you want to sign out of the Chinook Management System?
                    </p>
                    <div class="logout-confirm-actions">
                        <button type="button" id="logout-cancel" class="btn btn-outline">
                            Stay signed in
                        </button>
                        <button type="button" id="logout-confirm" class="btn btn-danger">
                            Sign out
                        </button>
                    </div>
                </div>
            </dialog>
        </div>

    </header>
