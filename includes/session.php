<?php
// Ensure no output has been sent
if (!headers_sent()) {
    // Only set session settings and start session if no session is active
    if (session_status() === PHP_SESSION_NONE) {
        // Set session cookie parameters before starting session
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        
        session_start();
    }
}

// Regenerate session ID periodically for security
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} else if (time() - $_SESSION['created'] > 1800) { // 30 minutes
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// Check for session hijacking
if (isset($_SESSION['last_ip']) && $_SESSION['last_ip'] !== $_SERVER['REMOTE_ADDR']) {
    session_destroy();
    header("Location: login.php");
    exit();
}
$_SESSION['last_ip'] = $_SERVER['REMOTE_ADDR'];

// Check for session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 3600)) { // 1 hour
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

require_once('config.php');

// Check if user is logged in
function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get current user details if logged in
function getCurrentUser() {
    global $dbh;
    if (isUserLoggedIn()) {
        $stmt = $dbh->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return null;
}

// Login user
function loginUser($email, $password) {
    global $dbh;
    $stmt = $dbh->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
        return true;
    }
    return false;
}

// Logout user
function logoutUser() {
    session_unset();
    session_destroy();
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['alogin']);
}

// Get admin details if logged in
function getAdminUser() {
    global $dbh;
    if (isAdminLoggedIn()) {
        $stmt = $dbh->prepare("SELECT * FROM admin WHERE UserName = ?");
        $stmt->execute([$_SESSION['alogin']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return null;
}
?> 