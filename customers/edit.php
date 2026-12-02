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
$customerId = $_GET['id'] ?? '';
if (!isPositiveInteger($customerId)) {
    render_error_page(400, 'Invalid Customer', 'A valid customer ID is required.', 'customers/index.php', 'Back to Customers');
}

$pdo = getPDO();
$statement = $pdo->prepare('SELECT * FROM customers WHERE CustomerId = :id');
$statement->execute(['id' => (int) $customerId]);
$customer = $statement->fetch();
if (!$customer) {
    render_error_page(404, 'Customer Not Found', 'The requested customer does not exist.', 'customers/index.php', 'Back to Customers');
}
$supportReps = $pdo->query(
    'SELECT EmployeeId, FirstName, LastName FROM employees ORDER BY LastName, FirstName'
)->fetchAll();
$values = customerFormInput($customer);
$old = flash_old();
if ($old) {
    $values = customerFormInput($old);
}

$pageTitle = 'Edit Customer';
$breadcrumbs = [
    ['label' => 'Customers', 'url' => 'customers/index.php'],
    ['label' => 'Customer #' . (int) $customer['CustomerId'], 'url' => 'customers/view.php?id=' . (int) $customer['CustomerId']],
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
        <div><h1>Edit Customer</h1><p class="page-description">Update the customer's contact information and support representative.</p></div>
        <div class="page-actions"><a href="<?= e(url('customers/view.php?id=' . (int) $customer['CustomerId'])) ?>" class="btn btn-outline">View Customer</a></div>
    </div>
    <form action="<?= e(url('customers/update.php')) ?>" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="customer_id" value="<?= (int) $customer['CustomerId'] ?>">
        <section class="card form-card">
            <div class="card-header"><div><h2>Customer details</h2><p>Leave optional fields blank to store a NULL value.</p></div></div>
            <div class="card-body"><?php renderCustomerFields($values, $supportReps); ?></div>
        </section>
        <div class="form-actions">
            <a href="<?= e(url('customers/view.php?id=' . (int) $customer['CustomerId'])) ?>" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-success">Save Changes</button>
        </div>
    </form>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
