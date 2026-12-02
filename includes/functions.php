<?php

/**
 * Common Application Functions
 *
 * Contains reusable helper functions used
 * throughout the Chinook Management System.
 */

// Load application configuration.
require_once __DIR__ . '/../config/app.php';


/*
|--------------------------------------------------------------------------
| Output Escaping
|--------------------------------------------------------------------------
*/

/**
 * Escape output before displaying it in HTML.
 *
 * Helps prevent Cross-Site Scripting (XSS).
 *
 * @param mixed $value
 * @return string
 */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| URL Helper
|--------------------------------------------------------------------------
*/

/**
 * Generate a URL using the application base URL.
 *
 * Example:
 * url('albums/index.php')
 *
 * @param string $path
 * @return string
 */
function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/'
         . ltrim($path, '/');
}


/*
|--------------------------------------------------------------------------
| Redirect Helper
|--------------------------------------------------------------------------
*/

/**
 * Redirect the user to another application page.
 *
 * @param string $path
 * @return never
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}


/*
|--------------------------------------------------------------------------
| Request Method Helper
|--------------------------------------------------------------------------
*/

/**
 * Check whether the current request uses POST.
 *
 * Useful when processing submitted forms.
 *
 * @return bool
 */
function isPostRequest(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/**
 * Read a request value as a trimmed string without coercing arrays or objects.
 *
 * @param mixed $value
 * @return string|null
 */
function requestString(mixed $value): ?string
{
    return is_string($value) ? trim($value) : null;
}


/*
|--------------------------------------------------------------------------
| Next ID Generator
|--------------------------------------------------------------------------
*/

/**
 * Generate the next available ID while holding
 * a MySQL named lock for the selected table.
 *
 * The callback must perform the INSERT operation
 * before returning, so the lock remains active
 * throughout ID generation and insertion.
 *
 * @param PDO $pdo
 * @param string $table
 * @param callable $callback
 * @return mixed
 * @throws RuntimeException
 */
function withNextId(PDO $pdo, string $table, callable $callback): mixed
{
    // Keep table and column identifiers explicit; values cannot be bound in SQL.
    $allowedTables = [
        'albums' => ['column' => 'AlbumId', 'max' => 32767],
        'artists' => ['column' => 'ArtistId', 'max' => 32767],
        'customers' => ['column' => 'CustomerId', 'max' => 127],
        'employees' => ['column' => 'EmployeeId', 'max' => 127],
        'genres' => ['column' => 'GenreId', 'max' => 127],
        'media_types' => ['column' => 'MediaTypeId', 'max' => 127],
        'playlists' => ['column' => 'PlaylistId', 'max' => 127],
        'tracks' => ['column' => 'TrackId', 'max' => 32767],
    ];

    if (!array_key_exists($table, $allowedTables)) {
        throw new InvalidArgumentException(
            'Invalid table for ID generation.'
        );
    }

    $idColumn = $allowedTables[$table]['column'];
    $maxId = $allowedTables[$table]['max'];

    // Create a unique lock name for this table.
    $lockName = 'chinook_app_' . $table . '_id';

    // Attempt to acquire the MySQL named lock.
    $lockStatement = $pdo->prepare(
        'SELECT GET_LOCK(:lock_name, 10)'
    );

    $lockStatement->execute([
        'lock_name' => $lockName
    ]);

    $lockResult = $lockStatement->fetchColumn();

    if ((int) $lockResult !== 1) {
        throw new RuntimeException(
            'Unable to acquire the database lock. Please try again.'
        );
    }

    try {
        // Calculate the next available ID.
        $sql = "SELECT COALESCE(MAX(`{$idColumn}`), 0) + 1
                FROM `{$table}`";

        $nextId = (int) $pdo->query($sql)->fetchColumn();

        if ($nextId > $maxId) {
            throw new RuntimeException(
                'The ID range for this table has been exhausted.'
            );
        }

        // Execute the supplied operation while holding the lock.
        return $callback($nextId);

    } finally {
        // Always release the lock, even if the operation fails.
        $releaseStatement = $pdo->prepare(
            'SELECT RELEASE_LOCK(:lock_name)'
        );

        $releaseStatement->execute([
            'lock_name' => $lockName
        ]);
    }
}


/*
|--------------------------------------------------------------------------
| Activity Logging
|--------------------------------------------------------------------------
*/

/**
 * Record an activity performed by a logged-in user.
 *
 * Activities are stored in the separate chinook_app
 * database, leaving the original Chinook database unchanged.
 *
 * Logging failures are recorded in the PHP error log
 * and do not interrupt the main application operation.
 *
 * @param string $action
 * @param string $description
 * @param string|null $entityType
 * @param string|int|null $entityId
 * @return bool
 */
function logActivity(
    string $action,
    string $description,
    ?string $entityType = null,
    string|int|null $entityId = null
): bool {

    try {

        // Load the application database connection.
        require_once __DIR__ . '/../config/database.php';

        // Get the current logged-in user.
        $user = $_SESSION['user'] ?? [];

        $userId = $user['id'] ?? null;
        $userName = $user['name'] ?? 'Guest';
        $userEmail = $user['email'] ?? null;

        // Validate the user ID.
        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
                && (int) $userId > 0
            )
        ) {
            $userId = null;
        }

        // Get the visitor's IP address.
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        if (
            !is_string($ipAddress)
            || filter_var($ipAddress, FILTER_VALIDATE_IP) === false
        ) {
            $ipAddress = null;
        }

        // Get the browser or client information.
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if (!is_string($userAgent)) {
            $userAgent = null;
        }

        // Limit values to their database column lengths.
        $userName = mb_substr((string) $userName, 0, 100);
        $userEmail = $userEmail !== null
            ? mb_substr((string) $userEmail, 0, 190)
            : null;

        $action = mb_substr(trim($action), 0, 50);
        $description = mb_substr(trim($description), 0, 255);

        $entityType = $entityType !== null
            ? mb_substr($entityType, 0, 50)
            : null;

        $entityId = $entityId !== null
            ? mb_substr((string) $entityId, 0, 50)
            : null;

        $userAgent = $userAgent !== null
            ? mb_substr($userAgent, 0, 255)
            : null;

        // Prevent empty activity descriptions.
        if ($action === '' || $description === '') {
            return false;
        }

        // Connect to the separate application database.
        $pdo = getAppPDO();

        // Insert the activity using a prepared statement.
        $sql = "
            INSERT INTO activity_logs (
                user_id,
                user_name,
                user_email,
                action,
                description,
                entity_type,
                entity_id,
                ip_address,
                user_agent
            ) VALUES (
                :user_id,
                :user_name,
                :user_email,
                :action,
                :description,
                :entity_type,
                :entity_id,
                :ip_address,
                :user_agent
            )
        ";

        $statement = $pdo->prepare($sql);

        $statement->execute([
            'user_id' => $userId,
            'user_name' => $userName,
            'user_email' => $userEmail,
            'action' => $action,
            'description' => $description,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent
        ]);

        return true;

    } catch (Throwable $exception) {

        // Do not interrupt the main application operation.
        error_log(
            'Activity logging failed: ' . $exception->getMessage()
        );

        return false;
    }
}
