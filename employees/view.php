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

$pdo = getPDO();
$statement = $pdo->prepare("
    SELECT employee.*, manager.FirstName AS ManagerFirstName,
           manager.LastName AS ManagerLastName
    FROM employees employee
    LEFT JOIN employees manager ON manager.EmployeeId = employee.ReportsTo
    WHERE employee.EmployeeId = :id
");
$statement->execute(['id' => (int) $employeeId]);
$employee = $statement->fetch();
if (!$employee) {
    render_error_page(404, 'Employee Not Found', 'The requested employee does not exist.', 'employees/index.php', 'Back to Employees');
}

$name = trim(($employee['FirstName'] ?? '') . ' ' . ($employee['LastName'] ?? ''));
$pageTitle = 'Employee Details';
$breadcrumbs = [
    ['label' => 'Employees', 'url' => 'employees/index.php'],
    ['label' => $name ?: 'Employee #' . (int) $employee['EmployeeId']],
];
require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>
<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <?php flash_render(); ?>
    <div class="page-head">
        <div>
            <h1><?= e($name ?: 'Employee #' . (int) $employee['EmployeeId']) ?></h1>
            <p class="page-description"><?= e($employee['Title'] ?? '') ?> · Employee record #<?= (int) $employee['EmployeeId'] ?></p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('employees/edit.php?id=' . (int) $employee['EmployeeId'])) ?>" class="btn btn-outline"><?= ui_icon('edit', 16) ?> Edit</a>
            <form action="<?= e(url('employees/delete.php')) ?>" method="POST"
                  data-confirm
                  data-confirm-entity="employee"
                  data-confirm-name="<?= e($name ?: 'Employee #' . (int) $employee['EmployeeId']) ?>"
                  data-confirm-message="Reassign this employee's customer and reporting relationships before deleting.">
                <?= csrfField() ?>
                <input type="hidden" name="employee_id" value="<?= (int) $employee['EmployeeId'] ?>">
                <button type="submit" class="btn btn-danger"><?= ui_icon('trash', 16) ?> Delete</button>
            </form>
        </div>
    </div>
    <section class="card form-card">
        <div class="card-header"><div><h2>Employee details</h2><p>Birth and hire dates are read-only; the current schema defines both columns as VARCHAR(0).</p></div></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group"><label>Employee ID</label><div class="form-control"><?= (int) $employee['EmployeeId'] ?></div></div>
                <?php foreach (employeeAllFields() as $field => $definition): ?>
                    <?php
                    $value = $employee[$field] ?? null;
                    if (in_array($field, ['BirthDate', 'HireDate'], true)
                        && ($value === null || $value === '')
                    ) {
                        $value = 'Not recorded (VARCHAR(0) cannot store a date)';
                    }
                    ?>
                    <div class="form-group">
                        <label><?= e($definition['label']) ?></label>
                        <div class="form-control"><?= e($value ?? '') ?></div>
                    </div>
                <?php endforeach; ?>
                <div class="form-group">
                    <label>Manager</label>
                    <div class="form-control">
                        <?= e(trim(($employee['ManagerFirstName'] ?? '') . ' ' . ($employee['ManagerLastName'] ?? '')) ?: '') ?>
                        <?php if ($employee['ReportsTo'] !== null && $employee['ReportsTo'] !== ''): ?>(#<?= e($employee['ReportsTo']) ?>)<?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
