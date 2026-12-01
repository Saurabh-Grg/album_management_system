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
    render_error_page(405, 'Method Not Allowed', 'Media types can only be deleted by submitting the media type form.', 'media-types/index.php', 'Back to Media Types');
}
requireValidCsrfToken();

$id = $_POST['media_type_id'] ?? '';
if (!isPositiveInteger($id)) {
    render_error_page(400, 'Invalid Media Type', 'The submitted media type ID is not valid.', 'media-types/index.php', 'Back to Media Types');
}
$id = (int) $id;
$pdo = getPDO();
$mediaType = null;
$failureMessage = null;
$isInUse = false;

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

    $references = $pdo->prepare(
        'SELECT TrackId FROM tracks WHERE MediaTypeId = :id FOR UPDATE'
    );
    $references->execute(['id' => $id]);
    $isInUse = $references->fetchColumn() !== false;
    if ($isInUse) {
        $pdo->rollBack();
    } else {
        $delete = $pdo->prepare('DELETE FROM media_types WHERE MediaTypeId = :id');
        $delete->execute(['id' => $id]);
        $pdo->commit();
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Media type deletion failed: ' . $e->getMessage());
    $failureMessage = 'Unable to delete the media type. Please try again later.';
}

if ($isInUse) {
    flash_add('danger', 'This media type cannot be deleted because one or more tracks use it.');
    redirect('media-types/view.php?id=' . $id);
}
if ($failureMessage !== null) {
    flash_add('danger', $failureMessage);
    redirect('media-types/view.php?id=' . $id);
}

logActivity('delete', 'Deleted media type: ' . $mediaType['Name'] . ' (ID: ' . $id . ')', 'media_type', $id);
flash_add('success', 'Media type "' . $mediaType['Name'] . '" was deleted.');
redirect('media-types/index.php');
