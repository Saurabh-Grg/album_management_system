<?php

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect('dashboard/index.php');
}

redirect('login.php');