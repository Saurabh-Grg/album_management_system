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

$employeeId = $_POST['employee_id'] ?? '';
if (!isPositiveInteger($employeeId)) {
    flash_add('danger', 'Invalid employee ID.');
    redirect('employees/index.php');
}
$employeeId = (int) $employeeId;
$pdo = getPDO();

try {
    $pdo->beginTransaction();
    $employeeQuery = $pdo->prepare(
        'SELECT EmployeeId, FirstName, LastName FROM employees WHERE EmployeeId = :id FOR UPDATE'
    );
    $employeeQuery->execute(['id' => $employeeId]);
    $employee = $employeeQuery->fetch();
    if (!$employee) {
        $pdo->rollBack();
        flash_add('danger', 'The requested employee could not be found.');
        redirect('employees/index.php');
    }

    $customerQuery = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE SupportRepId = :id');
    $customerQuery->execute(['id' => $employeeId]);
    $customerCount = (int) $customerQuery->fetchColumn();

    $reportQuery = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE ReportsTo = :id');
    $reportQuery->execute(['id' => (string) $employeeId]);
    $reportCount = (int) $reportQuery->fetchColumn();

    if ($customerCount > 0 || $reportCount > 0) {
        $pdo->rollBack();
        flash_add(
            'warning',
            'This employee cannot be deleted while assigned as support representative for '
            . $customerCount . ' customer(s) or manager for '
            . $reportCount . ' employee(s). Reassign those relationships first.'
        );
        redirect('employees/view.php?id=' . $employeeId);
    }

    $delete = $pdo->prepare('DELETE FROM employees WHERE EmployeeId = :id');
    $delete->execute(['id' => $employeeId]);
    $pdo->commit();
    logActivity('delete', 'Deleted employee (ID: ' . $employeeId . ')', 'employee', $employeeId);
    flash_add('success', 'Employee deleted successfully.');
    redirect('employees/index.php');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Employee deletion failed: ' . $exception->getMessage());
    flash_add('danger', 'Unable to delete the employee. Related records may still reference this employee.');
    redirect('employees/view.php?id=' . $employeeId);
}
