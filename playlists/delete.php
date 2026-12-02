<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');
if (!isPostRequest()) {
    render_error_page(405, 'Method Not Allowed', 'Playlists can only be deleted from the playlist details page.', 'playlists/index.php', 'Back to Playlists');
}
requireValidCsrfToken();

$playlistId = $_POST['playlist_id'] ?? '';
if (!isPositiveInteger($playlistId)) {
    render_error_page(400, 'Invalid Playlist', 'The submitted playlist ID is not valid.', 'playlists/index.php', 'Back to Playlists');
}
$playlistId = (int) $playlistId;
$pdo = getPDO();

try {
    $pdo->beginTransaction();

    $playlistQuery = $pdo->prepare(
        'SELECT PlaylistId, Name FROM playlists WHERE PlaylistId = :playlist_id FOR UPDATE'
    );
    $playlistQuery->execute(['playlist_id' => $playlistId]);
    $playlist = $playlistQuery->fetch();
    if (!$playlist) {
        $pdo->rollBack();
        render_error_page(404, 'Playlist Not Found', 'The requested playlist could not be found.', 'playlists/index.php', 'Back to Playlists');
    }

    $membershipDelete = $pdo->prepare(
        'DELETE FROM playlist_track WHERE PlaylistId = :playlist_id'
    );
    $membershipDelete->execute(['playlist_id' => $playlistId]);

    $playlistDelete = $pdo->prepare(
        'DELETE FROM playlists WHERE PlaylistId = :playlist_id'
    );
    $playlistDelete->execute(['playlist_id' => $playlistId]);

    $pdo->commit();
    logActivity('delete', 'Deleted playlist: ' . $playlist['Name'] . ' (ID: ' . $playlistId . ')', 'playlist', $playlistId);
    flash_add('success', 'Playlist "' . $playlist['Name'] . '" was deleted. Its tracks remain in the catalogue.');
    redirect('playlists/index.php');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Playlist deletion failed: ' . $exception->getMessage());

    $message = 'Unable to delete the playlist. Please try again later.';
    if ($exception instanceof PDOException) {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        if ($driverCode === 1451) {
            $message = 'The playlist is still referenced by related data and cannot be deleted.';
        } elseif ($driverCode === 1062) {
            $message = 'The database rejected a duplicate playlist record.';
        }
    }
    flash_add('danger', $message);
    redirect('playlists/view.php?id=' . $playlistId);
}
