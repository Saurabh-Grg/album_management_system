<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireLogin();
$currentUser = currentUser();
$pdo = getAppPDO();

if (isPostRequest()) {
    requireValidCsrfToken();
    $name = requestString($_POST['name'] ?? null) ?? '';
    $email = strtolower(requestString($_POST['email'] ?? null) ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $_SESSION['profile_error'] = 'Enter a valid name of no more than 100 characters.';
        redirect('settings/profile.php');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $_SESSION['profile_error'] = 'Enter a valid email address.';
        redirect('settings/profile.php');
    }

    $duplicate = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
    $duplicate->execute(['email' => $email, 'id' => (int) $currentUser['id']]);
    if ($duplicate->fetch()) {
        $_SESSION['profile_error'] = 'This email address is already in use.';
        redirect('settings/profile.php');
    }

    $old = $pdo->prepare('SELECT name, email FROM users WHERE id = :id');
    $old->execute(['id' => (int) $currentUser['id']]);
    $previous = $old->fetch();

    if ($previous) {
        $update = $pdo->prepare('UPDATE users SET name = :name, email = :email WHERE id = :id');
        $update->execute(['name' => $name, 'email' => $email, 'id' => (int) $currentUser['id']]);

        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        logActivity(
            'update',
            'Updated profile information for ' . $name . ' (ID: ' . (int) $currentUser['id'] . ')',
            'profile',
            (int) $currentUser['id']
        );
        $_SESSION['profile_flash'] = 'Profile information updated.';
    }
    redirect('settings/profile.php');
}

$profileStatement = $pdo->prepare('SELECT name, email, role, status FROM users WHERE id = :id');
$profileStatement->execute(['id' => (int) $currentUser['id']]);
$profile = $profileStatement->fetch() ?: $currentUser;

$pageTitle = 'Profile Settings';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'dashboard/index.php'],
    ['label' => 'Settings', 'url' => 'settings/index.php'],
    ['label' => 'Profile Settings'],
];

require_once __DIR__ . '/../includes/layouts/header.php';
require_once __DIR__ . '/../includes/layouts/sidebar.php';
require_once __DIR__ . '/../includes/layouts/navbar.php';
?>

<main class="main-content" id="main-content">
    <?php require __DIR__ . '/../includes/layouts/breadcrumbs.php'; ?>
    <section class="page-heading settings-heading">
        <div><h1>Profile Settings</h1><p>View and update your account information.</p></div>
        <a href="<?= e(url('settings/index.php')) ?>" class="btn btn-secondary">← Back to Settings</a>
    </section>

    <section class="content-card" style="max-width: 720px;">
        <?php if (!empty($_SESSION['profile_flash'])): ?>
            <div class="alert alert-success"><?= e($_SESSION['profile_flash']) ?></div>
            <?php unset($_SESSION['profile_flash']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['profile_error'])): ?>
            <div class="alert alert-danger"><?= e($_SESSION['profile_error']) ?></div>
            <?php unset($_SESSION['profile_error']); ?>
        <?php endif; ?>
        <form method="post" class="form-card">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="name">Name</label>
                <input class="form-control" id="name" name="name" maxlength="100" required value="<?= e($profile['name']) ?>">
            </div>
            <div class="form-group">
                <label for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="190" required value="<?= e($profile['email']) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save profile</button>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/layouts/footer.php'; ?>
