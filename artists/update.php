<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('artists.update');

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
        'This page can only be reached by submitting the artist form.',
        'artists/index.php',
        'Back to Artists'
    );
}

requireValidCsrfToken();

$artistId = $_POST['artist_id'] ?? null;
$submittedName = $_POST['name'] ?? '';
$name = is_scalar($submittedName) ? trim((string) $submittedName) : '';

if (!isPositiveInteger($artistId)) {
    render_error_page(
        400,
        'Invalid Artist',
        'The submitted artist ID is invalid.',
        'artists/index.php',
        'Back to Artists'
    );
}

$errors = [];

if (!isRequired($name)) {
    $errors[] = 'Artist name is required.';
} elseif (!isWithinMaxLength($name, 85)) {
    $errors[] = 'Artist name must not exceed 85 characters.';
}

if ($errors !== []) {
    flash_errors($errors, ['name' => $name]);
    redirect('artists/edit.php?id=' . (int) $artistId);
}

try {
    $pdo = getPDO();
    $checkQuery = $pdo->prepare("
        SELECT ArtistId, Name
        FROM artists
        WHERE ArtistId = :artist_id
    ");
    $checkQuery->execute(['artist_id' => $artistId]);
    $existingArtist = $checkQuery->fetch();

    if (!$existingArtist) {
        render_error_page(
            404,
            'Artist Not Found',
            'The artist could not be found and was not updated.',
            'artists/index.php',
            'Back to Artists'
        );
    }

    $updateQuery = $pdo->prepare("
        UPDATE artists
        SET Name = :name
        WHERE ArtistId = :artist_id
    ");
    $updateQuery->execute([
        'name' => $name,
        'artist_id' => $artistId
    ]);

    if ($existingArtist['Name'] !== $name) {
        logActivity(
            'update',
            'Updated artist: ' . $existingArtist['Name'] .
            ' to ' . $name .
            ' (ID: ' . $artistId . ')',
            'artist',
            (int) $artistId
        );
        flash_add('success', 'Artist updated successfully.');
    } else {
        flash_add('info', 'No changes were made to this artist.');
    }

    redirect('artists/view.php?id=' . (int) $artistId);
} catch (Throwable $e) {
    error_log('Artist update error: ' . $e->getMessage());
    flash_errors(
        ['Unable to update the artist at this time. Please try again.'],
        ['name' => $name]
    );
    redirect('artists/edit.php?id=' . (int) $artistId);
}
