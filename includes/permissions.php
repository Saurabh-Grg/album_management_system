
<?php

/**
 * Application Permissions
 *
 * Defines role-based access permissions
 * for the Chinook Album Management System.
 */

// Load authentication functions.
require_once __DIR__ . '/auth.php';


/*
|--------------------------------------------------------------------------
| Permission Definitions
|--------------------------------------------------------------------------
|
| Administrators have full access.
|
| Staff members can view, create and update
| albums, artists and tracks.
|
| Staff members cannot delete records or
| access administrative management features.
|
*/

$permissions = [

    'admin' => [

        '*'

    ],

    'staff' => [

        // Dashboard
        'dashboard.view',

        // Albums
        'albums.view',
        'albums.create',
        'albums.update',

        // Artists
        'artists.view',
        'artists.create',
        'artists.update',

        // Tracks
        'tracks.view',
        'tracks.create',
        'tracks.update',

        // Supporting information
        'genres.view',
        'media_types.view',

        // Reports
        'reports.view'

    ]

];


/*
|--------------------------------------------------------------------------
| Check Permission
|--------------------------------------------------------------------------
*/

/**
 * Check whether the current user has a permission.
 *
 * Administrators automatically have all permissions.
 *
 * @param string $permission
 * @return bool
 */
function userCan(string $permission): bool
{
    global $permissions;

    // A user must be logged in first.
    if (!isLoggedIn()) {
        return false;
    }

    $role = $_SESSION['user']['role'] ?? '';

    // Reject unknown roles.
    if (!isset($permissions[$role])) {
        return false;
    }

    // Administrators have unrestricted application access.
    if (in_array('*', $permissions[$role], true)) {
        return true;
    }

    // Check the requested permission.
    return in_array($permission, $permissions[$role], true);
}


/*
|--------------------------------------------------------------------------
| Require Permission
|--------------------------------------------------------------------------
*/

/**
 * Prevent access if the current user lacks permission.
 *
 * @param string $permission
 * @return void
 */
function requirePermission(string $permission): void
{
    requireLogin();

    if (!userCan($permission)) {

        http_response_code(403);

        exit(
            'Access denied. You do not have permission '
            . 'to perform this action.'
        );
    }
}
