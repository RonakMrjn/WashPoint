<?php
require_once('../includes/session.php');
require_once('../includes/config.php');

// Clear all session variables (both admin and user)
session_unset();

// Destroy the session
session_destroy();

// Start a new session for the redirect
session_start();

// Redirect to admin login page
header("Location: login.php");
exit();
?> 