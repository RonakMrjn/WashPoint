<?php
require_once('includes/session.php');
require_once('includes/config.php');

// Get about us content
$sql = "SELECT detail from tblpages where type='aboutus'";
$query = $dbh->prepare($sql);
$query->execute();
$result = $query->fetch(PDO::FETCH_OBJ);
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Wash Point | About Us</title>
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
            .about-content-modern {
                background: #ffffff;
                padding: 60px;
                border-radius: 12px;
                box-shadow: 0 4px 20px rgba(91, 127, 166, 0.12);
                margin-top: 40px;
            }
            
            .about-content-modern h2 {
                font-size: 36px;
                margin-bottom: 25px;
                color: #5B7FA6;
            }
            
            .about-content-modern p {
                font-size: 16px;
                line-height: 1.8;
                color: #475569;
                margin-bottom: 20px;
            }
            
            .about-content-modern ul {
                list-style: none;
                padding: 0;
                margin-top: 30px;
            }
            
            .about-content-modern ul li {
                padding: 12px 0;
                font-size: 16px;
                color: #475569;
                border-bottom: 1px solid #E2E8F0;
            }
            
            .about-content-modern ul li:last-child {
                border-bottom: none;
            }
            
            .about-content-modern ul li i {
                color: #22C55E;
                margin-right: 12px;
                font-size: 18px;
            }
            
            @media (max-width: 768px) {
                .about-content-modern {
                    padding: 40px 30px;
                }
            }
        </style>
    </head>

    <body>
        <?php include_once('includes/header.php');?>
        
        <!-- Page Header Start -->
        <div class="page-header">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <h2>About Us</h2>
                    </div>
                    <div class="col-12">
                        <a href="index.php">Home</a>
                        <a href="about.php">About Us</a>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page Header End -->
        
        <!-- About Start - Modern Layout -->
        <div class="about" style="padding: 80px 0;">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="about-content-modern">
                            <?php if ($result && isset($result->detail)) {
                                echo '<div class="about-detail-content">' . $result->detail . '</div>';
                            } else { ?>
                                <div class="alert alert-warning" style="border-radius: 12px; padding: 20px;">
                                    <i class="fas fa-info-circle"></i> About Us information is currently unavailable. Please check back later.
                                </div>
                            <?php } ?>
                            
                            <div style="margin-top: 50px; padding-top: 40px; border-top: 2px solid #E2E8F0;">
                                <h3 style="font-size: 28px; margin-bottom: 25px; color: #1E293B;">Why Choose Us?</h3>
                                <div class="row">
                                    <div class="col-md-6">
                                        <ul>
                                            <li><i class="fas fa-check-circle"></i> Professional & Experienced Team</li>
                                            <li><i class="fas fa-check-circle"></i> Eco-Friendly Products</li>
                                            <li><i class="fas fa-check-circle"></i> Latest Equipment & Technology</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <ul>
                                            <li><i class="fas fa-check-circle"></i> Affordable Pricing</li>
                                            <li><i class="fas fa-check-circle"></i> Quick Service</li>
                                            <li><i class="fas fa-check-circle"></i> Customer Satisfaction Guaranteed</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- About End -->

        <?php include_once('includes/footer.php');?>

        <!-- JavaScript Libraries -->
        <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
        <script src="lib/easing/easing.min.js"></script>
        <script src="lib/owlcarousel/owl.carousel.min.js"></script>
        <script src="lib/waypoints/waypoints.min.js"></script>
        <script src="lib/counterup/counterup.min.js"></script>
        
        <!-- Contact Javascript File -->
        <script src="mail/jqBootstrapValidation.min.js"></script>
        <script src="mail/contact.js"></script>

        <!-- Template Javascript -->
        <script src="js/main.js"></script>
    </body>
</html>
