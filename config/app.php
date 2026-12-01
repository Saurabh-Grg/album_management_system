
<?php

/**
 * Application Initialisation
 *
 * This file prepares the application environment.
 * It should be included before using application
 * functions, sessions or database connections.
 */

// Prevent direct access to configuration files.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/*
|--------------------------------------------------------------------------
| Application Initialisation
|--------------------------------------------------------------------------
*/

// Define the application initialisation constant.
if (!defined('APP_INITIALISED')) {
    define('APP_INITIALISED', true);
}

/*
|--------------------------------------------------------------------------
| Load Application Constants
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/constants.php';

/*
|--------------------------------------------------------------------------
| Timezone Configuration
|--------------------------------------------------------------------------
*/

date_default_timezone_set(DEFAULT_TIMEZONE);

/*
|--------------------------------------------------------------------------
| Error Reporting
|--------------------------------------------------------------------------
*/

if (APP_ENV === 'development') {

    // Display errors during development.
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');

} else {

    // Hide errors from visitors in production.
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');

}

/*
|--------------------------------------------------------------------------
| Session Configuration
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {

    // Prevent JavaScript from accessing session cookies.
    ini_set('session.cookie_httponly', '1');

    // Use cookies only for session management.
    ini_set('session.use_only_cookies', '1');

    // Prevent session IDs being accepted through URLs.
    ini_set('session.use_trans_sid', '0');

    // Start the session.
    session_start();
}

/*
|--------------------------------------------------------------------------
| Character Encoding
|--------------------------------------------------------------------------
*/

ini_set('default_charset', 'UTF-8');
