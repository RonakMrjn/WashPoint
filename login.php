<?php
require_once('includes/session.php');
require_once('includes/config.php');

// If user is already logged in, redirect to appropriate page
if (isLoggedIn()) {
    if (isset($_GET['redirect'])) {
        header("Location: " . $_GET['redirect']);
    } else {
        header("Location: index.php");
    }
    exit();
}

$error = '';

// Check for login attempts
if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
    if (isset($_SESSION['last_attempt_time']) && (time() - $_SESSION['last_attempt_time'] < LOGIN_TIMEOUT)) {
        $error = 'Too many login attempts. Please try again later.';
    } else {
        // Reset attempts if timeout has passed
        $_SESSION['login_attempts'] = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password';
        } else {
            try {
                // Validate email format
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address';
                } else {
                    // Try to find user by email
                    $stmt = $dbh->prepare("SELECT * FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, $user['password'])) {
                        // Reset login attempts on successful login
                        $_SESSION['login_attempts'] = 0;
                        
                        // Clear any existing admin session to prevent conflicts
                        unset($_SESSION['alogin']);
                        unset($_SESSION['admin_id']);
                        unset($_SESSION['admin_name']);
                        
                        // Set user session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['name'] = $user['full_name'];
                        $_SESSION['type'] = 'user';
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['user_email'] = $user['email'];
                        
                        // Regenerate session ID for security
                        session_regenerate_id(true);
                        
                        if (isset($_GET['redirect'])) {
                            header("Location: " . $_GET['redirect']);
                        } else {
                            header("Location: index.php");
                        }
                        exit();
                    } else {
                        // Increment login attempts
                        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                        $_SESSION['last_attempt_time'] = time();
                        
                        $error = 'Invalid email or password';
                    }
                }
            } catch (PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $error = 'An error occurred. Please try again later.';
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Wash Point</title>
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
        /* Unique Teal/Orange Login Page Styling */
        * {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        .login-wrapper {
            min-height: 100vh;
            background: linear-gradient(135deg, #E0F2FE 0%, #FEF3C7 50%, #F0F9FF 100%);
            padding: 60px 15px;
            position: relative;
        }

        .login-wrapper::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(6, 182, 212, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(249, 115, 22, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }

        .login-container {
            max-width: 440px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(6, 182, 212, 0.15);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .login-header {
            background: linear-gradient(135deg, #06B6D4 0%, #8B5CF6 100%);
            color: white;
            padding: 40px 40px;
            text-align: center;
            border-bottom: 4px solid #F97316;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .login-header h3 {
            margin: 0;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 0.5px;
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .login-header p {
            margin: 10px 0 0 0;
            font-size: 15px;
            font-weight: 400;
            opacity: 0.95;
            position: relative;
            z-index: 1;
        }

        .login-body {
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

        .btn-login {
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

        .btn-login:hover {
            background: #4A6B8F;
            border-color: #5B7FA6;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(91, 127, 166, 0.45);
            color: white;
        }

        .btn-login:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(91, 127, 166, 0.3);
        }

        .btn-login span {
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

        .login-footer {
            text-align: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #E2E8F0;
        }

        .login-footer p {
            margin: 10px 0;
            color: #475569;
            font-size: 14px;
            font-weight: 400;
        }

        .login-footer a {
            background: linear-gradient(135deg, #06B6D4 0%, #F97316 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .login-footer a:hover {
            -webkit-text-fill-color: #06B6D4;
            text-decoration: none;
            transform: translateX(3px);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .login-wrapper {
                padding: 40px 15px;
            }

            .login-header {
                padding: 28px 24px;
            }

            .login-header h3 {
                font-size: 24px;
            }

            .login-body {
                padding: 32px 24px;
            }

            .login-container {
                max-width: 100%;
            }
        }

        @media (max-width: 576px) {
            .login-header h3 {
                font-size: 22px;
            }

            .form-control {
                height: 44px;
                font-size: 14px;
            }

            .login-body {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>
    <?php include('includes/header.php'); ?>
    
    <div class="login-wrapper">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <h3><i class="fas fa-sign-in-alt"></i> User Login</h3>
                    <p>Welcome back! Please login to your account</p>
                </div>
                <div class="login-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="loginForm">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="Enter your email address">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password</label>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Enter your password">
                        </div>
                        
                        <button type="submit" class="btn btn-login">
                            <span><i class="fas fa-sign-in-alt"></i> Login</span>
                        </button>
                    </form>
                    
                    <div class="login-footer">
                        <p>Don't have an account? <a href="register.php"><i class="fas fa-user-plus"></i> Register here</a></p>
                        <p><a href="admin/login.php" class="text-muted"><i class="fas fa-user-shield"></i> Admin Login</a></p>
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