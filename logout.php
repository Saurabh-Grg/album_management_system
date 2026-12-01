
<?php

/**
 * Logout
 *
 * Securely terminates the current user's session.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/security.php';

// Only allow POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

// Validate CSRF token.
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !verifyCsrfToken($submittedToken)
) {
    http_response_code(403);
    exit('Invalid security token. Please reload the page and try again.');
}

// Record logout before destroying the session.
logActivity(
    'logout',
    'User logged out of the system',
    'authentication'
);

// Clear all session data.
$_SESSION = [];

// Remove the session cookie from the browser.
if (ini_get('session.use_cookies')) {

    $cookieParams = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $cookieParams['path'],
        'domain'   => $cookieParams['domain'],
        'secure'   => $cookieParams['secure'],
        'httponly' => $cookieParams['httponly'],
        'samesite' => $cookieParams['samesite'] ?? 'Lax',
    ]);
}

// Destroy the server-side session.
session_destroy();

// Redirect to the login page.
redirect('login.php');
