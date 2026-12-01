
<?php
/**
 * User Management - Edit user form.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/flash.php';

requireRole('admin');

$pageTitle = 'Edit User';

$id = $_GET['id'] ?? '';

if (!is_string($id) && !is_int($id)) {
    flash_add('danger', 'The submitted user ID is invalid.');
    redirect('users/index.php');
}

if (!ctype_digit((string) $id) || (int) $id < 1) {
    flash_add('danger', 'The submitted user ID is invalid.');
    redirect('users/index.php');
}

$id = (int) $id;
$breadcrumbs = [
    ['label' => 'User Management', 'url' => 'users/index.php'],
    ['label' => 'Edit User']
];

try {
    $pdo = getAppPDO();

    $stmt = $pdo->prepare("
        SELECT id, name, email, role, status
        FROM users
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute(['id' => $id]);

    $user = $stmt->fetch();

    if (!$user) {
        flash_add('danger', 'The requested user could not be found.');
        redirect('users/index.php');
    }

} catch (PDOException $e) {
    error_log('User retrieval error: ' . $e->getMessage());
    flash_add('danger', 'Unable to retrieve the user at this time. Please try again.');
    redirect('users/index.php');
}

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
            <h1>Edit User</h1>
            <p class="page-description">Update the selected user's account information.</p>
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
            action="<?= e(url('users/update.php')) ?>"
            class="form card-body"
        >

            <?= csrfField() ?>

            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="form-group">
                <label for="name">Full Name *</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control"
                    maxlength="100"
                    value="<?= e($old['name'] ?? $user['name']) ?>"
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
                    value="<?= e($old['email'] ?? $user['email']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">New Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Leave blank to keep the current password"
                >

                <small>
                    Only enter a password if you want to change it.
                    Minimum 8 characters.
                </small>
            </div>

            <div class="form-group">
                <label for="role">User Role *</label>

                <select id="role" name="role" class="form-control" required>

                    <option value="staff"
                        <?= ($old['role'] ?? $user['role']) === 'staff' ? 'selected' : '' ?>>
                        Staff
                    </option>

                    <option value="admin"
                        <?= ($old['role'] ?? $user['role']) === 'admin' ? 'selected' : '' ?>>
                        Administrator
                    </option>

                </select>
            </div>

            <div class="form-group">
                <label for="status">Account Status *</label>

                <select id="status" name="status" class="form-control" required>

                    <option value="active"
                        <?= ($old['status'] ?? $user['status']) === 'active' ? 'selected' : '' ?>>
                        Active
                    </option>

                    <option value="inactive"
                        <?= ($old['status'] ?? $user['status']) === 'inactive' ? 'selected' : '' ?>>
                        Inactive
                    </option>

                </select>
            </div>

            <div class="form-actions">

                <button type="submit" class="btn">
                    Save Changes
                </button>

                <a href="<?= e(url('users/index.php')) ?>" class="btn btn-outline">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
