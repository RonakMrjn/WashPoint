<?php //error_reporting(0);
require_once('includes/session.php');
require_once('includes/config.php');

if(isset($_POST['book']))
{
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please login to make a booking.";
        header("Location: login.php");
        exit();
    }

    $ptype=$_POST['packagetype'];
    $wpoint=$_POST['washingpoint'];   
    $fname=$_POST['fname'];
    $mobile=$_POST['contactno'];
    $date=$_POST['washdate'];
    $time=$_POST['washtime'];
    $message=$_POST['message'];
    $carNumber = $_POST['carNumber'];
    $carModel = $_POST['carModel'];
    $status='New';
    $bno=mt_rand(100000000, 999999999);
    $user_id = $_SESSION['user_id'];

    // Fetch service info based on selected packageType and washingPoint
    $serviceSql = "SELECT id, price, duration FROM tblwashingpointservices WHERE id = :serviceId AND washingPointId = :washingPointId";
    $serviceQuery = $dbh->prepare($serviceSql);
    $serviceQuery->bindParam(':serviceId', $ptype, PDO::PARAM_INT);
    $serviceQuery->bindParam(':washingPointId', $wpoint, PDO::PARAM_INT);
    $serviceQuery->execute();
    $service = $serviceQuery->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        $_SESSION['error'] = "Invalid service selected.";
        header("Location: index.php");
        exit();
    }

    $sql="INSERT INTO tblcarwashbooking(bookingId, packageType, carWashPoint, fullName, mobileNumber, washDate, washTime, message, status, serviceId, price, duration, carNumber, carModel) VALUES(:bno, :ptype, :wpoint, :fname, :mobile, :date, :time, :message, :status, :serviceId, :price, :duration, :carNumber, :carModel)";
    $query = $dbh->prepare($sql);
    $query->bindParam(':bno', $bno, PDO::PARAM_STR);
    $query->bindParam(':ptype', $ptype, PDO::PARAM_STR);
    $query->bindParam(':wpoint', $wpoint, PDO::PARAM_STR);
    $query->bindParam(':fname', $fname, PDO::PARAM_STR);
    $query->bindParam(':mobile', $mobile, PDO::PARAM_STR);
    $query->bindParam(':date', $date, PDO::PARAM_STR);
    $query->bindParam(':time', $time, PDO::PARAM_STR);
    $query->bindParam(':message', $message, PDO::PARAM_STR);
    $query->bindParam(':status', $status, PDO::PARAM_STR);
    $query->bindParam(':serviceId', $service['id'], PDO::PARAM_INT);
    $query->bindParam(':price', $service['price'], PDO::PARAM_STR);
    $query->bindParam(':duration', $service['duration'], PDO::PARAM_INT);
    $query->bindParam(':carNumber', $carNumber, PDO::PARAM_STR);
    $query->bindParam(':carModel', $carModel, PDO::PARAM_STR);
    $query->execute();
    $lastInsertId = $dbh->lastInsertId();

    // If user_id column exists, update the record with user_id
    if($lastInsertId) {
        try {
            $sql = "UPDATE tblcarwashbooking SET user_id = :user_id WHERE id = :last_id";
            $query = $dbh->prepare($sql);
            $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $query->bindParam(':last_id', $lastInsertId, PDO::PARAM_INT);
            $query->execute();
        } catch (PDOException $e) {
            // Ignore if user_id column doesn't exist
        }
        
        $_SESSION['success'] = "Your booking was successful. Booking number is " . $bno;
        header("Location: my-bookings.php");
        exit();
    }
    else 
    {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: index.php");
        exit();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Wash Point | Home</title>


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
            /* Modern Layout Improvements */
            .about {
                padding: 80px 0;
                background: #F5F7FA;
            }
            
            .about-img {
                position: relative;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 4px 20px rgba(91, 127, 166, 0.15);
            }
            
            .about-img img {
                width: 100%;
                height: auto;
                transition: transform 0.5s ease;
            }
            
            .about-img:hover img {
                transform: scale(1.05);
            }
            
            .about-content {
                padding-left: 40px;
            }
            
            @media (max-width: 991px) {
                .about-content {
                    padding-left: 0;
                    margin-top: 40px;
                }
            }
            
            .service {
                padding: 100px 0;
                background: #ffffff;
            }
            
            .service-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 30px;
                margin-top: 60px;
            }
            
            .service-item {
                background: #ffffff;
                padding: 40px 30px;
                border-radius: 20px;
                text-align: center;
                transition: all 0.4s ease;
                border: 2px solid #E2E8F0;
                position: relative;
                overflow: hidden;
            }
            
            .service-item:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 24px rgba(91, 127, 166, 0.12);
                border-color: #5B7FA6;
            }
            
            .service-item i,
            .service-item [class^="flaticon-"] {
                position: relative;
                z-index: 1;
                display: block;
                margin-bottom: 20px;
            }
            
            .service-item h3 {
                position: relative;
                z-index: 1;
                margin-top: 20px;
            }
            
            .facts {
                padding: 80px 0;
                margin: 100px 0;
            }
            
            .facts-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 40px;
            }
            
            .facts-item {
                text-align: center;
                padding: 30px;
                background: rgba(255, 255, 255, 0.05);
                border-radius: 16px;
                transition: all 0.3s ease;
            }
            
            .facts-item:hover {
                background: rgba(255, 255, 255, 0.1);
                transform: translateY(-5px);
            }
            
            .price {
                padding: 80px 0;
                background: #ffffff;
            }
            
            .price-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
                gap: 40px;
                margin-top: 60px;
                max-width: 1200px;
                margin-left: auto;
                margin-right: auto;
            }
            
            .price-item.featured-item {
                transform: scale(1.05);
                z-index: 2;
            }
            
            @media (max-width: 991px) {
                .price-grid {
                    grid-template-columns: 1fr;
                }
                
                .price-item.featured-item {
                    transform: scale(1);
                }
            }
        </style>
    </head>

    <body>
<?php include_once('includes/header.php');?>

        <!-- Carousel Start -->
        <div class="carousel">
            <div class="container-fluid">
                <div class="owl-carousel">
                    <div class="carousel-item">
                        <div class="carousel-img">
                            <img src="img/carousel-1.jpg" alt="Image">
                        </div>
                        <div class="carousel-text">
                            <h3>Washing & Detailing</h3>
                            <h1>Keep your Car Newer</h1>
                       
                        </div>
                    </div>
                    <div class="carousel-item">
                        <div class="carousel-img">
                            <img src="img/carousel-2.jpg" alt="Image">
                        </div>
                        <div class="carousel-text">
                            <h3>Washing & Detailing</h3>
                            <h1>Quality service for you</h1>
                      
                        </div>
                    </div>
                    <div class="carousel-item">
                        <div class="carousel-img">
                            <img src="img/carousel-3.jpg" alt="Image">
                        </div>
                        <div class="carousel-text">
                            <h3>Washing & Detailing</h3>
                            <h1>Exterior & Interior Washing</h1>
                    
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Carousel End -->
        

        <!-- About Start - Modern Split Layout -->
        <div class="about">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6 col-md-6">
                        <div class="about-img">
                            <img src="img/about.jpg" alt="Professional Car Wash Services">
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-6">
                        <div class="section-header text-left">
                            <p>About Us</p>
                            <h2>Professional Car Washing & Detailing</h2>
                        </div>
                        <div class="about-content">
                            <p style="font-size: 16px; line-height: 1.8; color: #475569; margin-bottom: 30px;">
                                At Wash Point, we provide professional car washing and detailing services. Our team uses the latest equipment and eco-friendly products to ensure your vehicle looks its best. We offer a comprehensive range of services to keep your car in pristine condition.
                            </p>
                            <div class="row">
                                <div class="col-md-6">
                                    <ul style="list-style: none; padding: 0;">
                                        <li style="margin-bottom: 15px;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Seats washing</li>
                                        <li style="margin-bottom: 15px;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Vacuum cleaning</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul style="list-style: none; padding: 0;">
                                        <li style="margin-bottom: 15px;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Interior wet cleaning</li>
                                        <li style="margin-bottom: 15px;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Window wiping</li>
                                    </ul>
                                </div>
                            </div>
                            <div style="margin-top: 35px;">
                                <a class="btn btn-custom" href="about.php">Learn More</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- About End -->


        <!-- Service Start - Modern Grid Layout -->
        <div class="service">
            <div class="container">
                <div class="section-header text-center">
                    <p>What We Do?</p>
                    <h2>Premium Washing Services</h2>
                    <p style="max-width: 600px; margin: 20px auto 0; color: #475569; font-size: 16px;">
                        We offer a comprehensive range of car care services to keep your vehicle looking and performing its best.
                    </p>
                </div>
                <div class="service-grid">
                    <div class="service-item">
                        <i class="flaticon-car-wash-1"></i>
                        <h3>Exterior Washing</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Complete exterior cleaning and detailing</p>
                    </div>
                    <div class="service-item">
                        <i class="flaticon-car-wash"></i>
                        <h3>Interior Washing</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Thorough interior deep cleaning</p>
                    </div>
                    <div class="service-item">
                        <i class="flaticon-vacuum-cleaner"></i>
                        <h3>Vacuum Cleaning</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Professional vacuum service</p>
                    </div>
                    <div class="service-item">
                        <i class="flaticon-seat"></i>
                        <h3>Seats Washing</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Specialized seat cleaning</p>
                    </div>
                    <div class="service-item">
                        <i class="flaticon-car-service"></i>
                        <h3>Window Wiping</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Streak-free window cleaning</p>
                    </div>
                    <div class="service-item">
                        <i class="flaticon-car-service-2"></i>
                        <h3>Wet Cleaning</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Premium wet cleaning service</p>
                    </div>
                    <!-- <div class="service-item">
                        <i class="flaticon-car-wash"></i>
                        <h3>Oil Changing</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Expert oil change service</p>
                    </div> -->
                    <!-- <div class="service-item">
                        <i class="flaticon-brush-1"></i>
                        <h3>Brake Reparing</h3>
                        <p style="margin-top: 15px; color: #64748B; font-size: 14px;">Professional brake maintenance</p>
                    </div> -->
                </div>
            </div>
        </div>
        <!-- Service End -->
        
        
        <!-- Facts Start - Modern Grid Layout -->
        <div class="facts" data-parallax="scroll" data-image-src="img/facts.jpg">
            <div class="container">
                <div class="facts-grid">
                    <div class="facts-item">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <i class="fa fa-map-marker-alt" style="font-size: 50px; margin-bottom: 20px;"></i>
                            <div class="facts-text">
                                <h3 data-toggle="counter-up" style="font-size: 48px; margin-bottom: 10px;">5</h3>
                                <p style="font-size: 16px; margin: 0;">Service Points</p>
                            </div>
                        </div>
                    </div>
                    <div class="facts-item">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <i class="fa fa-user" style="font-size: 50px; margin-bottom: 20px;"></i>
                            <div class="facts-text">
                                <h3 data-toggle="counter-up" style="font-size: 48px; margin-bottom: 10px;">16</h3>
                                <p style="font-size: 16px; margin: 0;">Engineers & Workers</p>
                            </div>
                        </div>
                    </div>
                    <!-- <div class="facts-item">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <i class="fa fa-users" style="font-size: 50px; margin-bottom: 20px;"></i>
                            <div class="facts-text">
                                <h3 data-toggle="counter-up" style="font-size: 48px; margin-bottom: 10px;">500</h3>
                                <p style="font-size: 16px; margin: 0;">Happy Clients</p>
                            </div>
                        </div>
                    </div> -->
                    <div class="facts-item">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <i class="fa fa-check" style="font-size: 50px; margin-bottom: 20px;"></i>
                            <div class="facts-text">
                                <h3 data-toggle="counter-up" style="font-size: 48px; margin-bottom: 10px;">12</h3>
                                <p style="font-size: 16px; margin: 0;">Projects Completed</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Facts End -->
        
        
        <!-- Price Start - Modern Grid Layout -->
        <div class="price">
            <div class="container">
                <div class="section-header text-center">
                    <p>Washing Plan</p>
                    <h2>Choose Your Plan</h2>
                    <p style="max-width: 600px; margin: 20px auto 0; color: #475569; font-size: 16px;">
                        Select the perfect cleaning package that suits your needs and budget.
                    </p>
                </div>
                <div class="price-grid">
                    <div class="price-item">
                        <div class="price-header">
                            <h3>Basic Cleaning</h3>
                            <h2><span>Rs</span><strong>1000</strong><span></span></h2>
                        </div>
                        <div class="price-body">
                            <ul style="list-style: none; padding: 0;">
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Seats Washing</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Vacuum Cleaning</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Exterior Cleaning</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-times-circle" style="color: #CBD5E1; margin-right: 10px;"></i>Interior Wet Cleaning</li>
                                <li style="padding: 12px 0;"><i class="far fa-times-circle" style="color: #CBD5E1; margin-right: 10px;"></i>Window Wiping</li>
                            </ul>
                        </div>
                        <div class="price-footer">
                            <a href="washing-plans.php" class="btn btn-custom">Book Now</a>
                        </div>
                    </div>
                    <div class="price-item featured-item">
                        <div style="position: absolute; top: -15px; right: 20px; background: #5B7FA6; color: white; padding: 8px 20px; border-radius: 20px; font-size: 12px; font-weight: 500; letter-spacing: 1px;">
                            MOST POPULAR
                        </div>
                        <div class="price-header">
                            <h3>Premium Cleaning</h3>
                            <h2><span>Rs</span><strong>2000</strong><span></span></h2>
                        </div>
                        <div class="price-body">
                            <ul style="list-style: none; padding: 0;">
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Seats Washing</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Vacuum Cleaning</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Exterior Cleaning</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Interior Wet Cleaning</li>
                                <li style="padding: 12px 0;"><i class="far fa-times-circle" style="color: #CBD5E1; margin-right: 10px;"></i>Window Wiping</li>
                            </ul>
                        </div>
                        <div class="price-footer">
                            <a href="washing-plans.php" class="btn btn-custom">Book Now</a>
                        </div>
                    </div>
                    <div class="price-item">
                        <div class="price-header">
                            <h3>Complex Cleaning</h3>
                            <h2><span>Rs</span><strong>3000</strong><span></span></h2>
                        </div>
                        <div class="price-body">
                            <ul style="list-style: none; padding: 0;">
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Seats Washing</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Vacuum Cleaning</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Exterior Cleaning</li>
                                <li style="padding: 12px 0; border-bottom: 1px solid #E2E8F0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Interior Wet Cleaning</li>
                                <li style="padding: 12px 0;"><i class="far fa-check-circle" style="color: #22C55E; margin-right: 10px;"></i>Window Wiping</li>
                            </ul>
                        </div>
                        <div class="price-footer">
                            <a href="washing-plans.php" class="btn btn-custom">Book Now</a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        <!-- Price End -->
        
        


        <!-- Footer Start -->
   <?php include_once('includes/footer.php');?>
        
<!--Model-->
 <div class="modal fade" id="myModal" role="dialog">
    <div class="modal-dialog">
    
      <!-- Modal content-->
      <div class="modal-content">
        <div class="modal-header">
          <h4 class="modal-title">Car Wash Booking</h4>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="alert alert-info">
                    <p>Please <a href="login.php">login</a> to make a booking.</p>
                    <p>Don't have an account? <a href="register.php">Register here</a></p>
                </div>
            <?php else: ?>
                <form method="post" id="bookingForm" onsubmit="return validateForm()">   
                    <div class="form-group">
                        <label for="packagetype">Package Type</label>
                        <select name="packagetype" id="packagetype" required class="form-control">
                            <option value="">Select Package Type</option>
                            <option value="1">BASIC CLEANING (Rs 1000)</option>
                            <option value="2">PREMIUM CLEANING (Rs 2000)</option>
                            <option value="3">COMPLEX CLEANING(Rs 3000)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="washingpoint">Washing Point</label>
                        <select name="washingpoint" id="washingpoint" required class="form-control">
                            <option value="">Select Washing Point</option>
                            <?php 
                            $sql = "SELECT * from tblwashingpoints";
                            $query = $dbh->prepare($sql);
                            $query->execute();
                            $results = $query->fetchAll(PDO::FETCH_OBJ);
                            foreach($results as $result) { 
                            ?>  
                            <option value="<?php echo htmlentities($result->id);?>">
                                <?php echo htmlentities($result->washingPointName);?> (<?php echo htmlentities($result->washingPointAddress);?>)
                            </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="fname">Full Name</label>
                        <input type="text" name="fname" id="fname" class="form-control" required placeholder="Enter your full name">
                    </div>
                    <div class="form-group">
                        <label for="contactno">Mobile Number</label>
                        <input type="text" name="contactno" id="contactno" class="form-control" pattern="[0-9]{10}" title="10 numeric characters only" required placeholder="Enter 10-digit mobile number">
                    </div>
                    <div class="form-group">
                        <label for="carNumber">Car Number</label>
                        <input type="text" name="carNumber" id="carNumber" class="form-control" required placeholder="e.g., ABC123">
                    </div>
                    <div class="form-group">
                        <label for="carModel">Car Model</label>
                        <input type="text" name="carModel" id="carModel" class="form-control" required placeholder="e.g., Toyota Corolla">
                    </div>
                    <div class="form-group">
                        <label for="washdate">Wash Date</label>
                        <input type="date" name="washdate" id="washdate" required class="form-control" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="washtime">Wash Time</label>
                        <input type="time" name="washtime" id="washtime" required class="form-control" min="08:00" max="21:00">
                    </div>
                    <div class="form-group">
                        <label for="message">Message (Optional)</label>
                        <textarea name="message" id="message" class="form-control" placeholder="Any special instructions or message"></textarea>
                    </div>
                    <div class="form-group">
                        <input type="submit" class="btn btn-custom btn-block" name="book" value="Book Now" style="width: 100%;">
                    </div>
                </form>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
      
    </div>
  </div>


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

        <!-- Add this JavaScript code before the closing body tag -->
        <script>
        function validateForm() {
            // Get the selected date and time
            var selectedDate = new Date(document.getElementById('washdate').value);
            var selectedTime = document.getElementById('washtime').value;
            
            // Get current date and time
            var now = new Date();
            
            // Remove time portion from current date for comparison
            var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            
            // If selected date is today, check if selected time is in the past
            if (selectedDate.getTime() === today.getTime()) {
                var currentTime = now.getHours() + ':' + now.getMinutes();
                if (selectedTime < currentTime) {
                    alert('Please select a future time for today\'s booking');
                    return false;
                }
            }
            
            // Check if selected date is in the past
            if (selectedDate < today) {
                alert('Please select a future date for booking');
                return false;
            }
            
            // Check if selected time is within business hours (8:00 AM to 9:00 PM)
            var timeArr = selectedTime.split(':');
            var hour = parseInt(timeArr[0]);
            if (hour < 8 || hour >= 21) {
                alert('Please select a time between 8:00 AM and 9:00 PM');
                return false;
            }
            
            return true;
        }

        // Set min time if today is selected
        document.getElementById('washdate').addEventListener('change', function() {
            var selectedDate = new Date(this.value);
            var now = new Date();
            var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            
            if (selectedDate.getTime() === today.getTime()) {
                var hours = now.getHours();
                if (hours < 8) hours = 8;
                if (hours >= 21) {
                    alert('We are closed for today. Please select another date.');
                    this.value = '';
                    return;
                }
                var minutes = now.getMinutes();
                var currentTime = (hours < 10 ? '0' + hours : hours) + ':' + (minutes < 10 ? '0' + minutes : minutes);
                document.getElementById('washtime').min = currentTime;
            } else {
                document.getElementById('washtime').min = '08:00';
            }
            document.getElementById('washtime').max = '21:00';
        });

        // Initialize time restrictions when page loads
        window.onload = function() {
            var today = new Date();
            var dd = String(today.getDate()).padStart(2, '0');
            var mm = String(today.getMonth() + 1).padStart(2, '0');
            var yyyy = today.getFullYear();
            
            today = yyyy + '-' + mm + '-' + dd;
            document.getElementById('washdate').min = today;
            
            // Set initial time restrictions
            var hours = new Date().getHours();
            var minutes = new Date().getMinutes();
            var currentTime = (hours < 10 ? '0' + hours : hours) + ':' + (minutes < 10 ? '0' + minutes : minutes);
            document.getElementById('washtime').min = currentTime;
        }
        </script>
    </body>
</html>

