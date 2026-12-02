<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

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

try {
    $pdo->beginTransaction();
    $customerQuery = $pdo->prepare(
        'SELECT CustomerId, FirstName, LastName FROM customers WHERE CustomerId = :id FOR UPDATE'
    );
    $customerQuery->execute(['id' => $customerId]);
    $customer = $customerQuery->fetch();
    if (!$customer) {
        $pdo->rollBack();
        flash_add('danger', 'The requested customer could not be found.');
        redirect('customers/index.php');
    }

    $invoiceQuery = $pdo->prepare('SELECT COUNT(*) FROM invoices WHERE CustomerId = :id');
    $invoiceQuery->execute(['id' => $customerId]);
    $invoiceCount = (int) $invoiceQuery->fetchColumn();
    if ($invoiceCount > 0) {
        $pdo->rollBack();
        flash_add('warning', 'This customer cannot be deleted because invoice history references the customer.');
        redirect('customers/view.php?id=' . $customerId);
    }

    $delete = $pdo->prepare('DELETE FROM customers WHERE CustomerId = :id');
    $delete->execute(['id' => $customerId]);
    $pdo->commit();
    logActivity('delete', 'Deleted customer (ID: ' . $customerId . ')', 'customer', $customerId);
    flash_add('success', 'Customer deleted successfully.');
    redirect('customers/index.php');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Customer deletion failed: ' . $exception->getMessage());
    flash_add('danger', 'Unable to delete the customer. Related records may still reference this customer.');
    redirect('customers/view.php?id=' . $customerId);
}
