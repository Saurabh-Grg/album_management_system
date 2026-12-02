<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/helpers.php';

requireRole('admin');
if (!isPostRequest()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
requireValidCsrfToken();

$pdo = getPDO();
$values = customerFormInput($_POST);
[$errors, $data] = validateCustomerInput($pdo, $values);
if ($errors) {
    flash_errors($errors, $values);
    redirect('customers/create.php');
}

try {
    $pdo->beginTransaction();
    $customerId = withNextId($pdo, 'customers', function (int $nextId) use ($pdo, $data): int {
        $statement = $pdo->prepare("
            INSERT INTO customers (
                CustomerId, FirstName, LastName, Company, Address, City, State,
                Country, PostalCode, Phone, Fax, Email, SupportRepId
            ) VALUES (
                :CustomerId, :FirstName, :LastName, :Company, :Address, :City, :State,
                :Country, :PostalCode, :Phone, :Fax, :Email, :SupportRepId
            )
        ");
        $statement->execute(['CustomerId' => $nextId] + $data);
        return $nextId;
    });
    $pdo->commit();
    logActivity('create', 'Created customer (ID: ' . $customerId . ')', 'customer', $customerId);
    flash_add('success', 'Customer created successfully.');
    redirect('customers/view.php?id=' . $customerId);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Customer creation failed: ' . $exception->getMessage());
    flash_errors(['Unable to create the customer. Please review the information and try again.'], $values);
    redirect('customers/create.php');
}
