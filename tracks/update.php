<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('tracks.update');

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

$trackId = $_POST['track_id'] ?? null;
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

if (!isPositiveInteger($trackId)) {
    render_error_page(
        400,
        'Invalid Track',
        'The submitted track ID is invalid.',
        'tracks/index.php',
        'Back to Tracks'
    );
}

// Validate submitted information.
$errors = [];

if (!isRequired($name)) {
    $errors[] = 'Track name is required.';
} elseif (!isWithinMaxLength($name, 123)) {
    $errors[] = 'Track name must not exceed 123 characters.';
}

if (!isPositiveInteger($albumId)) {
    $errors[] = 'Select a valid album.';
}

if (!isPositiveInteger($mediaTypeId)) {
    $errors[] = 'Select a valid media type.';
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
    redirect('tracks/edit.php?id=' . (int) $trackId);
}

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    // Confirm that the track exists.
    $trackQuery = $pdo->prepare("
        SELECT TrackId, Name, AlbumId, MediaTypeId, GenreId, Composer,
               Milliseconds, Bytes, UnitPrice
        FROM tracks
        WHERE TrackId = :track_id
        FOR UPDATE
    ");

    $trackQuery->execute([
        'track_id' => $trackId
    ]);

    $existingTrack = $trackQuery->fetch();

    if (!$existingTrack) {
        $pdo->rollBack();
        flash_add('danger', 'The track could not be found and was not updated.');
        redirect('tracks/index.php');
    }

    // Confirm that the selected album exists.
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

    // Confirm that the media type exists.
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

    // Confirm the genre if selected.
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

    // Update track information.
    $updateQuery = $pdo->prepare("
        UPDATE tracks
        SET
            Name = :name,
            AlbumId = :album_id,
            MediaTypeId = :media_type_id,
            GenreId = :genre_id,
            Composer = :composer,
            Milliseconds = :milliseconds,
            Bytes = :bytes,
            UnitPrice = :unit_price
        WHERE TrackId = :track_id
    ");

    $updateQuery->execute([
        'name' => $name,
        'album_id' => $albumId,
        'media_type_id' => $mediaTypeId,
        'genre_id' => $genreId === '' ? null : $genreId,
        'composer' => $composer === '' ? null : $composer,
        'milliseconds' => $milliseconds,
        'bytes' => $bytes === '' ? null : $bytes,
        'unit_price' => $unitPrice,
        'track_id' => $trackId
    ]);

    $pdo->commit();

    $trackChanges = [];
    if ($existingTrack['Name'] !== $name) {
        $trackChanges[] = 'name';
    }
    if ((int) $existingTrack['AlbumId'] !== (int) $albumId) {
        $trackChanges[] = 'album';
    }
    if ((int) $existingTrack['MediaTypeId'] !== (int) $mediaTypeId) {
        $trackChanges[] = 'media type';
    }
    if ((string) ($existingTrack['GenreId'] ?? '') !== (string) ($genreId === '' ? null : $genreId)) {
        $trackChanges[] = 'genre';
    }
    if ((string) ($existingTrack['Composer'] ?? '') !== (string) ($composer === '' ? null : $composer)) {
        $trackChanges[] = 'composer';
    }
    if ((string) $existingTrack['Milliseconds'] !== (string) $milliseconds) {
        $trackChanges[] = 'duration';
    }
    if ((string) ($existingTrack['Bytes'] ?? '') !== (string) ($bytes === '' ? null : $bytes)) {
        $trackChanges[] = 'file size';
    }
    if ((string) $existingTrack['UnitPrice'] !== (string) $unitPrice) {
        $trackChanges[] = 'price';
    }

    logActivity(
        'update',
        'Updated track: ' . $name . ' (ID: ' . $trackId .
        '; changed: ' . (!empty($trackChanges) ? implode(', ', $trackChanges) : 'no fields') . ')',
        'track',
        $trackId
    );

    flash_add(
        $trackChanges === [] ? 'info' : 'success',
        $trackChanges === []
            ? 'No changes were made to this track.'
            : 'Track updated successfully.'
    );
    redirect('tracks/view.php?id=' . $trackId);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Track update error: ' . $e->getMessage());

    $message = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Unable to update the track at this time. Please try again.';

    flash_errors([$message], $oldInput);
    redirect('tracks/edit.php?id=' . (int) $trackId);
}
