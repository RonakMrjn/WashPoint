<?php
require_once('../includes/session.php');
require_once('../includes/config.php');

// If admin is already logged in, redirect to admin dashboard
if (isset($_SESSION['alogin'])) {
    header("Location: index.php");
    exit();
}

// If user is logged in, warn them and ask to logout first
if (isset($_SESSION['user_id']) && (!isset($_SESSION['type']) || $_SESSION['type'] !== 'admin')) {
    $userLoggedIn = true;
} else {
    $userLoggedIn = false;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            $stmt = $dbh->prepare("SELECT * FROM admin WHERE UserName = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            // Default admin credentials check
            if ($username === 'admin' && $password === 'admin123') {
                // If this is the first login with default credentials, update the password hash
                $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
                $update_stmt = $dbh->prepare("UPDATE admin SET Password = ? WHERE UserName = 'admin'");
                $update_stmt->execute([$hashed_password]);
                
                // Clear any existing user session to prevent conflicts
                unset($_SESSION['user_id']);
                unset($_SESSION['name']);
                unset($_SESSION['email']);
                unset($_SESSION['user_name']);
                unset($_SESSION['user_email']);
                
                // Set admin session variables
                $_SESSION['alogin'] = 'admin';
                $_SESSION['admin_id'] = $admin['id'] ?? 1;
                $_SESSION['user_id'] = $admin['id'] ?? 1; // Keep for backward compatibility
                $_SESSION['type'] = 'admin';
                $_SESSION['admin_name'] = 'admin';
                
                // Regenerate session ID for security
                session_regenerate_id(true);
                
                header("Location: index.php");
                exit();
            }
            // Regular password verification
            else if ($admin && password_verify($password, $admin['Password'])) {
                // Clear any existing user session to prevent conflicts
                unset($_SESSION['user_id']);
                unset($_SESSION['name']);
                unset($_SESSION['email']);
                unset($_SESSION['user_name']);
                unset($_SESSION['user_email']);
                
                // Set admin session variables
                $_SESSION['alogin'] = $admin['UserName'];
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['user_id'] = $admin['id']; // Keep for backward compatibility
                $_SESSION['type'] = 'admin';
                $_SESSION['admin_name'] = $admin['UserName'];
                
                // Regenerate session ID for security
                session_regenerate_id(true);
                
                header("Location: index.php");
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Create admin user if it doesn't exist
try {
    $stmt = $dbh->prepare("SELECT COUNT(*) FROM admin WHERE UserName = 'admin'");
    $stmt->execute();
    $adminExists = $stmt->fetchColumn();

    if (!$adminExists) {
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $dbh->prepare("INSERT INTO admin (UserName, Password) VALUES ('admin', ?)");
        $stmt->execute([$hashed_password]);
    }
} catch (PDOException $e) {
    // Silently handle the error
    error_log("Error creating admin user: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Car Wash System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
        .admin-login-container {
            max-width: 420px;
            margin: 100px auto;
        }
        .admin-login-card {
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            border: 1px solid #E5E7EB;
        }
        .admin-login-header {
            background: #5B7FA6;
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 24px;
            border-bottom: 3px solid #4A6B8F;
        }
        .admin-login-btn {
            background: #5B7FA6;
            border: 2px solid #4A6B8F;
            color: white;
            font-weight: 600;
            padding: 12px 24px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(91, 127, 166, 0.35);
            width: 100%;
        }
        .admin-login-btn:hover {
            background: #4A6B8F;
            border-color: #5B7FA6;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(91, 127, 166, 0.45);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-login-container">
            <div class="card admin-login-card">
                <div class="admin-login-header text-center">
                    <h3>Admin Login</h3>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($userLoggedIn): ?>
                        <div class="alert alert-warning">
                            <strong>Notice:</strong> You are currently logged in as a regular user. 
                            Logging in as admin will end your user session. 
                            <a href="../logout.php" class="alert-link">Logout from user account first</a>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary admin-login-btn">Login</button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-3">
                        <a href="../index.php" class="text-muted">Back to Home</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 