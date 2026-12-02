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
    render_error_page(405, 'Method Not Allowed', 'This page can only be reached by submitting the playlist form.', 'playlists/index.php', 'Back to Playlists');
}
requireValidCsrfToken();

$playlistId = $_POST['playlist_id'] ?? '';
if (!isPositiveInteger($playlistId)) {
    render_error_page(400, 'Invalid Playlist', 'The submitted playlist ID is not valid.', 'playlists/index.php', 'Back to Playlists');
}
$playlistId = (int) $playlistId;

$pdo = getPDO();
$submittedName = $_POST['name'] ?? '';
$name = is_scalar($submittedName) ? trim((string) $submittedName) : '';
$rawTrackIds = $_POST['track_ids'] ?? '';
$decodedTrackIds = is_string($rawTrackIds) ? json_decode($rawTrackIds, true) : null;
$errors = [];
$trackIds = [];

if (!isRequired($name)) {
    $errors[] = 'Playlist name is required.';
} elseif (!isWithinMaxLength($name, 26)) {
    $errors[] = 'Playlist name cannot exceed 26 characters.';
}

if (!is_array($decodedTrackIds) || count($decodedTrackIds) > 10000) {
    $errors[] = 'The selected track list is invalid. Please review your selections.';
} else {
    foreach ($decodedTrackIds as $trackId) {
        if (!isPositiveInteger($trackId)) {
            $errors[] = 'One or more selected tracks are invalid.';
            break;
        }
        $trackIds[(int) $trackId] = (int) $trackId;
    }
    $trackIds = array_values($trackIds);
}

try {
    $playlistCheck = $pdo->prepare('SELECT PlaylistId FROM playlists WHERE PlaylistId = :playlist_id');
    $playlistCheck->execute(['playlist_id' => $playlistId]);
    if (!$playlistCheck->fetchColumn()) {
        render_error_page(404, 'Playlist Not Found', 'The requested playlist could not be found.', 'playlists/index.php', 'Back to Playlists');
    }
} catch (PDOException $exception) {
    error_log('Playlist update validation error: ' . $exception->getMessage());
    render_error_page(500, 'Something Went Wrong', 'Unable to retrieve playlist information. Please try again later.', 'playlists/index.php', 'Back to Playlists');
}

if (!$errors && $trackIds) {
    $placeholders = implode(',', array_fill(0, count($trackIds), '?'));
    $trackCheck = $pdo->prepare("SELECT TrackId FROM tracks WHERE TrackId IN ($placeholders)");
    $trackCheck->execute($trackIds);
    $validTrackIds = array_map('intval', $trackCheck->fetchAll(PDO::FETCH_COLUMN));
    if (count($validTrackIds) !== count($trackIds)) {
        $errors[] = 'One or more selected tracks no longer exist. Refresh the form and try again.';
    } else {
        $trackIds = $validTrackIds;
    }
}

$oldInput = ['name' => $name, 'track_ids' => $trackIds];
$editUrl = 'playlists/edit.php?id=' . $playlistId;
if ($errors) {
    flash_errors($errors, $oldInput);
    redirect($editUrl);
}

try {
    $pdo->beginTransaction();
    $playlistLock = $pdo->prepare(
        'SELECT PlaylistId, Name FROM playlists WHERE PlaylistId = :playlist_id FOR UPDATE'
    );
    $playlistLock->execute(['playlist_id' => $playlistId]);
    $playlist = $playlistLock->fetch();
    if (!$playlist) {
        $pdo->rollBack();
        render_error_page(404, 'Playlist Not Found', 'The requested playlist could not be found.', 'playlists/index.php', 'Back to Playlists');
    }

    if ($trackIds) {
        $placeholders = implode(',', array_fill(0, count($trackIds), '?'));
        $trackLock = $pdo->prepare("SELECT TrackId FROM tracks WHERE TrackId IN ($placeholders) FOR UPDATE");
        $trackLock->execute($trackIds);
        $lockedIds = array_map('intval', $trackLock->fetchAll(PDO::FETCH_COLUMN));
        if (count($lockedIds) !== count($trackIds)) {
            throw new RuntimeException('One or more selected tracks no longer exist.');
        }
    }

    $updatePlaylist = $pdo->prepare(
        'UPDATE playlists SET Name = :name WHERE PlaylistId = :playlist_id'
    );
    $updatePlaylist->execute(['name' => $name, 'playlist_id' => $playlistId]);

    $deleteMembership = $pdo->prepare(
        'DELETE FROM playlist_track WHERE PlaylistId = :playlist_id'
    );
    $deleteMembership->execute(['playlist_id' => $playlistId]);

    if ($trackIds) {
        $insertMembership = $pdo->prepare(
            'INSERT INTO playlist_track (PlaylistId, TrackId) VALUES (:playlist_id, :track_id)'
        );
        foreach ($trackIds as $trackId) {
            $insertMembership->execute(['playlist_id' => $playlistId, 'track_id' => $trackId]);
        }
    }

    $pdo->commit();
    logActivity('update', 'Updated playlist: ' . $playlist['Name'] . ' to ' . $name . ' (ID: ' . $playlistId . ')', 'playlist', $playlistId);
    flash_add('success', 'Playlist "' . $name . '" was updated successfully.');
    redirect('playlists/view.php?id=' . $playlistId);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Playlist update failed: ' . $exception->getMessage());

    $message = 'Unable to update the playlist. Please try again later.';
    if ($exception instanceof PDOException) {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        if ($driverCode === 1062) {
            $message = 'The database rejected a duplicate playlist or track-membership record. Please review the request and try again.';
        } elseif (in_array($driverCode, [1451, 1452], true)) {
            $message = 'A selected track could not be added because it no longer exists. Refresh the form and try again.';
        }
    } elseif (str_contains($exception->getMessage(), 'selected tracks no longer exist')) {
        $message = 'One or more selected tracks no longer exist. Refresh the form and try again.';
    }
    flash_errors([$message], $oldInput);
    redirect($editUrl);
}
