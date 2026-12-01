<?php
/**
 * User Management - Store new user.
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

$name = $postString('name');
$email = strtolower($postString('email'));
$password = $_POST['password'] ?? '';
$password = is_string($password) ? $password : '';
$role = array_key_exists('role', $_POST) ? $postString('role') : 'staff';
$status = array_key_exists('status', $_POST) ? $postString('status') : 'active';

$old = [
    'name' => $name,
    'email' => $email,
    'role' => $role,
    'status' => $status
];

$errors = [];

if ($name === '') {
    $errors[] = 'Name is required.';
} elseif (strlen($name) > 100) {
    $errors[] = 'Name cannot exceed 100 characters.';
}

if ($email === '') {
    $errors[] = 'Email address is required.';
} elseif (strlen($email) > 190) {
    $errors[] = 'Email address cannot exceed 190 characters.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}

if (strlen($password) < 8) {
    $errors[] = 'Password must contain at least 8 characters.';
}

if (!in_array($role, ['admin', 'staff'], true)) {
    $errors[] = 'Please select a valid user role.';
}

if (!in_array($status, ['active', 'inactive'], true)) {
    $errors[] = 'Please select a valid account status.';
}

if ($errors !== []) {
    flash_errors($errors, $old);
    redirect('users/create.php');
}

try {
    $pdo = getAppPDO();
    $checkStmt = $pdo->prepare(
        'SELECT id FROM users WHERE email = :email LIMIT 1'
    );
    $checkStmt->execute(['email' => $email]);

    if ($checkStmt->fetch()) {
        flash_errors(['This email address is already registered.'], $old);
        redirect('users/create.php');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    if ($passwordHash === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, role, status)
        VALUES (:name, :email, :password_hash, :role, :status)
    ");
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash,
        'role' => $role,
        'status' => $status
    ]);

    $newUserId = (int) $pdo->lastInsertId();

    logActivity(
        'create',
        'Created user: ' . $name . ' (' . $email . ', ID: ' . $newUserId . ')',
        'user',
        $newUserId
    );

    flash_add('success', 'User created successfully.');
    redirect('users/index.php');
} catch (Throwable $e) {
    error_log('User creation error: ' . $e->getMessage());
    flash_errors(['Unable to create the user. Please try again.'], $old);
    redirect('users/create.php');
}
