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

$customerId = $_POST['customer_id'] ?? '';
if (!isPositiveInteger($customerId)) {
    flash_add('danger', 'Invalid customer ID.');
    redirect('customers/index.php');
}
$customerId = (int) $customerId;
$pdo = getPDO();
$values = customerFormInput($_POST);
[$errors, $data] = validateCustomerInput($pdo, $values);

$exists = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE CustomerId = :id');
$exists->execute(['id' => $customerId]);
if ((int) $exists->fetchColumn() === 0) {
    flash_add('danger', 'The requested customer could not be found.');
    redirect('customers/index.php');
}

if ($errors) {
    flash_errors($errors, $values);
    redirect('customers/edit.php?id=' . $customerId);
}

try {
    $statement = $pdo->prepare("
        UPDATE customers SET
            FirstName = :FirstName,
            LastName = :LastName,
            Company = :Company,
            Address = :Address,
            City = :City,
            State = :State,
            Country = :Country,
            PostalCode = :PostalCode,
            Phone = :Phone,
            Fax = :Fax,
            Email = :Email,
            SupportRepId = :SupportRepId
        WHERE CustomerId = :CustomerId
    ");
    $statement->execute(['CustomerId' => $customerId] + $data);
    logActivity('update', 'Updated customer (ID: ' . $customerId . ')', 'customer', $customerId);
    flash_add('success', 'Customer updated successfully.');
    redirect('customers/view.php?id=' . $customerId);
} catch (Throwable $exception) {
    error_log('Customer update failed: ' . $exception->getMessage());
    flash_errors(['Unable to update the customer. Please review the information and try again.'], $values);
    redirect('customers/edit.php?id=' . $customerId);
}
