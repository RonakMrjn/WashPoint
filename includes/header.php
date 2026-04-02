<?php
require_once('session.php');
require_once('config.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Wash Point - Premium Car Wash Services</title>

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Font - Poppins -->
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
        .login-btn, .register-btn, .admin-login-btn {
            padding: 10px 20px;
            border-radius: 12px;
            margin-left: 10px;
            transition: all 0.3s ease;
            color: white;
            font-weight: 600;
            letter-spacing: 0.3px;
            font-family: 'Poppins', sans-serif;
        }

        .login-btn {
            background: #5B7FA6;
            box-shadow: 0 2px 6px rgba(91, 127, 166, 0.2);
        }

        .register-btn {
            background: #6B8FB8;
            box-shadow: 0 2px 6px rgba(107, 143, 184, 0.2);
        }

        .admin-login-btn {
            background: #4A6B8F;
            box-shadow: 0 2px 6px rgba(74, 107, 143, 0.2);
        }

        .login-btn:hover, .register-btn:hover, .admin-login-btn:hover {
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }

        .login-btn:hover {
            background: #4A6B8F;
            box-shadow: 0 4px 10px rgba(91, 127, 166, 0.3);
        }

        .register-btn:hover {
            background: #5B7FA6;
            box-shadow: 0 4px 10px rgba(107, 143, 184, 0.3);
        }

        .admin-login-btn:hover {
            background: #5B7FA6;
            box-shadow: 0 4px 10px rgba(74, 107, 143, 0.3);
        }

        .dropdown-item i {
            margin-right: 8px;
            width: 20px;
            text-align: center;
            color: #5B7FA6;
        }

        .dropdown-item {
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: #5B7FA6;
            color: white;
            padding-left: 25px;
        }

        .dropdown-item:hover i {
            color: white;
        }
    </style>
</head>
<body>
    <!-- Top Bar Start -->
    <div class="top-bar">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-4 col-md-12">
                    <div class="logo">
                        <a href="index.php">
                            <h1>WASH <span>Point</span></h1>
                            <!-- <img src="img/logo.jpg" alt="Logo"> -->
                        </a>
                    </div>
                </div>

                <?php 
                try {
                    $sql = "SELECT * from tblpages where type='contact'";
                    $query = $dbh->prepare($sql);
                    $query->execute();
                    $results = $query->fetchAll(PDO::FETCH_OBJ);
                    foreach($results as $result) {       
                ?>
                <div class="col-lg-8 col-md-7 d-none d-lg-block">
                    <div class="row">
                        <div class="col-4">
                            <div class="top-bar-item">
                                <div class="top-bar-icon">
                                    <i class="far fa-clock"></i>
                                </div>
                                <div class="top-bar-text">
                                    <h3>Opening Hour</h3>
                                    <p><?php echo htmlspecialchars($result->openignHrs); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="top-bar-item">
                                <div class="top-bar-icon">
                                    <i class="fa fa-phone-alt"></i>
                                </div>
                                <div class="top-bar-text">
                                    <h3>Call Us</h3>
                                    <p>+<?php echo htmlspecialchars($result->phoneNumber); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="top-bar-item">
                                <div class="top-bar-icon">
                                    <i class="far fa-envelope"></i>
                                </div>
                                <div class="top-bar-text">
                                    <h3>Email Us</h3>
                                    <p><?php echo htmlspecialchars($result->emailId); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php 
                    }
                } catch (PDOException $e) {
                    error_log("Database error in header.php: " . $e->getMessage());
                }
                ?>
            </div>
        </div>
    </div>
    <!-- Top Bar End -->

    <!-- Nav Bar Start -->
    <div class="nav-bar">
        <div class="container">
            <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
                <div class="container">
                    <a class="navbar-brand" href="index.php">Wash Point</a>
                    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav mr-auto">
                            <li class="nav-item">
                                <a class="nav-link" href="index.php">Home</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="washing-plans.php">Washing Plans</a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link" href="location.php">Location</a>
                            </li>
                            
                            <li class="nav-item">
                                <a class="nav-link" href="about.php">About</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="contact.php">Contact</a>
                            </li>
                        </ul>
                        <ul class="navbar-nav">
                            <?php if (isset($_SESSION['user_id']) || isset($_SESSION['alogin'])): ?>
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown">
                                        <i class="fas fa-user-circle"></i>
                                        <?php 
                                        if (isset($_SESSION['alogin'])) {
                                            echo htmlspecialchars($_SESSION['alogin']);
                                        } elseif (isset($_SESSION['full_name'])) {
                                            echo htmlspecialchars($_SESSION['full_name']);
                                        } elseif (isset($_SESSION['email'])) {
                                            echo htmlspecialchars($_SESSION['email']);
                                        } else {
                                            echo "User";
                                        }
                                        ?>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <?php if (isset($_SESSION['alogin']) || (isset($_SESSION['role']) && $_SESSION['role'] == 'admin')): ?>
                                            <a class="dropdown-item" href="admin/index.php">
                                                <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!isset($_SESSION['alogin'])): ?>
                                            <a class="dropdown-item" href="my-bookings.php">
                                                <i class="fas fa-calendar-check"></i> My Bookings
                                            </a>
                                            <a class="dropdown-item" href="my-enquiries.php">
                                                <i class="fas fa-envelope"></i> My Enquiries
                                            </a>
                                            <a class="dropdown-item" href="change-password.php">
                                                <i class="fas fa-key"></i> Change Password
                                            </a>
                                        <?php endif; ?>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="<?php echo isset($_SESSION['alogin']) ? 'admin/logout.php' : 'logout.php'; ?>">
                                            <i class="fas fa-sign-out-alt"></i> Logout
                                        </a>
                                    </div>
                                </li>
                            <?php else: ?>
                                <li class="nav-item">
                                    <a class="nav-link login-btn" href="login.php">
                                        <i class="fas fa-sign-in-alt"></i> Login
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link register-btn" href="register.php">
                                        <i class="fas fa-user-plus"></i> Register
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link admin-login-btn" href="admin/login.php">
                                        <i class="fas fa-user-shield"></i> Admin Login
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </nav>
        </div>
    </div>
    <!-- Nav Bar End -->

</body>
</html>
