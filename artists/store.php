<?php

require_once __DIR__ . '/../includes/permissions.php';
requirePermission('artists.create');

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

$submittedName = $_POST['name'] ?? '';
$name = is_scalar($submittedName) ? trim((string) $submittedName) : '';
$errors = [];

if (!isRequired($name)) {
    $errors[] = 'Artist name is required.';
} elseif (!isWithinMaxLength($name, 85)) {
    $errors[] = 'Artist name must not exceed 85 characters.';
}

if ($errors !== []) {
    flash_errors($errors, ['name' => $name]);
    redirect('artists/create.php');
}

try {
    $pdo = getPDO();

    $newArtistId = withNextId(
        $pdo,
        'artists',
        function ($nextId) use ($pdo, $name) {
            if ($nextId > 32767) {
                throw new RuntimeException(
                    'The maximum available Artist ID has been reached.'
                );
            }

            $query = $pdo->prepare("
                INSERT INTO artists (ArtistId, Name)
                VALUES (:artist_id, :name)
            ");

            $query->execute([
                'artist_id' => $nextId,
                'name' => $name
            ]);

            return $nextId;
        }
    );

    logActivity(
        'create',
        'Created artist: ' . $name . ' (ID: ' . $newArtistId . ')',
        'artist',
        $newArtistId
    );

    flash_add('success', 'Artist created successfully.');
    redirect('artists/view.php?id=' . $newArtistId);
} catch (Throwable $e) {
    error_log('Artist creation error: ' . $e->getMessage());

    $message = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Unable to create the artist at this time. Please try again.';

    flash_errors([$message], ['name' => $name]);
    redirect('artists/create.php');
}
