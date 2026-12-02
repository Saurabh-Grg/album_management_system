<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('tracks.delete');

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
        'tracks/index.php',
        'Back to Tracks'
    );
}

requireValidCsrfToken();

$trackId = $_POST['track_id'] ?? null;

if (!isPositiveInteger($trackId)) {
    render_error_page(
        400,
        'Invalid Track',
        'The submitted track ID is invalid.',
        'tracks/index.php',
        'Back to Tracks'
    );
}

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    // Retrieve and lock the track.
    $trackQuery = $pdo->prepare("
        SELECT TrackId, Name
        FROM tracks
        WHERE TrackId = :track_id
        FOR UPDATE
    ");

    $trackQuery->execute([
        'track_id' => $trackId
    ]);

    $track = $trackQuery->fetch();

    if (!$track) {
        $pdo->rollBack();
        flash_add('danger', 'The track could not be found and was not deleted.');
        redirect('tracks/index.php');
    }

    // Check invoice history.
    $invoiceQuery = $pdo->prepare("
        SELECT COUNT(*)
        FROM invoice_items
        WHERE TrackId = :track_id
    ");

    $invoiceQuery->execute([
        'track_id' => $trackId
    ]);

    $invoiceCount = (int) $invoiceQuery->fetchColumn();

    if ($invoiceCount > 0) {

        $pdo->rollBack();
        flash_add(
            'warning',
            'This track cannot be deleted because it has ' . $invoiceCount .
            ' invoice record(s). Purchase history must be preserved.'
        );
        redirect('tracks/view.php?id=' . (int) $trackId);
    }

    // Remove playlist references first.
    $playlistQuery = $pdo->prepare("
        DELETE FROM playlist_track
        WHERE TrackId = :track_id
    ");

    $playlistQuery->execute([
        'track_id' => $trackId
    ]);

    // Delete the track.
    $deleteQuery = $pdo->prepare("
        DELETE FROM tracks
        WHERE TrackId = :track_id
    ");

    $deleteQuery->execute([
        'track_id' => $trackId
    ]);

    $pdo->commit();

    logActivity(
        'delete',
        'Deleted track: ' . $track['Name'] . ' (ID: ' . $trackId . ')',
        'track',
        $trackId
    );

    flash_add('success', 'Track deleted successfully.');
    redirect('tracks/index.php');

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Track deletion error: ' . $e->getMessage());

    flash_add('danger', 'Unable to delete the track at this time. Please try again.');
    redirect('tracks/index.php');
}
