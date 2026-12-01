
<?php

/**
 * Application Security Functions
 *
 * Provides security helpers for protecting
 * application forms and requests.
 */

// Load application configuration and helper functions.
require_once __DIR__ . '/functions.php';


/*
|--------------------------------------------------------------------------
| CSRF Token Generation
|--------------------------------------------------------------------------
*/

/**
 * Generate or retrieve the current session's CSRF token.
 *
 * @return string
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {

        // Generate a cryptographically secure token.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/*
|--------------------------------------------------------------------------
| CSRF Form Field
|--------------------------------------------------------------------------
*/

/**
 * Generate a hidden HTML input containing the CSRF token.
 *
 * Add this field to every form that changes application data.
 *
 * @return string
 */
function csrfField(): string
{
    $token = e(generateCsrfToken());

    return '<input type="hidden" name="csrf_token" value="'
        . $token
        . '">';
}


/*
|--------------------------------------------------------------------------
| CSRF Token Verification
|--------------------------------------------------------------------------
*/

/**
 * Verify a submitted CSRF token against the session token.
 *
 * hash_equals() performs a timing-safe comparison.
 *
 * @param mixed $submittedToken
 * @return bool
 */
function verifyCsrfToken($submittedToken): bool
{
    if (
        !is_string($submittedToken)
        || $submittedToken === ''
        || empty($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $submittedToken
    );
}


/*
|--------------------------------------------------------------------------
| Require Valid CSRF Token
|--------------------------------------------------------------------------
*/

/**
 * Reject a POST request if its CSRF token is invalid.
 *
 * Call this before processing a form submission.
 *
 * @return void
 */
function requireValidCsrfToken(): void
{
    if (!isPostRequest()) {
        return;
    }

    $submittedToken = $_POST['csrf_token'] ?? null;

    if (!verifyCsrfToken($submittedToken)) {

        http_response_code(403);

        exit(
            'Security error: Invalid or missing CSRF token. '
            . 'Please return to the form and try again.'
        );
    }
}
