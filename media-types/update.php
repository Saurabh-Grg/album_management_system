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
    render_error_page(405, 'Method Not Allowed', 'Media types can only be updated by submitting the edit form.', 'media-types/index.php', 'Back to Media Types');
}
requireValidCsrfToken();

$id = $_POST['media_type_id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Media Type', 'The submitted media type ID is not valid.', 'media-types/index.php', 'Back to Media Types');
}
$id = (int) $id;
$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
$errors = [];
if (!isRequired($name)) {
    $errors[] = 'Media type name is required.';
} elseif (!isWithinMaxLength($name, 27)) {
    $errors[] = 'Media type name cannot exceed 27 characters.';
}

if ($errors) {
    flash_errors($errors, ['name' => $name]);
    redirect('media-types/edit.php?id=' . $id);
}

$pdo = getPDO();
$failureMessage = null;
$oldName = null;
try {
    $pdo->beginTransaction();
    $current = $pdo->prepare(
        'SELECT MediaTypeId, Name FROM media_types WHERE MediaTypeId = :id FOR UPDATE'
    );
    $current->execute(['id' => $id]);
    $mediaType = $current->fetch();
    if (!$mediaType) {
        $pdo->rollBack();
        render_error_page(404, 'Media Type Not Found', 'The requested media type could not be found.', 'media-types/index.php', 'Back to Media Types');
    }
    $oldName = (string) $mediaType['Name'];

    $duplicate = $pdo->prepare(
        'SELECT COUNT(*) FROM media_types WHERE Name = :name AND MediaTypeId <> :id'
    );
    $duplicate->execute(['name' => $name, 'id' => $id]);
    if ((int) $duplicate->fetchColumn() > 0) {
        throw new DomainException('A media type with this name already exists.');
    }

    $update = $pdo->prepare(
        'UPDATE media_types SET Name = :name WHERE MediaTypeId = :id'
    );
    $update->execute(['name' => $name, 'id' => $id]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Media type update failed: ' . $e->getMessage());
    $failureMessage = $e instanceof DomainException
        ? $e->getMessage()
        : 'Unable to update the media type. Please try again later.';
}

if ($failureMessage !== null) {
    flash_errors([$failureMessage], ['name' => $name]);
    redirect('media-types/edit.php?id=' . $id);
}

logActivity('update', 'Updated media type: ' . $oldName . ' to ' . $name . ' (ID: ' . $id . ')', 'media_type', $id);
flash_add('success', 'Media type "' . $name . '" was updated successfully.');
redirect('media-types/view.php?id=' . $id);
