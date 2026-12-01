
<?php
/**
 * User Management - Update existing user.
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
        'This page can only be reached by submitting the user form.',
        'users/index.php',
        'Back to Users'
    );
}

requireValidCsrfToken();

$postString = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_scalar($value) ? trim((string) $value) : '';
};

$id = $_POST['id'] ?? '';
$name = $postString('name');
$email = strtolower($postString('email'));
$passwordInput = $_POST['password'] ?? '';
$passwordIsString = is_string($passwordInput);
$password = $passwordIsString ? $passwordInput : '';
$role = $postString('role');
$status = $postString('status');

$old = [
    'name' => $name,
    'email' => $email,
    'role' => $role,
    'status' => $status
];

$errors = [];
$validId = (is_string($id) || is_int($id)) &&
    ctype_digit((string) $id) &&
    (int) $id > 0;

// Validate user ID.
if (!$validId) {
    $errors[] = 'Invalid user ID.';
} else {
    $id = (int) $id;
}

// Validate name.
if ($name === '') {
    $errors[] = 'Name is required.';
} elseif (strlen($name) > 100) {
    $errors[] = 'Name cannot exceed 100 characters.';
}

// Validate email.
if ($email === '') {
    $errors[] = 'Email address is required.';
} elseif (strlen($email) > 190) {
    $errors[] = 'Email address cannot exceed 190 characters.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

// Validate optional password.
if (!$passwordIsString) {
    $errors[] = 'Invalid password value.';
} elseif ($password !== '' && strlen($password) < 8) {
    $errors[] = 'New password must contain at least 8 characters.';
}

// Validate role and status.
if (!in_array($role, ['admin', 'staff'], true)) {
    $errors[] = 'Please select a valid user role.';
}

if (!in_array($status, ['active', 'inactive'], true)) {
    $errors[] = 'Please select a valid account status.';
}

if (!empty($errors)) {
    if (!$validId) {
        flash_add('danger', 'The submitted user ID is invalid; no changes were made.');
        redirect('users/index.php');
    }

    flash_errors($errors, $old);
    redirect('users/edit.php?id=' . $id);
}

$currentUser = currentUser();
$currentUserId = (int) $currentUser['id'];

try {
    $pdo = getAppPDO();

    // Check whether the email belongs to another user.
    $emailStmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE email = :email
          AND id <> :id
        LIMIT 1
    ");

    $emailStmt->execute([
        'email' => $email,
        'id' => $id
    ]);

    if ($emailStmt->fetch()) {
        flash_errors(
            ['This email address is already being used by another account.'],
            $old
        );
        redirect('users/edit.php?id=' . $id);
    }

    $pdo->beginTransaction();

    // Lock the target user while updating.
    $userStmt = $pdo->prepare("
        SELECT id, name, email, role, status
        FROM users
        WHERE id = :id
        FOR UPDATE
    ");

    $userStmt->execute(['id' => $id]);

    $existingUser = $userStmt->fetch();

    if (!$existingUser) {
        $pdo->rollBack();
        flash_add('danger', 'The user could not be found and was not updated.');
        redirect('users/index.php');
    }

    // Do not allow an administrator to remove their own access.
    if (
        $id === $currentUserId &&
        ($role !== 'admin' || $status !== 'active')
    ) {
        $pdo->rollBack();

        flash_errors(
            ['You cannot remove or deactivate your own administrator account.'],
            $old
        );
        redirect('users/edit.php?id=' . $id);
    }

    // Lock active administrator accounts before checking the last one.
    $adminStmt = $pdo->query("
        SELECT id
        FROM users
        WHERE role = 'admin'
          AND status = 'active'
        FOR UPDATE
    ");

    $activeAdmins = $adminStmt->fetchAll();

    $wasActiveAdmin =
        $existingUser['role'] === 'admin' &&
        $existingUser['status'] === 'active';

    $willRemainActiveAdmin =
        $role === 'admin' &&
        $status === 'active';

    if (
        $wasActiveAdmin &&
        !$willRemainActiveAdmin &&
        count($activeAdmins) <= 1
    ) {
        $pdo->rollBack();

        flash_errors(
            ['You cannot remove or deactivate the last active administrator.'],
            $old
        );
        redirect('users/edit.php?id=' . $id);
    }

    // Update user details.
    if ($password !== '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            throw new RuntimeException('Password hashing failed.');
        }

        $updateStmt = $pdo->prepare("
            UPDATE users
            SET
                name = :name,
                email = :email,
                password_hash = :password_hash,
                role = :role,
                status = :status
            WHERE id = :id
        ");

        $updateStmt->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role,
            'status' => $status,
            'id' => $id
        ]);

    } else {

        $updateStmt = $pdo->prepare("
            UPDATE users
            SET
                name = :name,
                email = :email,
                role = :role,
                status = :status
            WHERE id = :id
        ");

        $updateStmt->execute([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => $status,
            'id' => $id
        ]);
    }

    $pdo->commit();

    // Update the current session if the administrator edited their own name/email.
    if ($id === $currentUserId) {
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
    }

    $changed = [];

    if ($existingUser['name'] !== $name) {
        $changed[] = 'name';
    }
    if ($existingUser['email'] !== $email) {
        $changed[] = 'email';
    }
    if ($existingUser['role'] !== $role) {
        $changed[] = 'role';
    }
    if ($existingUser['status'] !== $status) {
        $changed[] = 'status';
    }
    if ($password !== '') {
        $changed[] = 'password';
    }

    logActivity(
        'update',
        'Updated user: ' . $name . ' (ID: ' . $id . '; changed: ' .
        (!empty($changed) ? implode(', ', $changed) : 'no fields') . ')',
        'user',
        $id
    );

    if ($existingUser['role'] !== $role) {
        logActivity(
            'update',
            'Changed role for user ' . $name . ' (ID: ' . $id .
            ') from ' . $existingUser['role'] . ' to ' . $role,
            'user',
            $id
        );
    }

    if ($existingUser['status'] !== $status) {
        logActivity(
            $status === 'active' ? 'activate' : 'deactivate',
            ($status === 'active' ? 'Activated' : 'Deactivated') .
            ' user: ' . $name . ' (ID: ' . $id . ')',
            'user',
            $id
        );
    }

    if ($password !== '') {
        logActivity(
            'update',
            'Changed password for user: ' . $name . ' (ID: ' . $id . ')',
            'user',
            $id
        );
    }

    flash_add(
        $changed === [] ? 'info' : 'success',
        $changed === [] ? 'No changes were made to this user.' : 'User updated successfully.'
    );
    redirect('users/index.php');

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('User update error: ' . $e->getMessage());

    flash_errors(['Unable to update the user. Please try again.'], $old);
    redirect('users/edit.php?id=' . $id);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('User update error: ' . $e->getMessage());

    flash_errors(['An unexpected error occurred while updating the user.'], $old);
    redirect('users/edit.php?id=' . $id);
}
