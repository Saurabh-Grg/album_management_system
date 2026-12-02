<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('albums.delete');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';

// Only accept POST requests.
if (!isPostRequest()) {
    render_error_page(405, 'Method Not Allowed', 'Albums can only be deleted from the album details page.');
}

// Verify the CSRF token.
requireValidCsrfToken();

// Retrieve and validate the album ID.
$albumId = $_POST['album_id'] ?? '';

if (!isPositiveInteger($albumId)) {
    render_error_page(400, 'Invalid Album', 'The album ID that was submitted is not valid.');
}

$pdo = getPDO();

try {

    // Start a transaction.
    $pdo->beginTransaction();

    // Check that the album exists and lock its row.
    // Retrieve the ArtistId as well so we can check for an orphan artist later.
    $albumQuery = $pdo->prepare(
        'SELECT AlbumId, Title, ArtistId
         FROM albums
         WHERE AlbumId = :album_id
         FOR UPDATE'
    );

    $albumQuery->execute([
        'album_id' => $albumId
    ]);

    $album = $albumQuery->fetch();

    if (!$album) {
        $pdo->rollBack();

        render_error_page(404, 'Album Not Found', 'The requested album could not be found.');
    }

    // Store the artist ID before deleting the album.
    $artistId = (int) $album['ArtistId'];

    // Lock the tracks belonging to this album.
    $trackQuery = $pdo->prepare(
        'SELECT TrackId
         FROM tracks
         WHERE AlbumId = :album_id
         FOR UPDATE'
    );

    $trackQuery->execute([
        'album_id' => $albumId
    ]);

    // Check whether any track has invoice history.
    $invoiceQuery = $pdo->prepare(
        'SELECT COUNT(*)
         FROM invoice_items
         INNER JOIN tracks
             ON invoice_items.TrackId = tracks.TrackId
         WHERE tracks.AlbumId = :album_id'
    );

    $invoiceQuery->execute([
        'album_id' => $albumId
    ]);

    $invoiceCount = (int) $invoiceQuery->fetchColumn();

    if ($invoiceCount > 0) {

        $pdo->rollBack();

        // Explain the problem on the album page instead of a blank error.
        flash_add(
            'danger',
            'This album cannot be deleted because one or more of its tracks are '
            . 'referenced in invoice history. Purchase records must be preserved.'
        );

        redirect('albums/view.php?id=' . (int) $albumId);
        exit;
    }

    // Remove playlist references to the album's tracks.
    $playlistDelete = $pdo->prepare(
        'DELETE playlist_track
         FROM playlist_track
         INNER JOIN tracks
             ON playlist_track.TrackId = tracks.TrackId
         WHERE tracks.AlbumId = :album_id'
    );

    $playlistDelete->execute([
        'album_id' => $albumId
    ]);

    // Delete the tracks belonging to the album.
    $trackDelete = $pdo->prepare(
        'DELETE FROM tracks
         WHERE AlbumId = :album_id'
    );

    $trackDelete->execute([
        'album_id' => $albumId
    ]);

    // Delete the album.
    $albumDelete = $pdo->prepare(
        'DELETE FROM albums
         WHERE AlbumId = :album_id'
    );

    $albumDelete->execute([
        'album_id' => $albumId
    ]);

    // Delete the artist only if they have no remaining albums.
    $artistDelete = $pdo->prepare(
        'DELETE FROM artists
         WHERE ArtistId = :artist_id
         AND NOT EXISTS (
             SELECT 1
             FROM albums
             WHERE ArtistId = :remaining_album_artist_id
         )'
    );

    $artistDelete->execute([
        'artist_id' => $artistId,
        'remaining_album_artist_id' => $artistId
    ]);

    // Commit all deletion operations.
    $pdo->commit();

    // Record album deletion.
    logActivity(
        'delete',
        'Deleted album: ' . $album['Title'] . ' (ID: ' . $albumId . ')',
        'album',
        $albumId
    );

    flash_add('success', 'Album "' . $album['Title'] . '" and its tracks were deleted.');

    // Return to the album list.
    redirect('albums/index.php');
    exit;

} catch (Throwable $e) {

    // Roll back if an operation fails.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Album deletion failed: ' . $e->getMessage());

    flash_add('danger', 'Unable to delete the album. Please try again later.');

    redirect('albums/view.php?id=' . (int) $albumId);
    exit;
}
