<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/helpers.php';

requireRole('admin');
$employeeId = $_GET['id'] ?? '';
if (!isPositiveInteger($employeeId)) {
    render_error_page(400, 'Invalid Employee', 'A valid employee ID is required.', 'employees/index.php', 'Back to Employees');
}
$employeeId = (int) $employeeId;
$pdo = getPDO();
$statement = $pdo->prepare('SELECT * FROM employees WHERE EmployeeId = :id');
$statement->execute(['id' => $employeeId]);
$employee = $statement->fetch();
if (!$employee) {
    render_error_page(404, 'Employee Not Found', 'The requested employee does not exist.', 'employees/index.php', 'Back to Employees');
}
$managerQuery = $pdo->prepare(
    'SELECT EmployeeId, FirstName, LastName FROM employees WHERE EmployeeId <> :id AND EmployeeId BETWEEN 1 AND 9 ORDER BY LastName, FirstName'
);
$managerQuery->execute(['id' => $employeeId]);
$managers = $managerQuery->fetchAll();
$values = employeeFormInput($employee);
$old = flash_old();
if ($old) {
    $values = employeeFormInput($old);
}

$name = trim(($employee['FirstName'] ?? '') . ' ' . ($employee['LastName'] ?? ''));
$pageTitle = 'Edit Employee';
$breadcrumbs = [
    ['label' => 'Employees', 'url' => 'employees/index.php'],
    ['label' => $name ?: 'Employee #' . $employeeId, 'url' => 'employees/view.php?id=' . $employeeId],
    ['label' => 'Edit'],
];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>
<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>
    <div class="page-head">
        <div><h1>Edit Employee</h1><p class="page-description">Update employee details and reporting relationship. Birth and hire dates are not submitted, so existing values are preserved.</p></div>
        <div class="page-actions"><a href="<?= e(url('employees/view.php?id=' . $employeeId)) ?>" class="btn btn-outline">View Employee</a></div>
    </div>
    <form action="<?= e(url('employees/update.php')) ?>" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="employee_id" value="<?= $employeeId ?>">
        <section class="card form-card">
            <div class="card-header"><div><h2>Employee details</h2><p>Leave optional fields blank to store a NULL value.</p></div></div>
            <div class="card-body"><?php renderEmployeeFields($values, $managers); ?></div>
        </section>
        <div class="form-actions">
            <a href="<?= e(url('employees/view.php?id=' . $employeeId)) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-success">Save Changes</button>
        </div>
    </form>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
