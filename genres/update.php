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
    render_error_page(405, 'Method Not Allowed', 'Genres can only be updated by submitting the edit form.', 'genres/index.php', 'Back to Genres');
}
requireValidCsrfToken();

$id = $_POST['genre_id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Genre', 'The submitted genre ID is not valid.', 'genres/index.php', 'Back to Genres');
}
$id = (int) $id;
$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
$errors = [];
if (!isRequired($name)) {
    $errors[] = 'Genre name is required.';
} elseif (!isWithinMaxLength($name, 18)) {
    $errors[] = 'Genre name cannot exceed 18 characters.';
}

if ($errors) {
    flash_errors($errors, ['name' => $name]);
    redirect('genres/edit.php?id=' . $id);
}

$pdo = getPDO();
$failureMessage = null;
$oldName = null;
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
    $oldName = (string) $genre['Name'];

    $duplicate = $pdo->prepare(
        'SELECT COUNT(*) FROM genres WHERE Name = :name AND GenreId <> :id'
    );
    $duplicate->execute(['name' => $name, 'id' => $id]);
    if ((int) $duplicate->fetchColumn() > 0) {
        throw new DomainException('A genre with this name already exists.');
    }

    $update = $pdo->prepare(
        'UPDATE genres SET Name = :name WHERE GenreId = :id'
    );
    $update->execute(['name' => $name, 'id' => $id]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Genre update failed: ' . $e->getMessage());
    $failureMessage = $e instanceof DomainException
        ? $e->getMessage()
        : 'Unable to update the genre. Please try again later.';
}

if ($failureMessage !== null) {
    flash_errors([$failureMessage], ['name' => $name]);
    redirect('genres/edit.php?id=' . $id);
}

logActivity('update', 'Updated genre: ' . $oldName . ' to ' . $name . ' (ID: ' . $id . ')', 'genre', $id);
flash_add('success', 'Genre "' . $name . '" was updated successfully.');
redirect('genres/view.php?id=' . $id);
