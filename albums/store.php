<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('albums.create');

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

// Collect and safely retrieve submitted values.
$titleInput = requestString($_POST['title'] ?? null);
$title = $titleInput ?? '';

$artistModeInput = requestString($_POST['artist_mode'] ?? null);
$artistMode = $artistModeInput ?? '';

$artistIdInput = requestString($_POST['artist_id'] ?? null);
$artistId = $artistIdInput ?? '';

$newArtistInput = requestString($_POST['new_artist_name'] ?? null);
$newArtistName = $newArtistInput ?? '';

$tracks = $_POST['tracks'] ?? [];

$errors = [];

// --------------------------------------------------
// 1. Validate album information
// --------------------------------------------------

if ($titleInput === null || !isRequired($title)) {

    $errors[] = 'Album title is required.';

} elseif (!isWithinMaxLength($title, 95)) {

    $errors[] = 'Album title cannot exceed 95 characters.';

}

// --------------------------------------------------
// 2. Validate artist information
// --------------------------------------------------

if ($artistModeInput === null) {

    $errors[] = 'Please choose an artist option.';

} elseif ($artistMode === 'existing') {

    if ($artistIdInput === null || !isPositiveInteger($artistId)) {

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

    if ($newArtistInput === null || !isRequired($newArtistName)) {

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

$normalisedTracks = [];

if (!is_array($tracks) || count($tracks) === 0) {

    $errors[] = 'Please add at least one track.';

} elseif (count($tracks) > 50) {

    $errors[] = 'You cannot add more than 50 tracks at once.';

} else {

    // Re-number tracks so error messages match the form.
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

        // Safely retrieve each track field.
        $nameInput = $readString($track['name'] ?? null);
        $composerInput = $readString($track['composer'] ?? null);
        $genreInput = $readString($track['genre_id'] ?? null);
        $mediaTypeInput = $readString($track['media_type_id'] ?? null);
        $millisecondsInput = $readString($track['milliseconds'] ?? null);
        $bytesInput = $readString($track['bytes'] ?? null);
        $unitPriceInput = $readString($track['unit_price'] ?? null);

        // Store only normalised string values.
        $normalisedTrack = [
            'name' => $nameInput ?? '',
            'composer' => $composerInput ?? '',
            'genre_id' => $genreInput ?? '',
            'media_type_id' => $mediaTypeInput ?? '',
            'milliseconds' => $millisecondsInput ?? '',
            'bytes' => $bytesInput ?? '',
            'unit_price' => $unitPriceInput ?? ''
        ];

        $normalisedTracks[] = $normalisedTrack;

        // Track name.
        if ($nameInput === null || !isRequired($nameInput)) {

            $errors[] = "Track {$trackNumber}: Name is required.";

        } elseif (!isWithinMaxLength($nameInput, 123)) {

            $errors[] = "Track {$trackNumber}: Name cannot exceed 123 characters.";

        }

        // Composer.
        if ($composerInput === null) {

            $errors[] = "Track {$trackNumber}: Composer contains invalid data.";

        } elseif (!isWithinMaxLength($composerInput, 188)) {

            $errors[] = "Track {$trackNumber}: Composer cannot exceed 188 characters.";

        }

        // Genre.
        if (
            $genreInput === null ||
            !isValidSelection($genreInput, $validGenreIds)
        ) {

            $errors[] = "Track {$trackNumber}: Please select a valid genre.";

        }

        // Media type.
        if (
            $mediaTypeInput === null ||
            !isValidSelection($mediaTypeInput, $validMediaTypeIds)
        ) {

            $errors[] = "Track {$trackNumber}: Please select a valid media type.";

        }

        // Duration.
        if (
            $millisecondsInput === null ||
            !isPositiveInteger($millisecondsInput) ||
            (int) $millisecondsInput > 2147483647
        ) {

            $errors[] = "Track {$trackNumber}: Enter a valid duration in milliseconds.";

        }

        // File size is optional.
        if (
            $bytesInput === null ||
            (
                $bytesInput !== '' &&
                (
                    !isPositiveInteger($bytesInput) ||
                    (float) $bytesInput > PHP_INT_MAX
                )
            )
        ) {

            $errors[] = "Track {$trackNumber}: Enter a valid file size in bytes.";

        }

        // Unit price.
        if (
            $unitPriceInput === null ||
            !isValidPrice($unitPriceInput)
        ) {

            $errors[] = "Track {$trackNumber}: Enter a valid price between £0.00 and £9.99.";

        }
    }
}

// Use normalised tracks from this point onwards.
$tracks = $normalisedTracks;

// --------------------------------------------------
// 4. Validation failed: refill the form
// --------------------------------------------------

$oldInput = [
    'title' => $title,
    'artist_mode' => $artistMode,
    'artist_id' => $artistId,
    'new_artist_name' => $newArtistName,
    'tracks' => flash_clean_tracks($tracks, [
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

    // Create a new artist if requested.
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

    // Create the album.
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

    // Insert all submitted tracks.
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

                    'name' => $track['name'],

                    'album_id' => $albumId,

                    'media_type_id' => (int) $track['media_type_id'],

                    'genre_id' => (int) $track['genre_id'],

                    'composer' => $track['composer'] !== ''
                        ? $track['composer']
                        : null,

                    'milliseconds' => (int) $track['milliseconds'],

                    'bytes' => $track['bytes'] !== ''
                        ? (int) $track['bytes']
                        : null,

                    'unit_price' => $track['unit_price']
                ]);

                return $nextId;
            }
        );
    }

    // All database operations succeeded.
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

    // Roll back incomplete database operations.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Album creation failed: ' . $e->getMessage());

    // Return to the form with the submitted values.
    flash_errors(
        ['Unable to create the album. Please check the submitted information and try again.'],
        $oldInput
    );

    redirect('albums/create.php');
    exit;
}
