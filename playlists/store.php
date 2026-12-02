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
if ($errors) {
    flash_errors($errors, $oldInput);
    redirect('playlists/create.php');
}

try {
    $pdo->beginTransaction();
    $playlistId = withNextId(
        $pdo,
        'playlists',
        function ($nextId) use ($pdo, $name, $trackIds) {
            if ($nextId < 1 || $nextId > 127) {
                throw new RuntimeException('No playlist IDs remain in the database.');
            }

            if ($trackIds) {
                $placeholders = implode(',', array_fill(0, count($trackIds), '?'));
                $trackLock = $pdo->prepare(
                    "SELECT TrackId FROM tracks WHERE TrackId IN ($placeholders) FOR UPDATE"
                );
                $trackLock->execute($trackIds);
                if (count($trackLock->fetchAll(PDO::FETCH_COLUMN)) !== count($trackIds)) {
                    throw new RuntimeException('A selected track no longer exists.');
                }
            }

            $insertPlaylist = $pdo->prepare(
                'INSERT INTO playlists (PlaylistId, Name) VALUES (:playlist_id, :name)'
            );
            $insertPlaylist->execute(['playlist_id' => $nextId, 'name' => $name]);

            if ($trackIds) {
                $insertMembership = $pdo->prepare(
                    'INSERT INTO playlist_track (PlaylistId, TrackId) VALUES (:playlist_id, :track_id)'
                );
                foreach ($trackIds as $trackId) {
                    $insertMembership->execute(['playlist_id' => $nextId, 'track_id' => $trackId]);
                }
            }

            $pdo->commit();
            return $nextId;
        }
    );
    logActivity('create', 'Created playlist: ' . $name . ' (ID: ' . $playlistId . ')', 'playlist', $playlistId);
    flash_add('success', 'Playlist "' . $name . '" was created successfully.');
    redirect('playlists/view.php?id=' . $playlistId);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Playlist creation failed: ' . $exception->getMessage());

    $message = 'Unable to create the playlist. Please check the submitted information and try again.';
    if ($exception instanceof PDOException) {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        if ($driverCode === 1062) {
            $message = 'The database rejected a duplicate playlist or track-membership record. Please review the request and try again.';
        } elseif (in_array($driverCode, [1451, 1452], true)) {
            $message = 'A selected track could not be added because it no longer exists. Refresh the form and try again.';
        }
    } elseif (str_contains($exception->getMessage(), 'No playlist IDs remain')) {
        $message = 'No more playlist IDs are available in the database.';
    } elseif (str_contains($exception->getMessage(), 'selected track no longer exists')) {
        $message = 'A selected track no longer exists. Refresh the form and try again.';
    }
    flash_errors([$message], $oldInput);
    redirect('playlists/create.php');
}
