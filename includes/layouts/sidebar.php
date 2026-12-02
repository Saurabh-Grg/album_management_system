<?php
/**
 * Shared application sidebar.
 * Highlights the current section automatically.
 */

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../permissions.php';
require_once __DIR__ . '/icons.php';

// Get the current URL path.
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$currentPath = $currentPath ?: '/';

// Remove the application base path if one exists.
$basePath = parse_url(BASE_URL, PHP_URL_PATH);

if (!empty($basePath) && $basePath !== '/') {
    $currentPath = substr($currentPath, strlen($basePath)) ?: '/';
}

// Check whether a navigation section is currently active.
$isActive = function (string $section) use ($currentPath): bool {
    return str_starts_with($currentPath, '/' . $section . '/');
};

/**
 * Navigation definition.
 * Each item: [section folder, label, link, icon name, permission or admin marker]
 */
$navSections = [
    'Main Menu' => [
        ['dashboard', 'Dashboard', 'dashboard/index.php', 'dashboard', 'dashboard.view'],
    ],
    'Music Library' => [
        ['albums',      'Albums',      'albums/index.php',      'albums', 'albums.view'],
        ['artists',     'Artists',     'artists/index.php',     'artists', 'artists.view'],
        ['tracks',      'Tracks',      'tracks/index.php',      'tracks', 'tracks.view'],
        ['genres',      'Genres',      'genres/index.php',      'genres', 'genres.view'],
        ['media-types', 'Media Types', 'media-types/index.php', 'media', 'media_types.view'],
        ['playlists',   'Playlists',   'playlists/index.php',   'playlists', 'admin'],
    ],
    'People' => [
        ['customers', 'Customers', 'customers/index.php', 'customers', 'admin'],
        ['employees', 'Employees', 'employees/index.php', 'employees', 'admin'],
    ],
    'Management' => [
        ['reports',       'Reports',         'reports/index.php',       'reports', 'reports.view'],
        ['users',         'User Management', 'users/index.php',         'users', 'admin'],
        ['activity-logs', 'Activity Logs',   'activity-logs/index.php', 'activity', 'admin'],
    ],
    'System' => [
        ['settings', 'Settings',     'settings/index.php', 'settings', 'settings.view'],
        ['search',   'Search',       'search/index.php',   'search', null],
        ['help',     'Help & About', 'help/index.php',     'help', null],
    ],
];

$navSections = array_filter(
    array_map(
        static function (array $items): array {
            return array_values(array_filter(
                $items,
                static function (array $item): bool {
                    $permission = $item[4];

                    if ($permission === 'admin') {
                        return hasRole('admin');
                    }

                    return $permission === null || userCan($permission);
                }
            ));
        },
        $navSections
    )
);
?>

<aside class="sidebar" id="app-sidebar" aria-label="Sidebar">

    <!-- Brand -->
    <a href="<?= e(url('dashboard/index.php')) ?>" class="sidebar-brand">
        <span class="brand-mark"><?= ui_icon('note', 22) ?></span>

        <span class="sidebar-brand-text">
            <span class="sidebar-brand-name"><?= e(APP_NAME) ?></span>
            <span class="sidebar-brand-tag">Music Catalogue</span>
        </span>
    </a>

    <!-- Navigation sections -->
    <?php foreach ($navSections as $sectionTitle => $items): ?>
        <div class="sidebar-section">

            <span class="sidebar-section-title"><?= e($sectionTitle) ?></span>

            <nav class="sidebar-nav" aria-label="<?= e($sectionTitle) ?>">

                <?php foreach ($items as [$key, $label, $link, $icon]): ?>
                    <?php $active = $isActive($key); ?>

                    <a href="<?= e(url($link)) ?>"
                       class="sidebar-link <?= $active ? 'active' : '' ?>"
                       <?= $active ? 'aria-current="page"' : '' ?>>

                        <span class="nav-icon"><?= ui_icon($icon, 20) ?></span>
                        <span class="nav-label"><?= e($label) ?></span>

                    </a>
                <?php endforeach; ?>

            </nav>
        </div>
    <?php endforeach; ?>

    <!-- Sidebar bottom -->
    <div class="sidebar-bottom">
        <div class="sidebar-user">

            <?php $sidebarUser = currentUser(); ?>
            <?php
            $sidebarUserName = is_string($sidebarUser['name'] ?? null)
                ? $sidebarUser['name']
                : 'Account';
            $sidebarUserRole = is_string($sidebarUser['role'] ?? null)
                ? ucfirst($sidebarUser['role'])
                : 'User';
            ?>
            <div class="sidebar-user-avatar">
                <?= e(strtoupper(substr((string) $sidebarUserName, 0, 1))) ?>
            </div>

            <div class="sidebar-user-info">
                <span class="sidebar-user-name"><?= e($sidebarUserName) ?></span>
                <span class="sidebar-user-role"><?= e($sidebarUserRole) ?></span>
            </div>

        </div>
    </div>

</aside>

<!-- Mobile sidebar overlay -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>