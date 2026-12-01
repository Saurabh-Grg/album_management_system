<?php
/**
 * Flash messages and "old input" helpers.
 *
 * Used with the Post/Redirect/Get pattern:
 *   - store.php / update.php / delete.php save a message (or validation errors
 *     plus the submitted values), then redirect.
 *   - The next page shows the message once and (for forms) refills the fields.
 *
 * Require this file BEFORE any HTML is sent so the session can start.
 */

if (!function_exists('flash_start')) {

    function flash_start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /** Queue a one-off message: type is success, danger, warning or info. */
    function flash_add(string $type, string $message): void
    {
        flash_start();
        $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
    }

    /** Queue validation errors and the submitted values for refilling a form. */
    function flash_errors(array $errors, array $old = []): void
    {
        flash_start();
        $_SESSION['flash_errors'] = array_values($errors);
        $_SESSION['flash_old']    = $old;
    }

    /** Return (and clear) the submitted values saved by flash_errors(). */
    function flash_old(): array
    {
        flash_start();

        $old = $_SESSION['flash_old'] ?? [];
        unset($_SESSION['flash_old']);

        return is_array($old) ? $old : [];
    }

    /**
     * Reduce submitted track rows to plain strings so they can be stored safely
     * in the session and sent back to the form.
     */
    function flash_clean_tracks($tracks, array $fields): array
    {
        $clean = [];

        if (!is_array($tracks)) {
            return $clean;
        }

        foreach (array_slice($tracks, 0, 50) as $track) {
            if (!is_array($track)) {
                continue;
            }

            $row = [];

            foreach ($fields as $field) {
                $row[$field] = isset($track[$field]) && is_scalar($track[$field])
                    ? (string) $track[$field]
                    : '';
            }

            $clean[] = $row;
        }

        return $clean;
    }

    /** Print any queued messages and errors, then clear them. */
    function flash_render(): void
    {
        flash_start();

        $messages = $_SESSION['flash_messages'] ?? [];
        $errors   = $_SESSION['flash_errors'] ?? [];

        unset($_SESSION['flash_messages'], $_SESSION['flash_errors']);

        $allowed = ['success', 'danger', 'warning', 'info'];

        foreach ($messages as $flash) {
            $type = in_array($flash['type'] ?? '', $allowed, true) ? $flash['type'] : 'info';
            $auto = $type === 'success' ? ' data-autodismiss' : '';

            echo '<div class="alert alert-' . $type . '" role="status"' . $auto . '>'
                . e($flash['message'] ?? '')
                . '</div>';
        }

        if (!empty($errors)) {
            echo '<div class="alert alert-danger" role="alert">';
            echo '<strong>Please fix the following ' . (count($errors) === 1 ? 'problem' : 'problems') . ':</strong>';
            echo '<ul class="alert-list">';

            foreach ($errors as $error) {
                echo '<li>' . e((string) $error) . '</li>';
            }

            echo '</ul></div>';
        }
    }
}

// Start the session as soon as this file is loaded (before any output).
flash_start();