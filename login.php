
<?php

/**
 * Login Page
 *
 * Authenticates application users using the
 * separate chinook_app database.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/security.php';


// Redirect users who are already logged in.
if (isLoggedIn()) {
    redirect('dashboard/index.php');
}

$errors = [];
$email = '';


// Process login form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    // Validate CSRF token.
    if (!is_string($submittedToken) || !verifyCsrfToken($submittedToken)) {
        http_response_code(403);
        exit('Invalid security token. Please reload the page and try again.');
    }

    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    // Ensure submitted values are strings.
    if (!is_string($emailInput) || !is_string($passwordInput)) {

        $errors[] = 'Invalid login details. Please try again.';

    } else {

        $email = strtolower(trim($emailInput));
        $password = $passwordInput;

        // Basic input validation.
        if (
            $email === '' ||
            strlen($email) > 190 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($password === '' || strlen($password) > 1024) {
            $errors[] = 'Please enter a valid password.';
        }

        if (empty($errors)) {

            try {

                $pdo = getAppPDO();

                // Find the account using its email address.
                $statement = $pdo->prepare("
                    SELECT
                        id,
                        name,
                        email,
                        password_hash,
                        role,
                        status
                    FROM users
                    WHERE email = :email
                    LIMIT 1
                ");

                $statement->execute([
                    'email' => $email
                ]);

                $user = $statement->fetch();

                // Use a generic message to avoid revealing
                // whether an email address is registered.
                if (
                    !$user ||
                    !password_verify($password, $user['password_hash']) ||
                    $user['status'] !== 'active'
                ) {

                    $errors[] = 'Incorrect email address or password.';

                } else {

                    // Update the password hash if PHP recommends
                    // a newer hashing configuration.
                    if (
                        password_needs_rehash(
                            $user['password_hash'],
                            PASSWORD_DEFAULT
                        )
                    ) {

                        $newPasswordHash = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        if ($newPasswordHash !== false) {

                            $updatePassword = $pdo->prepare("
                                UPDATE users
                                SET password_hash = :password_hash
                                WHERE id = :id
                            ");

                            $updatePassword->execute([
                                'password_hash' => $newPasswordHash,
                                'id' => $user['id']
                            ]);
                        }
                    }

                    // Record the successful login time.
                    $updateLogin = $pdo->prepare("
                        UPDATE users
                        SET last_login_at = NOW()
                        WHERE id = :id
                    ");

                    $updateLogin->execute([
                        'id' => $user['id']
                    ]);

                    // Regenerate the session ID to help prevent
                    // session fixation attacks.
                    session_regenerate_id(true);

                    // Store the authenticated user information.
                    $_SESSION['user'] = [
                        'id'    => (int) $user['id'],
                        'name'  => $user['name'],
                        'email' => $user['email'],
                        'role'  => $user['role']
                    ];

                    // Record successful login.
logActivity(
    'login',
    'User logged into the system',
    'authentication'
);

                    // Redirect to the dashboard.
                    redirect('dashboard/index.php');
                }

            } catch (Throwable $exception) {

                error_log(
                    'Login process failed: '
                    . $exception->getMessage()
                );

                $errors[] = 'Unable to process your login. Please try again later.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#F5F8F6" id="theme-color-meta">

    <title>Login | <?= e(APP_NAME) ?></title>

    <script>
        (function () {
            try {
                const savedTheme = localStorage.getItem('chinook-theme');
                const themeMeta = document.getElementById('theme-color-meta');

                if (savedTheme === 'dark' || savedTheme === 'light') {
                    document.documentElement.setAttribute('data-theme', savedTheme);

                    if (themeMeta) {
                        themeMeta.setAttribute(
                            'content',
                            savedTheme === 'dark' ? '#18211D' : '#F5F8F6'
                        );
                    }
                }
            } catch (error) {
                // Continue with the default light theme if storage is unavailable.
            }
        })();
    </script>

    <link
        rel="stylesheet"
        href="<?= e(url('assets/css/style.css')) ?>"
    >

    <style>

        body {
            min-height: 100vh;
            margin: 0;
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 16px;
        }

        .auth-container {
            width: 100%;
            max-width: 430px;
        }

        .auth-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 32px;
            box-shadow: var(--shadow-md);
        }

        .auth-brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .auth-brand h1 {
            font-size: 25px;
            margin: 0 0 8px;
            color: var(--text);
        }

        .auth-brand p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }

        .auth-field {
            margin-bottom: 18px;
        }

        .auth-field label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            font-size: 14px;
        }

        .auth-field input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid var(--border-strong);
            border-radius: 7px;
            font-size: 14px;
            background: var(--surface);
            color: var(--text);
        }

        .auth-field input:focus {
            outline: 2px solid var(--focus);
            outline-offset: 1px;
        }

        .auth-button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: var(--primary-action);
            color: var(--on-primary);
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .auth-button:hover {
            background: var(--primary-action-hover);
        }

        .auth-error {
            padding: 12px 14px;
            margin-bottom: 20px;
            border-radius: 7px;
            background: var(--danger-bg);
            color: var(--danger-text);
            font-size: 14px;
            line-height: 1.5;
        }

        .demo-credentials {
            margin-top: 24px;
            padding: 16px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: var(--surface-2);
        }

        .demo-credentials h2 {
            margin: 0 0 12px;
            font-size: 14px;
        }

        .demo-credential-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 9px;
            font-size: 13px;
        }

        .demo-credential-row:last-of-type {
            margin-bottom: 0;
        }

        .demo-credential-row span {
            color: var(--muted);
        }

        .demo-credential-row strong {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .demo-warning {
            margin: 12px 0 0;
            font-size: 12px;
            line-height: 1.5;
            color: var(--muted);
        }

        .auth-footer {
            margin-top: 22px;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
        }

        @media (max-width: 480px) {
            .auth-card {
                padding: 24px 20px;
            }
        }

    </style>

</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <div class="auth-brand">

            <h1>Chinook Management</h1>

            <p>Sign in to access the management system.</p>

        </div>


        <?php if (!empty($errors)): ?>

            <div class="auth-error" role="alert">

                <?php foreach ($errors as $error): ?>

                    <div><?= e($error) ?></div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <form method="POST" action="<?= e(url('login.php')) ?>">

            <?= csrfField() ?>

            <div class="auth-field">

                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    placeholder="Enter your email"
                    autocomplete="username"
                    maxlength="190"
                    required
                    autofocus
                >

            </div>


            <div class="auth-field">

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >

            </div>


            <button type="submit" class="auth-button">
                Sign In
            </button>

        </form>


        <!-- Demonstration login credentials -->

        <section class="demo-credentials">

            <h2>Demo Login Credentials</h2>

            <div class="demo-credential-row">

                <span>Email</span>

                <strong>admin@chinook.com</strong>

            </div>

            <div class="demo-credential-row">

                <span>Password</span>

                <strong>Chinookadmin@123</strong>

            </div>

            <p class="demo-warning">
                Administrator access is provided for 
                demonstration and testing purposes only.
            </p>

        </section>

    </div>


    <div class="auth-footer">

        &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>.
        All rights reserved.

    </div>

</div>

<script src="<?= e(url('assets/js/theme.js')) ?>"></script>

</body>
</html>
