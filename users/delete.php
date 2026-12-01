
<?php
/**
 * User Management - Delete user.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';

requireRole('admin');

if (!isPostRequest()) {
    render_error_page(
        405,
        'Method Not Allowed',
        'This page can only be reached by submitting the delete form.',
        'users/index.php',
        'Back to Users'
    );
}

requireValidCsrfToken();

$id = $_POST['id'] ?? '';

if (
    (!is_string($id) && !is_int($id)) ||
    !ctype_digit((string) $id) ||
    (int) $id < 1
) {
    flash_add('danger', 'The submitted user ID is invalid; no account was deleted.');
    redirect('users/index.php');
}

$id = (int) $id;

$currentUser = currentUser();
$currentUserId = (int) $currentUser['id'];

// Prevent deleting the currently logged-in account.
if ($id === $currentUserId) {
    flash_add('warning', 'You cannot delete the account you are currently using.');
    redirect('users/index.php');
}

try {
    $pdo = getAppPDO();

    $pdo->beginTransaction();

    // Lock the target account.
    $userStmt = $pdo->prepare("
        SELECT id, name, email, role, status
        FROM users
        WHERE id = :id
        FOR UPDATE
    ");

    $userStmt->execute(['id' => $id]);

    $user = $userStmt->fetch();

    if (!$user) {
        $pdo->rollBack();
        flash_add('danger', 'The user could not be found and was not deleted.');
        redirect('users/index.php');
    }

    // Lock active administrator accounts.
    $adminStmt = $pdo->query("
        SELECT id
        FROM users
        WHERE role = 'admin'
          AND status = 'active'
        FOR UPDATE
    ");

    $activeAdmins = $adminStmt->fetchAll();

    $isActiveAdmin =
        $user['role'] === 'admin' &&
        $user['status'] === 'active';

    // Protect the last active administrator.
    if ($isActiveAdmin && count($activeAdmins) <= 1) {
        $pdo->rollBack();
        flash_add('warning', 'The last active administrator cannot be deleted.');
        redirect('users/index.php');
    }

    // Delete the user.
    $deleteStmt = $pdo->prepare("
        DELETE FROM users
        WHERE id = :id
    ");

    $deleteStmt->execute(['id' => $id]);

    $pdo->commit();

    logActivity(
        'delete',
        'Deleted user: ' . $user['name'] . ' (' . $user['email'] .
        ', ID: ' . $id . ')',
        'user',
        $id
    );

    flash_add('success', 'User deleted successfully.');
    redirect('users/index.php');

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('User deletion error: ' . $e->getMessage());

    flash_add('danger', 'Unable to delete the user at this time. Please try again.');
    redirect('users/index.php');

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('User deletion error: ' . $e->getMessage());

    flash_add('danger', 'Unable to delete the user at this time. Please try again.');
    redirect('users/index.php');
}
