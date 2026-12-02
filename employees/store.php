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
$values = employeeFormInput($_POST);
[$errors, $data] = validateEmployeeInput($pdo, $values);
if ($errors) {
    flash_errors($errors, $values);
    redirect('employees/create.php');
}

try {
    $pdo->beginTransaction();
    $employeeId = withNextId($pdo, 'employees', function (int $nextId) use ($pdo, $data): int {
        $statement = $pdo->prepare("
            INSERT INTO employees (
                EmployeeId, LastName, FirstName, Title, ReportsTo, BirthDate,
                HireDate, Address, City, State, Country, PostalCode, Phone, Fax, Email
            ) VALUES (
                :EmployeeId, :LastName, :FirstName, :Title, :ReportsTo, NULL,
                NULL, :Address, :City, :State, :Country, :PostalCode, :Phone, :Fax, :Email
            )
        ");
        $statement->execute(['EmployeeId' => $nextId] + $data);
        return $nextId;
    });
    $pdo->commit();
    logActivity('create', 'Created employee (ID: ' . $employeeId . ')', 'employee', $employeeId);
    flash_add('success', 'Employee created successfully.');
    redirect('employees/view.php?id=' . $employeeId);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Employee creation failed: ' . $exception->getMessage());
    flash_errors(['Unable to create the employee. Please review the information and try again.'], $values);
    redirect('employees/create.php');
}
