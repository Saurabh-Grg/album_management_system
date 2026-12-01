<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
requireRole('admin');

if (!isPostRequest()) {
    render_error_page(405, 'Method Not Allowed', 'Genres can only be deleted by submitting the genre form.', 'genres/index.php', 'Back to Genres');
}
requireValidCsrfToken();

$id = $_POST['genre_id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Genre', 'The submitted genre ID is not valid.', 'genres/index.php', 'Back to Genres');
}
$id = (int) $id;
$pdo = getPDO();
$genre = null;
$failureMessage = null;
$isInUse = false;

try {
    $pdo->beginTransaction();
    $current = $pdo->prepare(
        'SELECT GenreId, Name FROM genres WHERE GenreId = :id FOR UPDATE'
    );
    $current->execute(['id' => $id]);
    $genre = $current->fetch();
    if (!$genre) {
        $pdo->rollBack();
        render_error_page(404, 'Genre Not Found', 'The requested genre could not be found.', 'genres/index.php', 'Back to Genres');
    }

    $references = $pdo->prepare(
        'SELECT TrackId FROM tracks WHERE GenreId = :id FOR UPDATE'
    );
    $references->execute(['id' => $id]);
    $isInUse = $references->fetchColumn() !== false;
    if ($isInUse) {
        $pdo->rollBack();
    } else {
        $delete = $pdo->prepare('DELETE FROM genres WHERE GenreId = :id');
        $delete->execute(['id' => $id]);
        $pdo->commit();
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Genre deletion failed: ' . $e->getMessage());
    $failureMessage = 'Unable to delete the genre. Please try again later.';
}

if ($isInUse) {
    flash_add('danger', 'This genre cannot be deleted because one or more tracks use it.');
    redirect('genres/view.php?id=' . $id);
}
if ($failureMessage !== null) {
    flash_add('danger', $failureMessage);
    redirect('genres/view.php?id=' . $id);
}

logActivity('delete', 'Deleted genre: ' . $genre['Name'] . ' (ID: ' . $id . ')', 'genre', $id);
flash_add('success', 'Genre "' . $genre['Name'] . '" was deleted.');
redirect('genres/index.php');
