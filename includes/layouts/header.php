
<?php
/**
 * Shared application header.
 * Starts the HTML document and application layout.
 */

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/icons.php';

$pageTitle = $pageTitle ?? 'Dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Chinook Management System">
    <meta name="theme-color" content="#F5F8F6" id="theme-color-meta">

    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>

    <link rel="icon"
          href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8E%B5%3C/text%3E%3C/svg%3E">

    <script>
        // Apply the saved theme before the page is displayed.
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
</head>

<body>

<div class="app-layout">
