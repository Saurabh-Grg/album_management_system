
<?php

/**
 * Database Configuration
 *
 * Manages separate PDO connections for:
 *
 * 1. Chinook database - original music-store data.
 * 2. Application database - user accounts and authentication.
 */

// Load application configuration.
require_once __DIR__ . '/app.php';


/*
|--------------------------------------------------------------------------
| Database Credentials
|--------------------------------------------------------------------------
*/

// Shared MySQL connection settings.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');

// Original Chinook database.
define('DB_NAME', 'chinook');

// Separate application database.
define('APP_DB_NAME', 'chinook_app');

// Initial administrator
define('INITIAL_ADMIN_NAME', 'System Administrator');
define('INITIAL_ADMIN_EMAIL', 'admin@chinook.com');
define('INITIAL_ADMIN_PASSWORD', 'Chinookadmin@123'); // Change this password after first login.


// Run automatic database setup.
require_once __DIR__ . '/../setup/database-setup.php';

runDatabaseSetup();


/*
|--------------------------------------------------------------------------
| PDO Connection Options
|--------------------------------------------------------------------------
*/

/**
 * Returns the shared PDO connection options.
 *
 * @return array
 */
function getDatabaseOptions(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ];
}


/*
|--------------------------------------------------------------------------
| Chinook Database Connection
|--------------------------------------------------------------------------
*/

/**
 * Returns the PDO connection to the original Chinook database.
 *
 * @return PDO
 * @throws RuntimeException
 */
function getPDO(): PDO
{
    static $pdo = null;

    // Reuse the existing connection.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST
         . ';port=' . DB_PORT
         . ';dbname=' . DB_NAME
         . ';charset=utf8mb4';

    try {

        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            getDatabaseOptions()
        );

        return $pdo;

    } catch (PDOException $exception) {

        error_log(
            'Chinook database connection failed: '
            . $exception->getMessage()
        );

        throw new RuntimeException(
            'Unable to connect to the Chinook database. '
            . 'Please check the database configuration.'
        );
    }
}


/*
|--------------------------------------------------------------------------
| Application Database Connection
|--------------------------------------------------------------------------
*/

/**
 * Returns the PDO connection to the application database.
 *
 * This database stores application users and authentication data.
 *
 * @return PDO
 * @throws RuntimeException
 */
function getAppPDO(): PDO
{
    static $pdo = null;

    // Reuse the existing connection.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST
         . ';port=' . DB_PORT
         . ';dbname=' . APP_DB_NAME
         . ';charset=utf8mb4';

    try {

        $pdo = new PDO(
            $dsn,
            DB_USER,
            DB_PASS,
            getDatabaseOptions()
        );

        return $pdo;

    } catch (PDOException $exception) {

        error_log(
            'Application database connection failed: '
            . $exception->getMessage()
        );

        throw new RuntimeException(
            'Unable to connect to the application database. '
            . 'Please check the database configuration.'
        );
    }
}
