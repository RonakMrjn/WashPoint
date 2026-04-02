<?php
require_once '../../includes/config.php';

header('Content-Type: application/json');

try {
    // Validate required fields
    $required_fields = ['id', 'full_name', 'email', 'phone', 'role', 'status'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            throw new Exception("$field is required");
        }
    }

    $id = intval($_POST['id']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $username = explode('@', $email)[0];
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
    }

    // Validate phone (10-15 digits, allow +, -, space, ())
    if (!preg_match('/^[0-9+\-\s()]{10,15}$/', $phone)) {
        throw new Exception("Invalid phone number format");
    }

    // Check for duplicate email (exclude current user)
    $stmt = $dbh->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->rowCount() > 0) {
        throw new Exception("Email already exists");
    }

    // Check for duplicate username (exclude current user)
    $stmt = $dbh->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $id]);
    if ($stmt->rowCount() > 0) {
        $username = $username . rand(100, 999);
    }

    // If password is provided and not empty, hash it and update
    if (!empty($password)) {
        if (strlen($password) < 6) {
            throw new Exception("Password must be at least 6 characters long");
        }
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $dbh->prepare("UPDATE users SET username=?, email=?, password=?, full_name=?, phone=?, role=?, status=? WHERE id=?");
        $result = $stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $role, $status, $id]);
    } else {
        // Update without changing password
        $stmt = $dbh->prepare("UPDATE users SET username=?, email=?, full_name=?, phone=?, role=?, status=? WHERE id=?");
        $result = $stmt->execute([$username, $email, $full_name, $phone, $role, $status, $id]);
    }

    if (!$result) {
        throw new Exception("Error updating user: " . implode(' | ', $stmt->errorInfo()));
    }

    echo json_encode([
        'success' => true,
        'message' => 'User updated successfully'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 