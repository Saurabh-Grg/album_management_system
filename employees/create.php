<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/helpers.php';

requireRole('admin');
$pdo = getPDO();
$managers = $pdo->query(
    'SELECT EmployeeId, FirstName, LastName FROM employees WHERE EmployeeId BETWEEN 1 AND 9 ORDER BY LastName, FirstName'
)->fetchAll();
$values = employeeFormInput(flash_old());

$pageTitle = 'Add Employee';
$breadcrumbs = [
    ['label' => 'Employees', 'url' => 'employees/index.php'],
    ['label' => 'Add Employee'],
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
            <h1>Add Employee</h1>
            <p class="page-description">Create an employee record and optionally assign a manager. Birth and hire dates are not editable because their database columns are VARCHAR(0).</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('employees/index.php')) ?>" class="btn btn-outline">Back to Employees</a>
        </div>
    </div>
    <form action="<?= e(url('employees/store.php')) ?>" method="POST">
        <?= csrfField() ?>
        <section class="card form-card">
            <div class="card-header">
                <div><h2>Employee details</h2><p>Employee ID is assigned when the record is saved. Fields may be left blank.</p></div>
            </div>
            <div class="card-body"><?php renderEmployeeFields($values, $managers); ?></div>
        </section>
        <div class="form-actions">
            <a href="<?= e(url('employees/index.php')) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn">Create Employee</button>
        </div>
    </form>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
