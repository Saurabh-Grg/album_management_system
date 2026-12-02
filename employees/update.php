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

$employeeId = $_POST['employee_id'] ?? '';
if (!isPositiveInteger($employeeId)) {
    flash_add('danger', 'Invalid employee ID.');
    redirect('employees/index.php');
}
$employeeId = (int) $employeeId;
$pdo = getPDO();
$values = employeeFormInput($_POST);
[$errors, $data] = validateEmployeeInput($pdo, $values, $employeeId);

$exists = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE EmployeeId = :id');
$exists->execute(['id' => $employeeId]);
if ((int) $exists->fetchColumn() === 0) {
    flash_add('danger', 'The requested employee could not be found.');
    redirect('employees/index.php');
}
if ($errors) {
    flash_errors($errors, $values);
    redirect('employees/edit.php?id=' . $employeeId);
}

try {
    $statement = $pdo->prepare("
        UPDATE employees SET
            LastName = :LastName,
            FirstName = :FirstName,
            Title = :Title,
            ReportsTo = :ReportsTo,
            Address = :Address,
            City = :City,
            State = :State,
            Country = :Country,
            PostalCode = :PostalCode,
            Phone = :Phone,
            Fax = :Fax,
            Email = :Email
        WHERE EmployeeId = :EmployeeId
    ");
    $statement->execute(['EmployeeId' => $employeeId] + $data);
    logActivity('update', 'Updated employee (ID: ' . $employeeId . ')', 'employee', $employeeId);
    flash_add('success', 'Employee updated successfully.');
    redirect('employees/view.php?id=' . $employeeId);
} catch (Throwable $exception) {
    error_log('Employee update failed: ' . $exception->getMessage());
    flash_errors(['Unable to update the employee. Please review the information and try again.'], $values);
    redirect('employees/edit.php?id=' . $employeeId);
}
