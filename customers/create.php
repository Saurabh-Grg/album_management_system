<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/helpers.php';

requireRole('admin');
$pdo = getPDO();
$supportReps = $pdo->query(
    'SELECT EmployeeId, FirstName, LastName FROM employees ORDER BY LastName, FirstName'
)->fetchAll();
$old = flash_old();
$values = customerFormInput($old);

$pageTitle = 'Add Customer';
$breadcrumbs = [
    ['label' => 'Customers', 'url' => 'customers/index.php'],
    ['label' => 'Add Customer'],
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
            <h1>Add Customer</h1>
            <p class="page-description">Create a customer record. Contact fields and the support assignment are optional.</p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('customers/index.php')) ?>" class="btn btn-outline">Back to Customers</a>
        </div>
    </div>
    <form action="<?= e(url('customers/store.php')) ?>" method="POST">
        <?= csrfField() ?>
        <section class="card form-card">
            <div class="card-header">
                <div><h2>Customer details</h2><p>Customer ID is assigned when the record is saved.</p></div>
            </div>
            <div class="card-body">
                <?php renderCustomerFields($values, $supportReps); ?>
            </div>
        </section>
        <div class="form-actions">
            <a href="<?= e(url('customers/index.php')) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn">Create Customer</button>
        </div>
    </form>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
