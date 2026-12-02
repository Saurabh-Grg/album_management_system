<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('tracks.create');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';

if (!isPostRequest()) {
    render_error_page(
        405,
        'Method Not Allowed',
        'This page can only be reached by submitting the track form.',
        'tracks/index.php',
        'Back to Tracks'
    );
}

requireValidCsrfToken();

$postString = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_scalar($value) ? trim((string) $value) : '';
};

$name = $postString('name');
$albumId = $postString('album_id');
$mediaTypeId = $postString('media_type_id');
$genreId = $postString('genre_id');
$composer = $postString('composer');
$milliseconds = $postString('milliseconds');
$bytes = $postString('bytes');
$unitPrice = $postString('unit_price');

$oldInput = [
    'name' => $name,
    'album_id' => $albumId,
    'media_type_id' => $mediaTypeId,
    'genre_id' => $genreId,
    'composer' => $composer,
    'milliseconds' => $milliseconds,
    'bytes' => $bytes,
    'unit_price' => $unitPrice
];

// Validate track name.
$errors = [];

if (!isRequired($name)) {
    $errors[] = 'Track name is required.';
} elseif (!isWithinMaxLength($name, 123)) {
    $errors[] = 'Track name must not exceed 123 characters.';
}

if (!isPositiveInteger($albumId)) {
    $errors[] = 'Please select a valid album.';
}

if (!isPositiveInteger($mediaTypeId)) {
    $errors[] = 'Please select a valid media type.';
}

if ($genreId !== '' && !isPositiveInteger($genreId)) {
    $errors[] = 'Invalid genre selection.';
}

if (!isWithinMaxLength($composer, 188)) {
    $errors[] = 'Composer must not exceed 188 characters.';
}

if (
    !isPositiveInteger($milliseconds) ||
    filter_var($milliseconds, FILTER_VALIDATE_INT) === false ||
    (int) $milliseconds > 2147483647
) {
    $errors[] = 'Enter a valid positive duration.';
}

if ($bytes !== '') {

    if (
        !ctype_digit((string) $bytes) ||
        filter_var($bytes, FILTER_VALIDATE_INT) === false
    ) {
        $errors[] = 'Enter a valid whole number for file size.';
    }
}

if (!isValidPrice($unitPrice)) {
    $errors[] = 'Enter a valid price between £0.00 and £9.99.';
}

if ($errors !== []) {
    flash_errors($errors, $oldInput);
    redirect('tracks/create.php');
}

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    // Verify that the selected album exists.
    $albumQuery = $pdo->prepare("
        SELECT AlbumId
        FROM albums
        WHERE AlbumId = :album_id
    ");

    $albumQuery->execute([
        'album_id' => $albumId
    ]);

    if (!$albumQuery->fetch()) {
        throw new RuntimeException('The selected album does not exist.');
    }

    // Verify that the selected media type exists.
    $mediaQuery = $pdo->prepare("
        SELECT MediaTypeId
        FROM media_types
        WHERE MediaTypeId = :media_type_id
    ");

    $mediaQuery->execute([
        'media_type_id' => $mediaTypeId
    ]);

    if (!$mediaQuery->fetch()) {
        throw new RuntimeException('The selected media type does not exist.');
    }

    // Verify the genre if one was selected.
    if ($genreId !== '') {

        $genreQuery = $pdo->prepare("
            SELECT GenreId
            FROM genres
            WHERE GenreId = :genre_id
        ");

        $genreQuery->execute([
            'genre_id' => $genreId
        ]);

        if (!$genreQuery->fetch()) {
            throw new RuntimeException('The selected genre does not exist.');
        }
    }

    // Generate a new Track ID and insert the track.
    $newTrackId = withNextId(
        $pdo,
        'tracks',
        function ($trackId) use (
            $pdo,
            $name,
            $albumId,
            $mediaTypeId,
            $genreId,
            $composer,
            $milliseconds,
            $bytes,
            $unitPrice
        ) {

            $insertQuery = $pdo->prepare("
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
                ) VALUES (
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
            ");

            $insertQuery->execute([
                'track_id' => $trackId,
                'name' => $name,
                'album_id' => $albumId,
                'media_type_id' => $mediaTypeId,
                'genre_id' => $genreId === '' ? null : $genreId,
                'composer' => $composer === '' ? null : $composer,
                'milliseconds' => $milliseconds,
                'bytes' => $bytes === '' ? null : $bytes,
                'unit_price' => $unitPrice
            ]);

            return $trackId;
        }
    );

    $pdo->commit();

    logActivity(
        'create',
        'Created track: ' . $name . ' (ID: ' . $newTrackId . ')',
        'track',
        $newTrackId
    );

    flash_add('success', 'Track created successfully.');
    redirect('tracks/view.php?id=' . $newTrackId);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e instanceof PDOException) {
        error_log('Track creation database error: ' . $e->getMessage());
    } else {
        error_log('Track creation error: ' . $e->getMessage());
    }

    $message = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Unable to create the track. Please check the submitted information and try again.';

    flash_errors([$message], $oldInput);
    redirect('tracks/create.php');
}
