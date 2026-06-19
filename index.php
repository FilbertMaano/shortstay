<?php
session_start();

if (!isset($_SESSION['user_type'])) {
    header('Location: login.php');
    exit;
}

switch ($_SESSION['user_type']) {
    case 'host':
        header('Location: host.php');
        exit;
    case 'guest':
        header('Location: guest.php');
        exit;
    case 'admin':
        header('Location: admin.php');
        exit;
    default:
        header('Location: login.php');
        exit;
}
