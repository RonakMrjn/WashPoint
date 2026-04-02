<div class="footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="footer-contact">
                    <h2>Get In Touch</h2>
                    <?php 
                    $sql = "SELECT * from tblpages where type='contact'";
                    $query = $dbh->prepare($sql);
                    $query->execute();
                    $results = $query->fetch(PDO::FETCH_OBJ);
                    if ($results) {
                    ?>
                    <p><i class="fa fa-map-marker-alt"></i><?php echo htmlentities($results->detail); ?></p>
                    <p><i class="fa fa-phone-alt"></i>+<?php echo htmlentities($results->phoneNumber); ?></p>
                    <p><i class="fa fa-envelope"></i><?php echo htmlentities($results->emailId); ?></p>
                    <p><i class="fa fa-clock"></i><?php echo htmlentities($results->openignHrs); ?></p>
                    <?php } ?>
                    <div class="footer-social">
                        <a class="btn" href=""><i class="fab fa-twitter"></i></a>
                        <a class="btn" href=""><i class="fab fa-facebook-f"></i></a>
                        <a class="btn" href=""><i class="fab fa-youtube"></i></a>
                        <a class="btn" href=""><i class="fab fa-instagram"></i></a>
                        <a class="btn" href=""><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="footer-link">
                    <h2>Popular Links</h2>
                    <a href="about.php">About Us</a>
                    <a href="contact.php">Contact Us</a>
                    <a href="washing-plans.php">Washing Plans</a>
                    <a href="location.php">Washing Points</a>
                    <?php if (isset($_SESSION['user_id'])) { ?>
                    <a href="my-bookings.php">My Bookings</a>
                    <?php } else { ?>
                    <a href="login.php">Login</a>
                    <?php } ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="footer-newsletter">
                    <h2>Newsletter</h2>
                    <form action="subscribe.php" method="post">
                        <input class="form-control" placeholder="Full Name" name="fullname" type="text" required>
                        <input class="form-control" placeholder="Email" name="email" type="email" required>
                        <button class="btn btn-custom" type="submit" name="subscribe">Submit</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="container copyright">
        <p>&copy; <a href="#">Wash Point</a>, All Right Reserved.</p>
    </div>
</div>
<!-- Footer End -->
        <!-- Back to top button -->
        <a href="#" class="back-to-top"><i class="fa fa-chevron-up"></i></a>
        
        <!-- Pre Loader -->
        <div id="loader" class="show">
            <div class="loader"></div>
        </div>