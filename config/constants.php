
<?php

/**
 * Application Constants
 *
 * Defines global constants used throughout
 * the Chinook Album Management System.
 */

// Prevent direct access to this file.
if (!defined('APP_INITIALISED')) {
    exit('Direct access is not allowed.');
}

/*
|--------------------------------------------------------------------------
| Application Information
|--------------------------------------------------------------------------
*/

define('APP_NAME', 'Chinook Album Management System');

define('APP_VERSION', '1.0.0');

define('APP_ENV', 'development');


/*
|--------------------------------------------------------------------------
| Application Paths
|--------------------------------------------------------------------------
*/

// Absolute path to the project root directory.
define('ROOT_PATH', dirname(__DIR__));

// Application base URL.
define('BASE_URL', 'http://localhost:3000/');


/*
|--------------------------------------------------------------------------
| Directory Paths
|--------------------------------------------------------------------------
*/

define('CONFIG_PATH', ROOT_PATH . '/config');

define('INCLUDES_PATH', ROOT_PATH . '/includes');

define('ASSETS_PATH', ROOT_PATH . '/assets');

define('CSS_PATH', ASSETS_PATH . '/css');

define('JS_PATH', ASSETS_PATH . '/js');

define('IMAGES_PATH', ASSETS_PATH . '/images');

define('DATABASE_PATH', ROOT_PATH . '/database');

define('STORAGE_PATH', ROOT_PATH . '/storage');


/*
|--------------------------------------------------------------------------
| Application Settings
|--------------------------------------------------------------------------
*/

define('DEFAULT_TIMEZONE', 'Europe/London');

define('DEFAULT_ITEMS_PER_PAGE', 10);

define('MAX_ITEMS_PER_PAGE', 100);
