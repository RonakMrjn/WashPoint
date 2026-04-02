<?php error_reporting(0);
include('includes/config.php');

if(isset($_POST['submit']))
{
    $name=$_POST['name'];
    $email=$_POST['email'];   
    $contactNumber=$_POST['contactNumber'];
    $subject=$_POST['subject'];
    $message=$_POST['message'];

    if(empty($subject)) {
        echo "<script>alert('Subject is required.');</script>";
    } else if (!preg_match('/^[0-9]{10}$/', $contactNumber)) {
        echo "<script>alert('Invalid phone number. It must be 10 digits.');</script>";
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Invalid email format.');</script>";
    }
    else {
        $sql="INSERT INTO tblenquiry(FullName,email,contactNumber,Subject,message) VALUES(:name,:email,:contactNumber,:subject,:message)";
        $query = $dbh->prepare($sql);
        $query->bindParam(':name',$name,PDO::PARAM_STR);
        $query->bindParam(':email',$email,PDO::PARAM_STR);
        $query->bindParam(':contactNumber',$contactNumber,PDO::PARAM_STR);
        $query->bindParam(':subject',$subject,PDO::PARAM_STR);
        $query->bindParam(':message',$message,PDO::PARAM_STR);
        $query->execute();
        $lastInsertId = $dbh->lastInsertId();
        if($lastInsertId)
        {
         echo "<script>alert('Query sent successfully');</script>";
         echo "<script>window.location.href ='contact.php'</script>";
        }
        else 
        {
         echo "<script>alert('Something went wrong. Please try again.');</script>";
        }
    }
}

    ?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Wash Point | Contact Us</title>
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
            .contact {
                padding: 80px 0;
            }
            
            .contact-info-card {
                height: 100%;
                border-radius: 12px;
                padding: 40px;
                box-shadow: 0 4px 20px rgba(91, 127, 166, 0.12);
                transition: all 0.3s ease;
            }
            
            .contact-info-card:hover {
                transform: translateY(-3px);
                box-shadow: 0 6px 24px rgba(91, 127, 166, 0.15);
            }
            
            .contact-form-card {
                background: #ffffff;
                padding: 50px;
                border-radius: 12px;
                box-shadow: 0 4px 20px rgba(91, 127, 166, 0.12);
                height: 100%;
            }
            
            .contact-form-card .form-control {
                border-radius: 8px;
                padding: 16px 20px;
                border: 2px solid #D1D9E0;
                margin-bottom: 20px;
                transition: all 0.3s ease;
            }
            
            .contact-form-card .form-control:focus {
                border-color: #5B7FA6;
                box-shadow: 0 0 0 3px rgba(91, 127, 166, 0.1);
            }
            
            .contact-form-card textarea {
                min-height: 150px;
                resize: vertical;
            }
            
            @media (max-width: 991px) {
                .contact-form-card {
                    margin-top: 40px;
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
                        <h2>Contact Us</h2>
                    </div>
                    <div class="col-12">
                        <a href="index.php">Home</a>
                        <a href="contact.php">Contact</a>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page Header End -->
        
        
        <!-- Contact Start - Modern Side-by-Side Layout -->
        <div class="contact">
            <div class="container">
                <div class="section-header text-center">
                    <p>Get In Touch</p>
                    <h2>Contact for any query</h2>
                    <p style="max-width: 600px; margin: 20px auto 0; color: #475569; font-size: 16px;">
                        We're here to help! Reach out to us with any questions or concerns.
                    </p>
                </div>
                <div class="row" style="margin-top: 60px;">
                    <?php 
                    $sql = "SELECT * from tblpages where type='contact'";
                    $query = $dbh -> prepare($sql);
                    $query->execute();
                    $results=$query->fetchAll(PDO::FETCH_OBJ);
                    foreach($results as $result)
                    {       
                    ?>
                    <div class="col-lg-5 col-md-12">
                        <div class="contact-info contact-info-card">
                            <h2 style="margin-bottom: 35px; font-size: 28px;">Quick Contact Info</h2>

                            <div class="contact-info-item" style="margin-bottom: 30px; padding: 25px; background: rgba(91, 127, 166, 0.05); border-radius: 16px; transition: all 0.3s ease;">
                                <div style="display: flex; align-items: flex-start;">
                                    <div class="contact-info-icon" style="flex-shrink: 0;">
                                        <i class="fa fa-map-marker-alt"></i>
                                    </div>
                                    <div class="contact-info-text" style="padding-left: 20px;">
                                        <h3 style="margin-bottom: 8px; font-size: 18px;">Address</h3>
                                        <p style="margin: 0; color: #475569; line-height: 1.6;"><?php echo htmlspecialchars($result->detail); ?></p>
                                    </div>
                                </div>
                            </div>

                            <div class="contact-info-item" style="margin-bottom: 30px; padding: 25px; background: rgba(91, 127, 166, 0.05); border-radius: 16px; transition: all 0.3s ease;">
                                <div style="display: flex; align-items: flex-start;">
                                    <div class="contact-info-icon" style="flex-shrink: 0;">
                                        <i class="far fa-clock"></i>
                                    </div>
                                    <div class="contact-info-text" style="padding-left: 20px;">
                                        <h3 style="margin-bottom: 8px; font-size: 18px;">Opening Hour</h3>
                                        <p style="margin: 0; color: #475569; line-height: 1.6;"><?php echo htmlspecialchars($result->openignHrs); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="contact-info-item" style="margin-bottom: 30px; padding: 25px; background: rgba(91, 127, 166, 0.05); border-radius: 16px; transition: all 0.3s ease;">
                                <div style="display: flex; align-items: flex-start;">
                                    <div class="contact-info-icon" style="flex-shrink: 0;">
                                        <i class="fa fa-phone-alt"></i>
                                    </div>
                                    <div class="contact-info-text" style="padding-left: 20px;">
                                        <h3 style="margin-bottom: 8px; font-size: 18px;">Call Us</h3>
                                        <p style="margin: 0; color: #475569; line-height: 1.6;">+<?php echo htmlspecialchars($result->phoneNumber); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="contact-info-item" style="padding: 25px; background: rgba(91, 127, 166, 0.05); border-radius: 16px; transition: all 0.3s ease;">
                                <div style="display: flex; align-items: flex-start;">
                                    <div class="contact-info-icon" style="flex-shrink: 0;">
                                        <i class="far fa-envelope"></i>
                                    </div>
                                    <div class="contact-info-text" style="padding-left: 20px;">
                                        <h3 style="margin-bottom: 8px; font-size: 18px;">Email Us</h3>
                                        <p style="margin: 0; color: #475569; line-height: 1.6;"><?php echo htmlspecialchars($result->emailId); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php } ?>
                    
                    <div class="col-lg-7 col-md-12">
                        <div class="contact-form-card">
                            <h3 style="font-size: 28px; margin-bottom: 30px; color: #1E293B;">Send us a Message</h3>
                            <div id="success"></div>
                            <form name="sentMessage" id="contactForm" method="post">
                                <div class="form-group">
                                    <label style="font-weight: 600; color: #2d3748; margin-bottom: 8px; display: block;">
                                        <i class="fas fa-user" style="margin-right: 8px; color: #5B7FA6;"></i>Your Name
                                    </label>
                                    <input type="text" class="form-control" id="name" placeholder="Enter your full name" required="required" name="name" />
                                </div>
                                
                                <div class="form-group">
                                    <label style="font-weight: 600; color: #2d3748; margin-bottom: 8px; display: block;">
                                        <i class="fas fa-envelope" style="margin-right: 8px; color: #5B7FA6;"></i>Your Email
                                    </label>
                                    <input type="email" class="form-control" id="email" placeholder="Enter your email address" name="email" required="required" />
                                </div>
                                
                                <div class="form-group">
                                    <label style="font-weight: 600; color: #2d3748; margin-bottom: 8px; display: block;">
                                        <i class="fas fa-phone" style="margin-right: 8px; color: #5B7FA6;"></i>Your Phone
                                    </label>
                                    <input type="text" class="form-control" id="contactNumber" placeholder="Enter your phone number" required="required" name="contactNumber" />
                                </div>

                                
                                <div class="form-group">
                                    <label style="font-weight: 600; color: #2d3748; margin-bottom: 8px; display: block;">
                                        <i class="fas fa-tag" style="margin-right: 8px; color: #5B7FA6;"></i>Subject
                                    </label>
                                    <input type="text" class="form-control" id="subject" placeholder="What is this regarding?" required="required" name="subject" />
                                </div>
                                
                                <div class="form-group">
                                    <label style="font-weight: 600; color: #2d3748; margin-bottom: 8px; display: block;">
                                        <i class="fas fa-comment" style="margin-right: 8px; color: #5B7FA6;"></i>Message
                                    </label>
                                    <textarea class="form-control" id="message" placeholder="Tell us more about your inquiry..." required="required" name="message"></textarea>
                                </div>
                                
                                <div style="margin-top: 30px;">
                                    <button class="btn btn-custom" type="submit" id="sendMessageButton" name="submit" style="width: 100%; padding: 16px;">
                                        <i class="fas fa-paper-plane" style="margin-right: 8px;"></i>Send Message
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Contact End -->


        <!-- Footer Start -->
<?php include_once('includes/footer.php');?>

        <!-- JavaScript Libraries -->
        <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
        <script src="lib/easing/easing.min.js"></script>
        <script src="lib/owlcarousel/owl.carousel.min.js"></script>
        <script src="lib/waypoints/waypoints.min.js"></script>
        <script src="lib/counterup/counterup.min.js"></script>
        
        <!-- Contact Javascript File -->
   <!--  -->

        <!-- Template Javascript -->
        <script src="js/main.js"></script>
        <script>
            document.getElementById('contactForm').addEventListener('submit', function(event) {
                var contactNumber = document.getElementById('contactNumber').value;
                if (!/^[0-9]{10}$/.test(contactNumber)) {
                    alert('Please enter a valid 10-digit phone number.');
                    event.preventDefault();
                }
            });
        </script>
    </body>
</html>
