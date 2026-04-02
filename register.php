<?php
require_once('includes/session.php');
require_once('includes/config.php');

// If user is already logged in, redirect to appropriate page
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    // Username logic removed, only email is used for uniqueness

    // Validation
    if (empty($email) || empty($password) || empty($confirm_password) || empty($full_name) || empty($phone)) {
        $error = "All fields are required!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d]{8,}$/', $password)) {
        $error = "Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one number.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Phone number must be exactly 10 digits!";
    } else {
        try {
            // First, ensure the users table exists (without username)
            $create_table_sql = "CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                full_name VARCHAR(100) NOT NULL,
                phone VARCHAR(20) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            $dbh->exec($create_table_sql);

            // Check if email already exists
            $stmt = $dbh->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $error = "Email already exists!";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                // Insert new user
                $stmt = $dbh->prepare("INSERT INTO users (email, password, full_name, phone) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$email, $hashed_password, $full_name, $phone])) {
                    $success = "Registration successful! You can now login with your email and password.";
                    // Clear form data
                    $email = $full_name = $phone = $address = '';
                } else {
                    $error = "Error inserting user: " . implode(", ", $stmt->errorInfo());
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            error_log("Registration error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Wash Point</title>
    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Font - Poppins for modern, unique look -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"> 
    
    <!-- CSS Libraries -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="lib/flaticon/font/flaticon.css" rel="stylesheet">
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    
    <style>
        /* Unique Teal/Orange Registration Page Styling */
        * {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        .register-wrapper {
            min-height: 100vh;
            background: #F5F7FA;
            padding: 60px 15px;
            position: relative;
        }

        .register-container {
            max-width: 580px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .register-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(6, 182, 212, 0.15);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .register-header {
            background: #5B7FA6;
            color: white;
            padding: 40px 40px;
            text-align: center;
            border-bottom: 3px solid #4A6B8F;
            position: relative;
        }

        .register-header h3 {
            margin: 0;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 0.5px;
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .register-header p {
            margin: 10px 0 0 0;
            font-size: 15px;
            font-weight: 400;
            opacity: 0.95;
            position: relative;
            z-index: 1;
        }

        .register-body {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            font-weight: 500;
            color: #2d3748;
            margin-bottom: 8px;
            display: block;
            font-size: 14px;
            letter-spacing: -0.2px;
        }

        .form-group label i {
            margin-right: 8px;
            color: #5B7FA6;
            width: 18px;
        }

        .form-control {
            height: 52px;
            border: 2px solid #D1D9E0;
            border-radius: 8px;
            padding: 14px 18px;
            font-size: 15px;
            font-weight: 400;
            transition: all 0.3s ease;
            background: #ffffff;
            color: #1E293B;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .form-control:hover {
            border-color: #B8C5D1;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .form-control:focus {
            border-color: #5B7FA6;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(91, 127, 166, 0.15), 0 2px 8px rgba(91, 127, 166, 0.2);
            outline: none;
            transform: translateY(-1px);
        }

        .form-control::placeholder {
            color: #94A3B8;
            font-weight: 400;
            opacity: 1;
        }

        textarea.form-control {
            height: 100px;
            resize: vertical;
            padding-top: 12px;
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
        }

        .form-text {
            font-size: 12px;
            margin-top: 6px;
            color: #6b7280;
            font-weight: 400;
        }

        .btn-register {
            background: #5B7FA6;
            color: white;
            border: 2px solid #4A6B8F;
            padding: 16px 36px;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 0.5px;
            border-radius: 8px;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 12px rgba(91, 127, 166, 0.35);
            cursor: pointer;
            position: relative;
        }

        .btn-register:hover {
            background: #4A6B8F;
            border-color: #5B7FA6;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(91, 127, 166, 0.45);
            color: white;
        }

        .btn-register:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(91, 127, 166, 0.3);
        }

        .btn-register span {
            position: relative;
        }

        .alert {
            border-radius: 6px;
            border: none;
            padding: 14px 18px;
            margin-bottom: 24px;
            font-weight: 500;
            font-size: 14px;
        }

        .alert-danger {
            background: #FEE2E2;
            color: #991B1B;
            border-left: 4px solid #EF4444;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
        }

        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border-left: 4px solid #22C55E;
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.15);
        }

        .register-footer {
            text-align: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
        }

        .register-footer p {
            margin: 0;
            color: #6b7280;
            font-size: 14px;
            font-weight: 400;
        }

        .register-footer a {
            color: #5B7FA6;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .register-footer a:hover {
            color: #4A6B8F;
            text-decoration: none;
            transform: translateX(3px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .register-wrapper {
                padding: 40px 15px;
            }

            .register-header {
                padding: 28px 24px;
            }

            .register-header h3 {
                font-size: 24px;
            }

            .register-body {
                padding: 32px 24px;
            }

            .register-container {
                max-width: 100%;
            }
        }

        @media (max-width: 576px) {
            .register-header h3 {
                font-size: 22px;
            }

            .form-control {
                height: 44px;
                font-size: 14px;
            }

            .register-body {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>
    <?php include('includes/header.php'); ?>
    
    <div class="register-wrapper">
        <div class="register-container">
            <div class="register-card">
                <div class="register-header">
                    <h3><i class="fas fa-user-plus"></i> Create Account</h3>
                    <p>Join us today and get started with premium car wash services</p>
                </div>
                <div class="register-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post" action="" id="registerForm">
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required placeholder="Enter your email address">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password</label>
                            <input type="password" name="password" class="form-control" required placeholder="Create a strong password" minlength="6">
                            <small class="form-text">Password must be at least 8 characters long</small>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required placeholder="Confirm your password">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo isset($full_name) ? htmlspecialchars($full_name) : ''; ?>" required placeholder="Enter your full name">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" name="phone" class="form-control" pattern="[0-9]{10}" title="Please enter exactly 10 digits" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" required placeholder="Enter 10-digit phone number">
                            <small class="form-text">Enter your 10-digit phone number without any spaces or special characters</small>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> Address (Optional)</label>
                            <textarea name="address" class="form-control" placeholder="Enter your address"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-register">
                            <span><i class="fas fa-user-plus"></i> Create Account</span>
                        </button>
                    </form>
                    
                    <div class="register-footer">
                        <p>Already have an account? <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include('includes/footer.php'); ?>
    
    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/counterup/counterup.min.js"></script>
    
    <!-- Template Javascript -->
    <script src="js/main.js"></script>
</body>
</html>