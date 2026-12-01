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
    render_error_page(405, 'Method Not Allowed', 'Genres can only be created by submitting the genre form.', 'genres/index.php', 'Back to Genres');
}
requireValidCsrfToken();

$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
$errors = [];
if (!isRequired($name)) {
    $errors[] = 'Genre name is required.';
} elseif (!isWithinMaxLength($name, 18)) {
    $errors[] = 'Genre name cannot exceed 18 characters.';
}

if ($errors) {
    flash_errors($errors, ['name' => $name]);
    redirect('genres/create.php');
}

$pdo = getPDO();
$newId = null;
$failureMessage = null;

try {
    $pdo->beginTransaction();

    $newId = withNextId(
        $pdo,
        'genres',
        function ($nextId) use ($pdo, $name) {
            $duplicate = $pdo->prepare('SELECT COUNT(*) FROM genres WHERE Name = :name');
            $duplicate->execute(['name' => $name]);
            if ((int) $duplicate->fetchColumn() > 0) {
                throw new DomainException('A genre with this name already exists.');
            }
            if ($nextId > 127) {
                throw new DomainException('No genre IDs are available in the current database schema.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO genres (GenreId, Name) VALUES (:id, :name)'
            );
            $insert->execute(['id' => $nextId, 'name' => $name]);
            return $nextId;
        }
    );
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Genre creation failed: ' . $e->getMessage());
    $failureMessage = $e instanceof DomainException
        ? $e->getMessage()
        : 'Unable to create the genre. Please try again later.';
}

if ($failureMessage !== null) {
    flash_errors([$failureMessage], ['name' => $name]);
    redirect('genres/create.php');
}

logActivity('create', 'Created genre: ' . $name . ' (ID: ' . $newId . ')', 'genre', $newId);
flash_add('success', 'Genre "' . $name . '" was created successfully.');
redirect('genres/view.php?id=' . $newId);
