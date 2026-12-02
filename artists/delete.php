<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('artists.delete');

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
        'This page can only be reached by submitting the delete form.',
        'artists/index.php',
        'Back to Artists'
    );
}

requireValidCsrfToken();

$artistId = $_POST['artist_id'] ?? null;

if (!isPositiveInteger($artistId)) {
    render_error_page(
        400,
        'Invalid Artist',
        'The submitted artist ID is invalid.',
        'artists/index.php',
        'Back to Artists'
    );
}

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    $artistQuery = $pdo->prepare("
        SELECT ArtistId, Name
        FROM artists
        WHERE ArtistId = :artist_id
        FOR UPDATE
    ");
    $artistQuery->execute(['artist_id' => $artistId]);
    $artist = $artistQuery->fetch();

    if (!$artist) {
        $pdo->rollBack();
        flash_add('danger', 'The artist could not be found and was not deleted.');
        redirect('artists/index.php');
    }

    $albumQuery = $pdo->prepare("
        SELECT COUNT(*)
        FROM albums
        WHERE ArtistId = :artist_id
    ");
    $albumQuery->execute(['artist_id' => $artistId]);
    $totalAlbums = (int) $albumQuery->fetchColumn();

    if ($totalAlbums > 0) {
        $pdo->rollBack();
        flash_add(
            'warning',
            'This artist cannot be deleted because ' . $totalAlbums .
            ' album(s) are associated with it. Reassign or remove those albums first.'
        );
        redirect('artists/view.php?id=' . (int) $artistId);
    }

    $deleteQuery = $pdo->prepare("
        DELETE FROM artists
        WHERE ArtistId = :artist_id
    ");
    $deleteQuery->execute(['artist_id' => $artistId]);

    $pdo->commit();

    logActivity(
        'delete',
        'Deleted artist: ' . $artist['Name'] . ' (ID: ' . $artistId . ')',
        'artist',
        (int) $artistId
    );

    flash_add('success', 'Artist deleted successfully.');
    redirect('artists/index.php');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Artist deletion error: ' . $e->getMessage());
    flash_add('danger', 'Unable to delete the artist at this time. Please try again.');
    redirect('artists/index.php');
}
