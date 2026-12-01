
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/security.php';

$pdo = getAppPDO();

$errors = [];
$success = '';
$setupComplete = false;

// Check whether an administrator has already been created.
$userCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM users'
)->fetchColumn();

if ($userCount > 0) {
    $setupComplete = true;
}

// Process the setup form.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$setupComplete) {

    // Verify CSRF token.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token. Please reload the page and try again.');
    }

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate name.
    if ($name === '') {
        $errors[] = 'Name is required.';
    } elseif (mb_strlen($name) > 100) {
        $errors[] = 'Name must not exceed 100 characters.';
    }

    // Validate email.
    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (
        strlen($email) > 190 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate password.
    if (strlen($password) < 12) {
        $errors[] = 'Password must contain at least 12 characters.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must not exceed 72 bytes.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'The passwords do not match.';
    }

    if (empty($errors)) {

        $lockAcquired = false;

        try {

            // Prevent two initial accounts being created simultaneously.
            $lockResult = $pdo->query(
                "SELECT GET_LOCK('chinook_app_initial_admin', 10)"
            )->fetchColumn();

            if ((int) $lockResult !== 1) {
                throw new RuntimeException(
                    'Unable to acquire the setup lock. Please try again.'
                );
            }

            $lockAcquired = true;

            // Check again while holding the lock.
            $userCount = (int) $pdo->query(
                'SELECT COUNT(*) FROM users'
            )->fetchColumn();

            if ($userCount > 0) {

                $setupComplete = true;

            } else {

                // Hash the password before storing it.
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($passwordHash === false) {
                    throw new RuntimeException(
                        'Password hashing failed.'
                    );
                }

                // Create the first administrator.
                $statement = $pdo->prepare("
                    INSERT INTO users (
                        name,
                        email,
                        password_hash,
                        role,
                        status
                    ) VALUES (
                        :name,
                        :email,
                        :password_hash,
                        'admin',
                        'active'
                    )
                ");

                $statement->execute([
                    'name'          => $name,
                    'email'         => $email,
                    'password_hash' => $passwordHash,
                ]);

                $success = 'Administrator account created successfully.';
                $setupComplete = true;
            }

        } catch (PDOException $exception) {

            error_log(
                'Initial administrator creation failed: '
                . $exception->getMessage()
            );

            if ($exception->getCode() === '23000') {
                $errors[] = 'This email address is already registered.';
            } else {
                $errors[] = 'Unable to create the administrator account.';
            }

        } catch (RuntimeException $exception) {

            error_log($exception->getMessage());

            $errors[] = 'Unable to complete setup. Please try again.';

        } finally {

            if ($lockAcquired) {
                $pdo->query(
                    "SELECT RELEASE_LOCK('chinook_app_initial_admin')"
                );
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

    <title>Initial Administrator Setup</title>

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

    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 16px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg);
            font-family: var(--font-family);
            color: var(--text);
        }

        .setup-card {
            width: 100%;
            max-width: 460px;
            padding: 32px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 8px;
            font-size: 25px;
            color: var(--text);
        }

        .description {
            margin-bottom: 25px;
            color: var(--muted);
            line-height: 1.5;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-sm);
            font-size: 15px;
            background: var(--surface);
            color: var(--text);
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        input:focus {
            outline: 2px solid var(--focus);
            outline-offset: 1px;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }

        button {
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: var(--radius-sm);
            background: var(--primary-action);
            color: var(--on-primary);
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        button:hover {
            background: var(--primary-action-hover);
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid transparent;
            border-radius: var(--radius-sm);
            line-height: 1.5;
        }

        .error {
            background: var(--danger-bg);
            border-color: var(--danger-border);
            color: var(--danger-text);
        }

        .success {
            background: var(--success-bg);
            border-color: var(--success-border);
            color: var(--success-text);
        }

        .note {
            margin-top: 20px;
            font-size: 13px;
            color: var(--muted);
            line-height: 1.5;
        }
    </style>
</head>
<body>

<div class="setup-card">

    <h1>Administrator Setup</h1>

    <p class="description">
        Create the first administrator account for the
        Chinook Management System.
    </p>

    <?php if ($setupComplete): ?>

        <?php if ($success !== ''): ?>

            <div class="message success">
                <?= e($success) ?>
            </div>

            <p>
                Your administrator account is ready.
                You can now proceed with the login implementation.
            </p>

        <?php else: ?>

            <div class="message error">
                Initial setup has already been completed.
                No additional administrator can be created through this page.
            </div>

        <?php endif; ?>

        <p class="note">
            For security, delete setup-admin.php from your project root.
        </p>

    <?php else: ?>

        <?php if (!empty($errors)): ?>

            <div class="message error">
                <?php foreach ($errors as $error): ?>
                    <div><?= e($error) ?></div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <?= csrfField() ?>

            <label for="name">Full name</label>

            <input
                type="text"
                id="name"
                name="name"
                maxlength="100"
                value="<?= e($_POST['name'] ?? '') ?>"
                required
            >

            <label for="email">Email address</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="190"
                value="<?= e($_POST['email'] ?? '') ?>"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                minlength="12"
                maxlength="72"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">Confirm password</label>

            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="12"
                maxlength="72"
                autocomplete="new-password"
                required
            >

            <button type="submit">
                Create Administrator
            </button>

        </form>

        <p class="note">
            Your password must contain at least 12 characters.
            It will be securely hashed before being stored.
        </p>

    <?php endif; ?>

</div>

<script src="<?= e(url('assets/js/theme.js')) ?>"></script>

</body>
</html>
