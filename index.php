<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/core/helpers.php';

if (!is_logged_in()) {
    redirect('login.php');
}

$user = current_user();

switch ($user['role'] ?? '') {
    case 'admin':
        redirect('admin/index.php');
        break;
    case 'sales':
        redirect('sales/index.php');
        break;
    default:
        redirect('login.php');
        break;
}
