<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';

// Only accept POST requests.
if (!isPostRequest()) {
    render_error_page(405, 'Method Not Allowed', 'This page can only be reached by submitting the edit form.');
}

// Verify the submitted CSRF token.
requireValidCsrfToken();

$pdo = getPDO();

// Retrieve submitted album information.
$albumId = $_POST['album_id'] ?? '';
$title = trim($_POST['title'] ?? '');
$artistId = $_POST['artist_id'] ?? '';
$submittedTracks = $_POST['tracks'] ?? [];

$errors = [];

// Validate album ID.
if (!isPositiveInteger($albumId)) {
    render_error_page(400, 'Invalid Album', 'The album ID that was submitted is not valid.');
}

$albumCheck = $pdo->prepare(
    'SELECT AlbumId, Title FROM albums WHERE AlbumId = :album_id'
);

$albumCheck->execute([
    'album_id' => $albumId
]);

$existingAlbum = $albumCheck->fetch();

if (!$existingAlbum) {
    render_error_page(404, 'Album Not Found', 'The requested album could not be found.');
}

$oldTitle = $existingAlbum['Title'];
// Validate album title.
if (!isRequired($title)) {
    $errors[] = 'Album title is required.';
} elseif (!isWithinMaxLength($title, 95)) {
    $errors[] = 'Album title must not exceed 95 characters.';
}

// Validate artist ID.
if (!isPositiveInteger($artistId)) {
    $errors[] = 'Please select a valid artist.';
} else {
    $artistCheck = $pdo->prepare(
        'SELECT ArtistId FROM artists WHERE ArtistId = :artist_id'
    );

    $artistCheck->execute([
        'artist_id' => $artistId
    ]);

    if (!$artistCheck->fetch()) {
        $errors[] = 'The selected artist does not exist.';
    }
}

// Validate submitted tracks.
if (!is_array($submittedTracks) || count($submittedTracks) === 0) {
    $errors[] = 'No tracks were submitted.';
} elseif (count($submittedTracks) > 50) {
    $errors[] = 'An album cannot contain more than 50 submitted tracks.';
}

// Retrieve valid genre and media type IDs.
$validGenreIds = $pdo->query(
    'SELECT GenreId FROM genres'
)->fetchAll(PDO::FETCH_COLUMN);

$validMediaTypeIds = $pdo->query(
    'SELECT MediaTypeId FROM media_types'
)->fetchAll(PDO::FETCH_COLUMN);

// Retrieve the track IDs that currently belong to this album.
$trackCheck = $pdo->prepare(
    'SELECT TrackId FROM tracks WHERE AlbumId = :album_id'
);

$trackCheck->execute([
    'album_id' => $albumId
]);

$existingTrackIds = $trackCheck->fetchAll(PDO::FETCH_COLUMN);

// Validate each submitted track.
if (is_array($submittedTracks)) {

    foreach ($submittedTracks as $index => $track) {

        $trackNumber = $index + 1;

        if (!is_array($track)) {
            $errors[] = "Track {$trackNumber}: Invalid track information.";
            continue;
        }

        $trackId = $track['track_id'] ?? '';
        $trackName = trim($track['name'] ?? '');
        $composer = trim($track['composer'] ?? '');
        $genreId = $track['genre_id'] ?? '';
        $mediaTypeId = $track['media_type_id'] ?? '';
        $milliseconds = $track['milliseconds'] ?? '';
        $bytes = $track['bytes'] ?? '';
        $unitPrice = $track['unit_price'] ?? '';

        // Verify that the track belongs to this album.
        if (
            !isPositiveInteger($trackId) ||
            !in_array((int) $trackId, array_map('intval', $existingTrackIds), true)
        ) {
            $errors[] = "Track {$trackNumber}: Invalid track ID.";
            continue;
        }

        // Validate track name.
        if (!isRequired($trackName)) {
            $errors[] = "Track {$trackNumber}: Track name is required.";
        } elseif (!isWithinMaxLength($trackName, 123)) {
            $errors[] = "Track {$trackNumber}: Track name must not exceed 123 characters.";
        }

        // Validate composer.
        if (!isWithinMaxLength($composer, 188)) {
            $errors[] = "Track {$trackNumber}: Composer must not exceed 188 characters.";
        }

        // Validate genre.
        if ($genreId !== '' && !isValidSelection($genreId, $validGenreIds)) {
            $errors[] = "Track {$trackNumber}: Please select a valid genre.";
        }

        // Validate media type.
        if (!isValidSelection($mediaTypeId, $validMediaTypeIds)) {
            $errors[] = "Track {$trackNumber}: Please select a valid media type.";
        }

        // Validate duration.
        if (
            !isPositiveInteger($milliseconds) ||
            (float) $milliseconds > 2147483647
        ) {
            $errors[] = "Track {$trackNumber}: Enter a valid duration in milliseconds.";
        }

        // Validate file size. Zero is allowed.
        if ($bytes !== '') {

            $bytesString = (string) $bytes;

            if (
                !ctype_digit($bytesString) ||
                filter_var($bytesString, FILTER_VALIDATE_INT) === false
            ) {
                $errors[] = "Track {$trackNumber}: Enter a valid file size in bytes.";
            }
        }

        // Validate unit price.
        if (!isValidPrice($unitPrice)) {
            $errors[] = "Track {$trackNumber}: Enter a valid price between £0.00 and £9.99.";
        }
    }
}

// Submitted values to refill the edit form with (only used on failure).
$oldInput = [
    'title'     => $title,
    'artist_id' => is_scalar($artistId) ? (string) $artistId : '',
    'tracks'    => flash_clean_tracks($submittedTracks, [
        'track_id',
        'name',
        'composer',
        'genre_id',
        'media_type_id',
        'milliseconds',
        'bytes',
        'unit_price'
    ])
];

$editUrl = 'albums/edit.php?id=' . (int) $albumId;

// Validation failed: return to the edit form with errors and the submitted values.
if (!empty($errors)) {

    flash_errors($errors, $oldInput);

    redirect($editUrl);
    exit;
}

// All validation passed. Start transaction.
try {

    $pdo->beginTransaction();

    // Update album information.
    $albumUpdate = $pdo->prepare(
        'UPDATE albums
         SET Title = :title,
             ArtistId = :artist_id
         WHERE AlbumId = :album_id'
    );

    $albumUpdate->execute([
        'title' => $title,
        'artist_id' => $artistId,
        'album_id' => $albumId
    ]);

    // Update each existing track.
    $trackUpdate = $pdo->prepare(
        'UPDATE tracks
         SET Name = :name,
             Composer = :composer,
             GenreId = :genre_id,
             MediaTypeId = :media_type_id,
             Milliseconds = :milliseconds,
             Bytes = :bytes,
             UnitPrice = :unit_price
         WHERE TrackId = :track_id
           AND AlbumId = :album_id'
    );

    foreach ($submittedTracks as $track) {

        $trackUpdate->execute([

            'name' => trim($track['name']),
            'composer' => trim($track['composer']) !== ''
                ? trim($track['composer'])
                : null,

            'genre_id' => $track['genre_id'] !== ''
                ? $track['genre_id']
                : null,

            'media_type_id' => $track['media_type_id'],
            'milliseconds' => $track['milliseconds'],

            'bytes' => $track['bytes'] !== ''
                ? $track['bytes']
                : null,

            'unit_price' => $track['unit_price'],
            'track_id' => $track['track_id'],
            'album_id' => $albumId

        ]);
    }

    // Commit all changes.
$pdo->commit();

// Record album update.
logActivity(
    'update',
    'Updated album: ' . $oldTitle . ' to ' . $title . ' (ID: ' . $albumId . ')',
    'album',
    $albumId
);

flash_add('success', 'Album "' . $title . '" was updated successfully.');

    // Redirect to the updated album details.
    redirect('albums/view.php?id=' . $albumId);
    exit;

} catch (Throwable $e) {

    // Roll back all changes if something fails.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Album update failed: ' . $e->getMessage());

    // Send the user back to the form with their input intact.
    flash_errors(
        ['Unable to update the album. Please try again later.'],
        $oldInput
    );

    redirect($editUrl);
    exit;
}