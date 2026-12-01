
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

requirePermission('reports.view');

$pdo = getPDO();

/*
|--------------------------------------------------------------------------
| 1. SAFE INPUT HELPERS
|--------------------------------------------------------------------------
*/

// Read a GET parameter only when it is a string.
function exportGetString(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

// Validate positive integer filter values.
function exportPositiveId($value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }

    $id = filter_var($value, FILTER_VALIDATE_INT);

    return ($id !== false && $id !== null && $id > 0)
        ? $id
        : null;
}

// Validate YYYY-MM-DD dates.
function exportValidDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    [$year, $month, $day] = array_map(
        'intval',
        explode('-', $date)
    );

    return checkdate($month, $day, $year);
}

// Get an allowlisted sort column and direction.
function exportGetSorting(
    array $allowedSorts,
    string $defaultSort
): array {
    $sort = exportGetString('sort', $defaultSort);

    if (!isset($allowedSorts[$sort])) {
        $sort = $defaultSort;
    }

    $direction = strtolower(
        exportGetString('direction', 'desc')
    );

    $direction = $direction === 'asc' ? 'ASC' : 'DESC';

    return [
        'column' => $allowedSorts[$sort],
        'direction' => $direction
    ];
}

/*
|--------------------------------------------------------------------------
| 2. CSV SECURITY
|--------------------------------------------------------------------------
*/

// Prevent spreadsheet formula injection in text cells.
// Legitimate numeric values, including negative numbers, are preserved.
function exportSafeCell($value): string
{
    if ($value === null) {
        return '';
    }

    $value = (string) $value;

    // Preserve legitimate numeric values.
    if (is_numeric($value)) {
        return $value;
    }

    // Protect text beginning with spreadsheet formula characters.
    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        return "'" . $value;
    }

    return $value;
}

/*
|--------------------------------------------------------------------------
| 3. DATABASE QUERY HELPER
|--------------------------------------------------------------------------
*/

function exportFetchRows(
    PDO $pdo,
    string $sql,
    array $params
): array {
    $statement = $pdo->prepare($sql);

    foreach ($params as $key => $value) {
        $type = is_int($value)
            ? PDO::PARAM_INT
            : PDO::PARAM_STR;

        $statement->bindValue($key, $value, $type);
    }

    $statement->execute();

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

/*
|--------------------------------------------------------------------------
| 4. VALIDATE REPORT TYPE
|--------------------------------------------------------------------------
*/

$report = exportGetString('report');

$allowedReports = [
    'albums',
    'artists',
    'tracks',
    'sales'
];

if (!in_array($report, $allowedReports, true)) {
    http_response_code(400);
    exit('Invalid report type.');
}

$headers = [];
$rows = [];
$filename = '';

/*
|--------------------------------------------------------------------------
| 5. ALBUMS REPORT
|--------------------------------------------------------------------------
*/

if ($report === 'albums') {

    $search = exportGetString('search');

    $artistId = exportPositiveId(
        $_GET['artist'] ?? ''
    );

    // Sorting
    $allowedSorts = [
        'id' => 'al.AlbumId',
        'title' => 'al.Title',
        'artist' => 'ar.Name',
        'tracks' => 'TrackCount'
    ];

    $sorting = exportGetSorting($allowedSorts, 'id');

    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = '(
            al.Title LIKE :album_search
            OR ar.Name LIKE :artist_search
        )';

        $searchTerm = '%' . $search . '%';

        $params[':album_search'] = $searchTerm;
        $params[':artist_search'] = $searchTerm;
    }

    if ($artistId !== null) {
        $conditions[] = 'al.ArtistId = :artist_id';
        $params[':artist_id'] = $artistId;
    }

    $whereSQL = $conditions
        ? 'WHERE ' . implode(' AND ', $conditions)
        : '';

    $sql = "
        SELECT
            al.AlbumId,
            al.Title AS AlbumTitle,
            ar.Name AS ArtistName,
            COUNT(t.TrackId) AS TrackCount
        FROM albums al
        LEFT JOIN artists ar
            ON al.ArtistId = ar.ArtistId
        LEFT JOIN tracks t
            ON al.AlbumId = t.AlbumId
        $whereSQL
        GROUP BY
            al.AlbumId,
            al.Title,
            ar.Name
        ORDER BY
            {$sorting['column']} {$sorting['direction']},
            al.AlbumId ASC
    ";

    $rows = exportFetchRows($pdo, $sql, $params);

    $headers = [
        'Album ID',
        'Album Title',
        'Artist',
        'Track Count'
    ];

    $filename = 'chinook_albums_report';

/*
|--------------------------------------------------------------------------
| 6. ARTISTS REPORT
|--------------------------------------------------------------------------
*/

} elseif ($report === 'artists') {

    $search = exportGetString('search');

    // Sorting
    $allowedSorts = [
        'id' => 'ar.ArtistId',
        'name' => 'ar.Name',
        'albums' => 'AlbumCount',
        'tracks' => 'TrackCount'
    ];

    $sorting = exportGetSorting($allowedSorts, 'id');

    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = 'ar.Name LIKE :search';
        $params[':search'] = '%' . $search . '%';
    }

    $whereSQL = $conditions
        ? 'WHERE ' . implode(' AND ', $conditions)
        : '';

    $sql = "
        SELECT
            ar.ArtistId,
            ar.Name AS ArtistName,
            COUNT(DISTINCT al.AlbumId) AS AlbumCount,
            COUNT(DISTINCT t.TrackId) AS TrackCount
        FROM artists ar
        LEFT JOIN albums al
            ON ar.ArtistId = al.ArtistId
        LEFT JOIN tracks t
            ON al.AlbumId = t.AlbumId
        $whereSQL
        GROUP BY
            ar.ArtistId,
            ar.Name
        ORDER BY
            {$sorting['column']} {$sorting['direction']},
            ar.ArtistId ASC
    ";

    $rows = exportFetchRows($pdo, $sql, $params);

    $headers = [
        'Artist ID',
        'Artist Name',
        'Album Count',
        'Track Count'
    ];

    $filename = 'chinook_artists_report';

/*
|--------------------------------------------------------------------------
| 7. TRACKS REPORT
|--------------------------------------------------------------------------
*/

} elseif ($report === 'tracks') {

    $search = exportGetString('search');

    $albumId = exportPositiveId(
        $_GET['album'] ?? ''
    );

    $artistId = exportPositiveId(
        $_GET['artist'] ?? ''
    );

    $genreId = exportPositiveId(
        $_GET['genre'] ?? ''
    );

    $mediaTypeId = exportPositiveId(
        $_GET['media_type'] ?? ''
    );

    // Sorting
    $allowedSorts = [
        'id' => 't.TrackId',
        'name' => 't.Name',
        'album' => 'al.Title',
        'artist' => 'ar.Name',
        'duration' => 't.Milliseconds',
        'price' => 't.UnitPrice'
    ];

    $sorting = exportGetSorting($allowedSorts, 'id');

    $conditions = [];
    $params = [];

    if ($search !== '') {

        $conditions[] = '(
            t.Name LIKE :track_search
            OR t.Composer LIKE :composer_search
            OR al.Title LIKE :album_search
            OR ar.Name LIKE :artist_search
        )';

        $searchTerm = '%' . $search . '%';

        $params[':track_search'] = $searchTerm;
        $params[':composer_search'] = $searchTerm;
        $params[':album_search'] = $searchTerm;
        $params[':artist_search'] = $searchTerm;
    }

    if ($albumId !== null) {
        $conditions[] = 't.AlbumId = :album_id';
        $params[':album_id'] = $albumId;
    }

    if ($artistId !== null) {
        $conditions[] = 'al.ArtistId = :artist_id';
        $params[':artist_id'] = $artistId;
    }

    if ($genreId !== null) {
        $conditions[] = 't.GenreId = :genre_id';
        $params[':genre_id'] = $genreId;
    }

    if ($mediaTypeId !== null) {
        $conditions[] = 't.MediaTypeId = :media_type_id';
        $params[':media_type_id'] = $mediaTypeId;
    }

    $whereSQL = $conditions
        ? 'WHERE ' . implode(' AND ', $conditions)
        : '';

    $sql = "
        SELECT
            t.TrackId,
            t.Name AS TrackName,
            t.Composer,
            al.Title AS AlbumTitle,
            ar.Name AS ArtistName,
            g.Name AS GenreName,
            mt.Name AS MediaTypeName,
            t.Milliseconds,
            t.Bytes,
            t.UnitPrice
        FROM tracks t
        LEFT JOIN albums al
            ON t.AlbumId = al.AlbumId
        LEFT JOIN artists ar
            ON al.ArtistId = ar.ArtistId
        LEFT JOIN genres g
            ON t.GenreId = g.GenreId
        LEFT JOIN media_types mt
            ON t.MediaTypeId = mt.MediaTypeId
        $whereSQL
        ORDER BY
            {$sorting['column']} {$sorting['direction']},
            t.TrackId ASC
    ";

    $rows = exportFetchRows($pdo, $sql, $params);

    $headers = [
        'Track ID',
        'Track Name',
        'Composer',
        'Album',
        'Artist',
        'Genre',
        'Media Type',
        'Duration (Milliseconds)',
        'File Size (Bytes)',
        'Unit Price'
    ];

    $filename = 'chinook_tracks_report';

/*
|--------------------------------------------------------------------------
| 8. SALES REPORT
|--------------------------------------------------------------------------
*/

} elseif ($report === 'sales') {

    $search = exportGetString('search');

    $dateFrom = exportGetString('date_from');
    $dateTo = exportGetString('date_to');

    if (!exportValidDate($dateFrom)) {
        $dateFrom = '';
    }

    if (!exportValidDate($dateTo)) {
        $dateTo = '';
    }

    // Sorting
    $allowedSorts = [
        'id' => 'i.InvoiceId',
        'date' => 'i.InvoiceDate',
        'customer' => 'CustomerName',
        'country' => 'i.BillingCountry',
        'total' => 'i.Total',
        'items' => 'ItemQuantity'
    ];

    $sorting = exportGetSorting($allowedSorts, 'date');

    $conditions = [];
    $params = [];

    if ($search !== '') {

        $conditions[] = "(
            CAST(i.InvoiceId AS CHAR) LIKE :invoice_search
            OR c.FirstName LIKE :first_name_search
            OR c.LastName LIKE :last_name_search
            OR CONCAT(c.FirstName, ' ', c.LastName) LIKE :full_name_search
            OR i.BillingCity LIKE :city_search
            OR i.BillingCountry LIKE :country_search
        )";

        $searchTerm = '%' . $search . '%';

        $params[':invoice_search'] = $searchTerm;
        $params[':first_name_search'] = $searchTerm;
        $params[':last_name_search'] = $searchTerm;
        $params[':full_name_search'] = $searchTerm;
        $params[':city_search'] = $searchTerm;
        $params[':country_search'] = $searchTerm;
    }

    if ($dateFrom !== '') {
        $conditions[] = 'i.InvoiceDate >= :date_from';
        $params[':date_from'] = $dateFrom . ' 00:00:00';
    }

    if ($dateTo !== '') {

        $nextDay = (new DateTimeImmutable($dateTo))
            ->modify('+1 day')
            ->format('Y-m-d');

        $conditions[] = 'i.InvoiceDate < :date_to';
        $params[':date_to'] = $nextDay . ' 00:00:00';
    }

    $whereSQL = $conditions
        ? 'WHERE ' . implode(' AND ', $conditions)
        : '';

    $sql = "
        SELECT
            i.InvoiceId,
            i.InvoiceDate,
            CONCAT(c.FirstName, ' ', c.LastName) AS CustomerName,
            i.BillingAddress,
            i.BillingCity,
            i.BillingState,
            i.BillingCountry,
            i.BillingPostalCode,
            COALESCE(ii.LineCount, 0) AS LineCount,
            COALESCE(ii.ItemQuantity, 0) AS ItemQuantity,
            i.Total
        FROM invoices i
        LEFT JOIN customers c
            ON i.CustomerId = c.CustomerId
        LEFT JOIN (
            SELECT
                InvoiceId,
                COUNT(*) AS LineCount,
                SUM(Quantity) AS ItemQuantity
            FROM invoice_items
            GROUP BY InvoiceId
        ) ii
            ON i.InvoiceId = ii.InvoiceId
        $whereSQL
        ORDER BY
            {$sorting['column']} {$sorting['direction']},
            i.InvoiceId DESC
    ";

    $rows = exportFetchRows($pdo, $sql, $params);

    $headers = [
        'Invoice ID',
        'Invoice Date',
        'Customer',
        'Billing Address',
        'Billing City',
        'Billing State',
        'Billing Country',
        'Billing Postal Code',
        'Line Items',
        'Item Quantity',
        'Invoice Total'
    ];

    $filename = 'chinook_sales_report';
}

/*
|--------------------------------------------------------------------------
| 9. DOWNLOAD NOTIFICATION TOKEN
|--------------------------------------------------------------------------
*/

// Notify the report page when the CSV response is ready.

$downloadToken = exportGetString('download_token');

if (preg_match('/^[a-f0-9]{32}$/', $downloadToken)) {

    setcookie('chinook_report_download', $downloadToken, [
        'expires' => time() + 60,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off',
        'httponly' => false,
        'samesite' => 'Lax'
    ]);
}

/*
|--------------------------------------------------------------------------
| 10. CSV DOWNLOAD
|--------------------------------------------------------------------------
*/

$filename .= '_' . date('Y-m-d') . '.csv';

logActivity(
    'export',
    'Exported ' . ucfirst($report) . ' report to CSV (' . count($rows) . ' records)',
    'report',
    $report
);

// Clear buffered output to prevent corrupting the CSV.
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: text/csv; charset=UTF-8');

header(
    'Content-Disposition: attachment; filename="' . $filename . '"'
);

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');

if ($output === false) {
    http_response_code(500);
    exit('Unable to create the export file.');
}

// UTF-8 BOM helps spreadsheet applications recognise UTF-8.
fwrite($output, "\xEF\xBB\xBF");

// Write column headings.
fputcsv($output, $headers);

// Write every matching record.
foreach ($rows as $row) {

    $csvRow = [];

    foreach ($row as $value) {
        $csvRow[] = exportSafeCell($value);
    }

    fputcsv($output, $csvRow);
}

fclose($output);

exit;
