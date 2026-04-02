<?php
require_once('../includes/session.php');
require_once('../includes/config.php');

// Check if admin is logged in
if (!isset($_SESSION['alogin']) || $_SESSION['type'] !== 'admin') {
    $_SESSION['error'] = "Please login to access the admin dashboard";
    header("Location: ./login.php");
    exit();
}

// Set default admin name if not set
if (!isset($_SESSION['admin_name'])) {
    $_SESSION['admin_name'] = $_SESSION['alogin'];
}
?> 