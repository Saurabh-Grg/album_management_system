<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/errors.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/layouts/icons.php';
require_once __DIR__ . '/helpers.php';

requireRole('admin');
$customerId = $_GET['id'] ?? '';
if (!isPositiveInteger($customerId)) {
    render_error_page(400, 'Invalid Customer', 'A valid customer ID is required.', 'customers/index.php', 'Back to Customers');
}

$pdo = getPDO();
$statement = $pdo->prepare("
    SELECT c.*, e.FirstName AS RepFirstName, e.LastName AS RepLastName
    FROM customers c
    LEFT JOIN employees e ON e.EmployeeId = c.SupportRepId
    WHERE c.CustomerId = :id
");
$statement->execute(['id' => (int) $customerId]);
$customer = $statement->fetch();
if (!$customer) {
    render_error_page(404, 'Customer Not Found', 'The requested customer does not exist.', 'customers/index.php', 'Back to Customers');
}

$pageTitle = 'Customer Details';
$breadcrumbs = [
    ['label' => 'Customers', 'url' => 'customers/index.php'],
    ['label' => trim(($customer['FirstName'] ?? '') . ' ' . ($customer['LastName'] ?? '')) ?: 'Customer #' . (int) $customer['CustomerId']],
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
            <h1><?= e(trim(($customer['FirstName'] ?? '') . ' ' . ($customer['LastName'] ?? '')) ?: 'Customer #' . (int) $customer['CustomerId']) ?></h1>
            <p class="page-description">Customer record #<?= (int) $customer['CustomerId'] ?></p>
        </div>
        <div class="page-actions">
            <a href="<?= e(url('customers/edit.php?id=' . (int) $customer['CustomerId'])) ?>" class="btn btn-outline"><?= ui_icon('edit', 16) ?> Edit</a>
            <form action="<?= e(url('customers/delete.php')) ?>" method="POST"
                  data-confirm
                  data-confirm-entity="customer"
                  data-confirm-name="<?= e(trim(($customer['FirstName'] ?? '') . ' ' . ($customer['LastName'] ?? '')) ?: 'Customer #' . (int) $customer['CustomerId']) ?>"
                  data-confirm-message="Customers with invoice history cannot be deleted.">
                <?= csrfField() ?>
                <input type="hidden" name="customer_id" value="<?= (int) $customer['CustomerId'] ?>">
                <button type="submit" class="btn btn-danger"><?= ui_icon('trash', 16) ?> Delete</button>
            </form>
        </div>
    </div>
    <section class="card form-card">
        <div class="card-header"><div><h2>Customer details</h2><p>Nullable database fields are shown blank when no value is set.</p></div></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group"><label>Customer ID</label><div class="form-control"><?= (int) $customer['CustomerId'] ?></div></div>
                <?php foreach (customerFields() as $field => $definition): ?>
                    <div class="form-group">
                        <label><?= e($definition['label']) ?></label>
                        <div class="form-control"><?= e($customer[$field] ?? '') ?></div>
                    </div>
                <?php endforeach; ?>
                <div class="form-group">
                    <label>Support representative</label>
                    <div class="form-control">
                        <?= e(trim(($customer['RepFirstName'] ?? '') . ' ' . ($customer['RepLastName'] ?? '')) ?: '') ?>
                        <?php if ($customer['SupportRepId'] !== null): ?>(#<?= (int) $customer['SupportRepId'] ?>)<?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/layouts/footer.php'; ?>
