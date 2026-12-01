
<?php

/**
 * Authentication Functions
 *
 * Provides reusable functions for checking
 * user authentication and access permissions.
 */

// Load application configuration and URL helpers.
require_once __DIR__ . '/functions.php';


/*
|--------------------------------------------------------------------------
| Session User Information
|--------------------------------------------------------------------------
|
| When authentication is implemented, the logged-in
| user's information will be stored in:
|
| $_SESSION['user']
|
| Expected structure:
|
| [
|     'id'    => 1,
|     'name'  => 'Administrator',
|     'email' => 'admin@example.com',
|     'role'  => 'admin'
| ]
|
*/


/*
|--------------------------------------------------------------------------
| Check Login Status
|--------------------------------------------------------------------------
*/

/**
 * Check whether a valid user session exists.
 *
 * @return bool
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user'])
        && is_array($_SESSION['user'])
        && isset($_SESSION['user']['id'])
        && isPositiveUserId($_SESSION['user']['id']);
}


/*
|--------------------------------------------------------------------------
| Validate Session User ID
|--------------------------------------------------------------------------
*/

/**
 * Check whether a user ID is a valid positive integer.
 *
 * @param mixed $id
 * @return bool
 */
function isPositiveUserId($id): bool
{
    if (is_int($id)) {
        return $id > 0;
    }

    if (!is_string($id) || $id === '') {
        return false;
    }

    return ctype_digit($id) && (int) $id > 0;
}


/*
|--------------------------------------------------------------------------
| Get Current User
|--------------------------------------------------------------------------
*/

/**
 * Retrieve the currently logged-in user's information.
 *
 * @return array|null
 */
function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    return $_SESSION['user'];
}


/*
|--------------------------------------------------------------------------
| Check User Role
|--------------------------------------------------------------------------
*/

/**
 * Check whether the logged-in user has a specific role.
 *
 * @param string $role
 * @return bool
 */
function hasRole(string $role): bool
{
    if (!isLoggedIn()) {
        return false;
    }

    $userRole = $_SESSION['user']['role'] ?? '';

    return is_string($userRole)
        && hash_equals($role, $userRole);
}


/*
|--------------------------------------------------------------------------
| Require Login
|--------------------------------------------------------------------------
*/

/**
 * Redirect unauthenticated users to the login page.
 *
 * @return void
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}


/*
|--------------------------------------------------------------------------
| Require Specific Role
|--------------------------------------------------------------------------
*/

/**
 * Restrict access to users with a specified role.
 *
 * @param string $role
 * @return void
 */
function requireRole(string $role): void
{
    requireLogin();

    if (!hasRole($role)) {

        http_response_code(403);

        exit('Access denied. You do not have permission to access this page.');
    }
}
