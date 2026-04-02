<?php
require_once '../../includes/config.php';

header('Content-Type: application/json');

try {
    // Validate required fields
    $required_fields = ['full_name', 'email', 'phone', 'password', 'role', 'status'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            throw new Exception("$field is required");
        }
    }

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $status = $_POST['status'];
    $username = explode('@', $email)[0];

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
    }

    // Validate phone (10-15 digits, allow +, -, space, ())
    if (!preg_match('/^[0-9+\-\s()]{10,15}$/', $phone)) {
        throw new Exception("Invalid phone number format");
    }

    // Validate password length
    if (strlen($password) < 6) {
        throw new Exception("Password must be at least 6 characters long");
    }

    // Check for duplicate email
    $stmt = $dbh->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        throw new Exception("Email already exists");
    }

    // Check for duplicate username
    $stmt = $dbh->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->rowCount() > 0) {
        $username = $username . rand(100, 999);
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $dbh->prepare("INSERT INTO users (username, email, password, full_name, phone, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $role, $status]);

    if (!$result) {
        throw new Exception("Error saving user: " . implode(' | ', $stmt->errorInfo()));
    }

    echo json_encode([
        'success' => true,
        'message' => 'User saved successfully'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 