
<?php
/**
 * User Management - Create user form.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

requireRole('admin');

$pageTitle = 'Add New User';
$breadcrumbs = [
    ['label' => 'User Management', 'url' => 'users/index.php'],
    ['label' => 'Add User']
];

// Keep form state created by an earlier release available during deployment.
$old = flash_old();
$legacyOld = $_SESSION['user_form_old'] ?? [];
if ($old === [] && is_array($legacyOld)) {
    $old = $legacyOld;
}
$errors = $_SESSION['user_form_errors'] ?? [];

unset($_SESSION['user_form_old'], $_SESSION['user_form_errors']);

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">

    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>

    <div class="page-head">
        <div>
            <h1>Add New User</h1>
            <p class="page-description">Create a new administrator or staff account.</p>
        </div>

        <a href="<?= e(url('users/index.php')) ?>" class="btn btn-outline">
            Back to Users
        </a>
    </div>

    <?php flash_render(); ?>

    <?php if (!empty($errors)): ?>

        <div class="alert alert-danger" role="alert">
            <strong>Please correct the following errors:</strong>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

    <?php endif; ?>

    <div class="card user-form-card">

        <div class="card-header">
            <h2>User Information</h2>
        </div>

        <form
            method="POST"
            action="<?= e(url('users/store.php')) ?>"
            class="form card-body"
        >

            <?= csrfField() ?>

            <div class="form-group">
                <label for="name">Full Name *</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control"
                    maxlength="100"
                    value="<?= e($old['name'] ?? '') ?>"
                    placeholder="Enter full name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address *</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    maxlength="190"
                    value="<?= e($old['email'] ?? '') ?>"
                    placeholder="Enter email address"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password *</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="At least 8 characters"
                    required
                >

                <small>Password must contain at least 8 characters.</small>
            </div>

            <div class="form-group">
                <label for="role">User Role *</label>

                <select id="role" name="role" class="form-control" required>
                    <option value="staff"
                        <?= ($old['role'] ?? 'staff') === 'staff' ? 'selected' : '' ?>>
                        Staff
                    </option>

                    <option value="admin"
                        <?= ($old['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
                        Administrator
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label for="status">Account Status *</label>

                <select id="status" name="status" class="form-control" required>
                    <option value="active"
                        <?= ($old['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                        Active
                    </option>

                    <option value="inactive"
                        <?= ($old['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="form-actions">

                <button type="submit" class="btn">
                    Create User
                </button>

                <a href="<?= e(url('users/index.php')) ?>" class="btn btn-outline">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
