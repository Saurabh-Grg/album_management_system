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
    render_error_page(405, 'Method Not Allowed', 'Media types can only be created by submitting the media type form.', 'media-types/index.php', 'Back to Media Types');
}
requireValidCsrfToken();

$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
$errors = [];
if (!isRequired($name)) {
    $errors[] = 'Media type name is required.';
} elseif (!isWithinMaxLength($name, 27)) {
    $errors[] = 'Media type name cannot exceed 27 characters.';
}

if ($errors) {
    flash_errors($errors, ['name' => $name]);
    redirect('media-types/create.php');
}

$pdo = getPDO();
$newId = null;
$failureMessage = null;

try {
    $pdo->beginTransaction();

    $newId = withNextId(
        $pdo,
        'media_types',
        function ($nextId) use ($pdo, $name) {
            $duplicate = $pdo->prepare('SELECT COUNT(*) FROM media_types WHERE Name = :name');
            $duplicate->execute(['name' => $name]);
            if ((int) $duplicate->fetchColumn() > 0) {
                throw new DomainException('A media type with this name already exists.');
            }
            if ($nextId > 127) {
                throw new DomainException('No media type IDs are available in the current database schema.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO media_types (MediaTypeId, Name) VALUES (:id, :name)'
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
    error_log('Media type creation failed: ' . $e->getMessage());
    $failureMessage = $e instanceof DomainException
        ? $e->getMessage()
        : 'Unable to create the media type. Please try again later.';
}

if ($failureMessage !== null) {
    flash_errors([$failureMessage], ['name' => $name]);
    redirect('media-types/create.php');
}

logActivity('create', 'Created media type: ' . $name . ' (ID: ' . $newId . ')', 'media_type', $newId);
flash_add('success', 'Media type "' . $name . '" was created successfully.');
redirect('media-types/view.php?id=' . $newId);
