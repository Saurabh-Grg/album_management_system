
<?php
/**
 * Automatic database setup for Chinook Management System.
 *
 * - Creates chinook only when it does not exist.
 * - Imports the original Chinook SQL file only on first creation.
 * - Creates chinook_app and its application tables if missing.
 * - Creates an initial administrator if no admin account exists.
 */

function runDatabaseSetup(): void
{
    $host = DB_HOST;
    $username = DB_USER;
    $password = DB_PASS;

    $chinookDatabase = 'chinook';
    $appDatabase = 'chinook_app';

    // Connect to MySQL server without selecting a database.
    $server = new PDO(
        "mysql:host={$host};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // -------------------------------------------------
    // 1. Create and import the original Chinook database
    // -------------------------------------------------

    $checkChinook = $server->prepare(
        'SELECT SCHEMA_NAME
         FROM INFORMATION_SCHEMA.SCHEMATA
         WHERE SCHEMA_NAME = ?'
    );

    $checkChinook->execute([$chinookDatabase]);

    $chinookExists = (bool) $checkChinook->fetchColumn();

    if (!$chinookExists) {
        $sqlFile = dirname(__DIR__) . '/database/chinook.sql';

        if (!is_file($sqlFile) || !is_readable($sqlFile)) {
            throw new RuntimeException(
                'The original database file database/chinook.sql was not found or cannot be read.'
            );
        }

        // Create the database only because it does not exist.
        $server->exec(
            "CREATE DATABASE `chinook`
             CHARACTER SET utf8mb4
             COLLATE utf8mb4_unicode_ci"
        );

        try {
            // Import the SQL file using MySQLi multi_query.
            if (!class_exists('mysqli')) {
                throw new RuntimeException(
                    'The PHP MySQLi extension is required to import chinook.sql.'
                );
            }

            $mysqli = new mysqli(
                $host,
                $username,
                $password,
                $chinookDatabase
            );

            if ($mysqli->connect_error) {
                throw new RuntimeException(
                    'Could not connect to the Chinook database: ' .
                    $mysqli->connect_error
                );
            }

            $mysqli->set_charset('utf8mb4');

            $sql = file_get_contents($sqlFile);

            if ($sql === false) {
                throw new RuntimeException(
                    'Could not read database/chinook.sql.'
                );
            }

            if (!$mysqli->multi_query($sql)) {
                throw new RuntimeException(
                    'Chinook SQL import failed: ' . $mysqli->error
                );
            }

            // Process all SQL statements and collect any errors.
            do {
                if ($result = $mysqli->store_result()) {
                    $result->free();
                }

                if ($mysqli->errno) {
                    throw new RuntimeException(
                        'Chinook SQL import failed: ' . $mysqli->error
                    );
                }

                if (!$mysqli->more_results()) {
                    break;
                }
            } while ($mysqli->next_result());

            $mysqli->close();

        } catch (Throwable $exception) {
            // Remove the newly created, incomplete database so setup
            // can be safely retried on the next launch.
            $server->exec('DROP DATABASE IF EXISTS `chinook`');

            throw new RuntimeException(
                'Could not initialise the Chinook database: ' .
                $exception->getMessage(),
                0,
                $exception
            );
        }
    }

    // -------------------------------------------------
    // 2. Create the application database if missing
    // -------------------------------------------------

    $server->exec(
        "CREATE DATABASE IF NOT EXISTS `chinook_app`
         CHARACTER SET utf8mb4
         COLLATE utf8mb4_unicode_ci"
    );

    $appPDO = new PDO(
        "mysql:host={$host};dbname={$appDatabase};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // -------------------------------------------------
    // 3. Create users table if missing
    // -------------------------------------------------

    $appPDO->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
            status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            last_login_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci
    ");

    // -------------------------------------------------
    // 4. Create activity_logs table if missing
    // -------------------------------------------------

    $appPDO->exec("
        CREATE TABLE IF NOT EXISTS activity_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NULL,
            user_name VARCHAR(150) NULL,
            user_email VARCHAR(190) NULL,
            action VARCHAR(100) NOT NULL,
            description TEXT NULL,
            entity_type VARCHAR(100) NULL,
            entity_id VARCHAR(100) NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_activity_user_id (user_id),
            INDEX idx_activity_action (action),
            INDEX idx_activity_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci
    ");

    // -------------------------------------------------
    // 5. Create the initial administrator if necessary
    // -------------------------------------------------

    $adminCount = (int) $appPDO->query(
        "SELECT COUNT(*)
         FROM users
         WHERE role = 'admin'"
    )->fetchColumn();

    if ($adminCount === 0) {
        if (
            !defined('INITIAL_ADMIN_NAME') ||
            !defined('INITIAL_ADMIN_EMAIL') ||
            !defined('INITIAL_ADMIN_PASSWORD') ||
            INITIAL_ADMIN_NAME === '' ||
            INITIAL_ADMIN_EMAIL === '' ||
            INITIAL_ADMIN_PASSWORD === ''
        ) {
            throw new RuntimeException(
                'No administrator account exists. Configure the initial administrator details in config/database.php.'
            );
        }

        if (strlen(INITIAL_ADMIN_PASSWORD) < 12) {
            throw new RuntimeException(
                'The initial administrator password must contain at least 12 characters.'
            );
        }

        $passwordHash = password_hash(
            INITIAL_ADMIN_PASSWORD,
            PASSWORD_DEFAULT
        );

        $createAdmin = $appPDO->prepare("
            INSERT INTO users (
                name,
                email,
                password_hash,
                role,
                status
            ) VALUES (
                :name,
                :email,
                :password_hash,
                'admin',
                'active'
            )
        ");

        $createAdmin->execute([
            'name' => INITIAL_ADMIN_NAME,
            'email' => INITIAL_ADMIN_EMAIL,
            'password_hash' => $passwordHash,
        ]);
    }
}
