<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';

// Only accept POST requests.
if (!isPostRequest()) {
    render_error_page(405, 'Method Not Allowed', 'This page can only be reached by submitting the album form.');
}

// Verify CSRF token.
requireValidCsrfToken();

$pdo = getPDO();

// Collect and sanitise submitted values.
$title = trim($_POST['title'] ?? '');

$artistMode = $_POST['artist_mode'] ?? '';

$artistId = $_POST['artist_id'] ?? '';

$newArtistName = trim($_POST['new_artist_name'] ?? '');

$tracks = $_POST['tracks'] ?? [];

$errors = [];

// --------------------------------------------------
// 1. Validate album information
// --------------------------------------------------

if (!isRequired($title)) {

    $errors[] = 'Album title is required.';

} elseif (!isWithinMaxLength($title, 95)) {

    $errors[] = 'Album title cannot exceed 95 characters.';

}

// --------------------------------------------------
// 2. Validate artist information
// --------------------------------------------------

if ($artistMode === 'existing') {

    if (!isPositiveInteger($artistId)) {

        $errors[] = 'Please select a valid artist.';

    } else {

        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM artists WHERE ArtistId = :id'
        );

        $statement->execute([
            'id' => (int) $artistId
        ]);

        if ((int) $statement->fetchColumn() === 0) {
            $errors[] = 'The selected artist does not exist.';
        }

    }

} elseif ($artistMode === 'new') {

    if (!isRequired($newArtistName)) {

        $errors[] = 'New artist name is required.';

    } elseif (!isWithinMaxLength($newArtistName, 85)) {

        $errors[] = 'Artist name cannot exceed 85 characters.';

    }

} else {

    $errors[] = 'Please choose an artist option.';

}

// --------------------------------------------------
// 3. Validate track information
// --------------------------------------------------

if (!is_array($tracks) || count($tracks) === 0) {

    $errors[] = 'Please add at least one track.';

} elseif (count($tracks) > 50) {

    $errors[] = 'You cannot add more than 50 tracks at once.';

} else {

    // Re-number the tracks (1, 2, 3...) so error messages match what the user sees.
    $tracks = array_values($tracks);

    // Retrieve valid genre IDs.
    $validGenreIds = $pdo->query(
        'SELECT GenreId FROM genres'
    )->fetchAll(PDO::FETCH_COLUMN);

    // Retrieve valid media type IDs.
    $validMediaTypeIds = $pdo->query(
        'SELECT MediaTypeId FROM media_types'
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tracks as $index => $track) {

        $trackNumber = $index + 1;

        if (!is_array($track)) {
            $errors[] = "Track {$trackNumber} contains invalid data.";
            continue;
        }

        $name = trim($track['name'] ?? '');

        $composer = trim($track['composer'] ?? '');

        $genreId = $track['genre_id'] ?? '';

        $mediaTypeId = $track['media_type_id'] ?? '';

        $milliseconds = $track['milliseconds'] ?? '';

        $bytes = $track['bytes'] ?? '';

        $unitPrice = $track['unit_price'] ?? '';

        // Track name.
        if (!isRequired($name)) {

            $errors[] = "Track {$trackNumber}: Name is required.";

        } elseif (!isWithinMaxLength($name, 123)) {

            $errors[] = "Track {$trackNumber}: Name cannot exceed 123 characters.";

        }

        // Composer.
        if (!isWithinMaxLength($composer, 188)) {

            $errors[] = "Track {$trackNumber}: Composer cannot exceed 188 characters.";

        }

        // Genre.
        if (!isValidSelection($genreId, $validGenreIds)) {

            $errors[] = "Track {$trackNumber}: Please select a valid genre.";

        }

        // Media type.
        if (!isValidSelection($mediaTypeId, $validMediaTypeIds)) {

            $errors[] = "Track {$trackNumber}: Please select a valid media type.";

        }

        // Duration.
        if (
            !isPositiveInteger($milliseconds) ||
            (int) $milliseconds > 2147483647
        ) {

            $errors[] = "Track {$trackNumber}: Enter a valid duration in milliseconds.";

        }

        // File size is optional.
        if (
            $bytes !== '' &&
            (
                !isPositiveInteger($bytes) ||
                (float) $bytes > PHP_INT_MAX
            )
        ) {

            $errors[] = "Track {$trackNumber}: Enter a valid file size in bytes.";

        }

        // Unit price.
        if (!isValidPrice((string) $unitPrice)) {

            $errors[] = "Track {$trackNumber}: Enter a valid price between £0.00 and £9.99.";

        }

    }

}

// --------------------------------------------------
// 4. Validation failed: go back to the form with the
//    errors shown and the submitted values refilled
// --------------------------------------------------

// Submitted values to refill the form with (only used on failure).
$oldInput = [
    'title'           => $title,
    'artist_mode'     => $artistMode,
    'artist_id'       => is_scalar($artistId) ? (string) $artistId : '',
    'new_artist_name' => $newArtistName,
    'tracks'          => flash_clean_tracks($tracks, [
        'name',
        'composer',
        'genre_id',
        'media_type_id',
        'milliseconds',
        'bytes',
        'unit_price'
    ])
];

if (!empty($errors)) {

    flash_errors($errors, $oldInput);

    redirect('albums/create.php');
    exit;
}

// --------------------------------------------------
// 5. Insert records using a transaction
// --------------------------------------------------

try {

    $pdo->beginTransaction();

    // ----------------------------------------------
    // Create a new artist if requested.
    // ----------------------------------------------

    if ($artistMode === 'new') {

        $artistId = withNextId(
            $pdo,
            'artists',
            function ($nextId) use ($pdo, $newArtistName) {

                $sql = "
                    INSERT INTO artists (ArtistId, Name)
                    VALUES (:id, :name)
                ";

                $statement = $pdo->prepare($sql);

                $statement->execute([
                    'id' => $nextId,
                    'name' => $newArtistName
                ]);

                return $nextId;

            }
        );

    } else {

        $artistId = (int) $artistId;

    }

    // ----------------------------------------------
    // Create the album.
    // ----------------------------------------------

    $albumId = withNextId(
        $pdo,
        'albums',
        function ($nextId) use ($pdo, $title, $artistId) {

            $sql = "
                INSERT INTO albums (AlbumId, Title, ArtistId)
                VALUES (:id, :title, :artist_id)
            ";

            $statement = $pdo->prepare($sql);

            $statement->execute([
                'id' => $nextId,
                'title' => $title,
                'artist_id' => $artistId
            ]);

            return $nextId;

        }
    );

    // ----------------------------------------------
    // Insert all submitted tracks.
    // ----------------------------------------------

    foreach ($tracks as $track) {

        withNextId(
            $pdo,
            'tracks',
            function ($nextId) use ($pdo, $track, $albumId) {

                $sql = "
                    INSERT INTO tracks (
                        TrackId,
                        Name,
                        AlbumId,
                        MediaTypeId,
                        GenreId,
                        Composer,
                        Milliseconds,
                        Bytes,
                        UnitPrice
                    )
                    VALUES (
                        :track_id,
                        :name,
                        :album_id,
                        :media_type_id,
                        :genre_id,
                        :composer,
                        :milliseconds,
                        :bytes,
                        :unit_price
                    )
                ";

                $statement = $pdo->prepare($sql);

                $statement->execute([

                    'track_id' => $nextId,

                    'name' => trim($track['name']),

                    'album_id' => $albumId,

                    'media_type_id' => (int) $track['media_type_id'],

                    'genre_id' => (int) $track['genre_id'],

                    'composer' => trim($track['composer'] ?? '') ?: null,

                    'milliseconds' => (int) $track['milliseconds'],

                    'bytes' => ($track['bytes'] ?? '') !== ''
                        ? (int) $track['bytes']
                        : null,

                    'unit_price' => $track['unit_price']

                ]);

                return $nextId;

            }
        );

    }

    // All operations succeeded.
$pdo->commit();

// Record album creation.
logActivity(
    'create',
    'Created album: ' . $title . ' (ID: ' . $albumId . ')',
    'album',
    $albumId
);

// Record artist creation if a new artist was added.
if ($artistMode === 'new') {
    logActivity(
        'create',
        'Created artist: ' . $newArtistName . ' (ID: ' . $artistId . ')',
        'artist',
        $artistId
    );
}

flash_add('success', 'Album "' . $title . '" was created successfully.');
    // Redirect to the newly created album.
    redirect('albums/view.php?id=' . $albumId);
    exit;

} catch (Throwable $e) {

    // Roll back any incomplete database operations.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Album creation failed: ' . $e->getMessage());

    // Send the user back to the form with their input intact.
    flash_errors(
        ['Unable to create the album. Please check the submitted information and try again.'],
        $oldInput
    );

    redirect('albums/create.php');
    exit;

}