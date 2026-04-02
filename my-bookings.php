<?php
session_start();
require_once('includes/config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to view your bookings.";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$bookings = [];
$error = '';

try {
    // Get user information first
    $userSql = "SELECT email, full_name, phone FROM users WHERE id = :user_id";
    $userQuery = $dbh->prepare($userSql);
    $userQuery->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $userQuery->execute();
    $userInfo = $userQuery->fetch(PDO::FETCH_ASSOC);
    
    // Try query with user_id first (modern structure)
    try {
        $sql = "SELECT b.*, w.washingPointName, w.contactNumber, w.washingPointAddress,
                       s.serviceName, s.serviceDescription
                FROM tblcarwashbooking b
                LEFT JOIN tblwashingpoints w ON b.carWashPoint = w.id
                LEFT JOIN tblwashingpointservices s ON b.serviceId = s.id
                WHERE b.user_id = :user_id
                ORDER BY b.postingDate DESC, b.washDate DESC, b.washTime DESC";
        $query = $dbh->prepare($sql);
        $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $query->execute();
        $bookings = $query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e1) {
        // If user_id column doesn't exist or query fails, try matching by user info
        if ($userInfo) {
            $sql = "SELECT b.*, w.washingPointName, w.contactNumber, w.washingPointAddress,
                           s.serviceName, s.serviceDescription
                    FROM tblcarwashbooking b
                    LEFT JOIN tblwashingpoints w ON b.carWashPoint = w.id
                    LEFT JOIN tblwashingpointservices s ON b.serviceId = s.id
                    WHERE b.fullName = :fullName OR b.mobileNumber = :phone
                    ORDER BY b.postingDate DESC, b.washDate DESC, b.washTime DESC";
            $query = $dbh->prepare($sql);
            $query->bindParam(':fullName', $userInfo['full_name'], PDO::PARAM_STR);
            $query->bindParam(':phone', $userInfo['phone'], PDO::PARAM_STR);
            $query->execute();
            $bookings = $query->fetchAll(PDO::FETCH_ASSOC);
        } else {
            throw $e1;
        }
    }
    
} catch (PDOException $e) {
    error_log("Database error in my-bookings.php: " . $e->getMessage());
    // Final fallback - simplest possible query
    try {
        $sql = "SELECT b.*, w.washingPointName, w.contactNumber 
                FROM tblcarwashbooking b
                LEFT JOIN tblwashingpoints w ON b.carWashPoint = w.id
                WHERE b.user_id = :user_id
                ORDER BY b.postingDate DESC";
        $query = $dbh->prepare($sql);
        $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $query->execute();
        $bookings = $query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e2) {
        error_log("Final fallback query failed: " . $e2->getMessage());
        $error = "";
        // Don't show error, just show empty state
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <?php include('includes/header.php'); ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>My Bookings</h2>
                    <!-- <a href="book-now.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Booking
                    </a> -->
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (empty($bookings) && !$error): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> You haven't made any bookings yet. <a href="book-now.php" class="alert-link">Book now</a> to get started!
                    </div>
                <?php elseif (!empty($bookings)): ?>
                    <div class="row">
                        <?php foreach ($bookings as $booking): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100 shadow-sm">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">Booking #<?php echo htmlspecialchars(isset($booking['bookingId']) ? $booking['bookingId'] : (isset($booking['id']) ? $booking['id'] : 'N/A')); ?></h6>
                                        <?php
                                        $status = isset($booking['status']) ? $booking['status'] : 'Unknown';
                                        $badge = 'secondary';
                                        if ($status == 'New' || $status == 'Pending') $badge = 'info';
                                        elseif ($status == 'Completed') $badge = 'success';
                                        elseif ($status == 'Rejected') $badge = 'danger';
                                        elseif ($status == 'Incomplete') $badge = 'warning';
                                        elseif ($status == 'Cancelled') $badge = 'dark';
                                        ?>
                                        <span class="badge bg-<?php echo $badge; ?>"><?php echo htmlspecialchars($status); ?></span>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-2">
                                            <strong><i class="fas fa-map-marker-alt"></i> Washing Point:</strong><br>
                                            <span><?php echo htmlspecialchars(isset($booking['washingPointName']) ? $booking['washingPointName'] : 'N/A'); ?></span>
                                            <?php if (!empty($booking['washingPointAddress'])): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($booking['washingPointAddress']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if (!empty($booking['serviceName'])): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-concierge-bell"></i> Service:</strong><br>
                                            <span><?php echo htmlspecialchars($booking['serviceName']); ?></span>
                                            <?php if (!empty($booking['serviceDescription'])): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($booking['serviceDescription']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($booking['washDate'])): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-calendar"></i> Date:</strong><br>
                                            <span><?php echo date('M d, Y', strtotime($booking['washDate'])); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($booking['washTime'])): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-clock"></i> Time:</strong><br>
                                            <span><?php echo date('h:i A', strtotime($booking['washTime'])); ?></span>
                                            <?php if (!empty($booking['duration']) && $booking['duration'] > 0): ?>
                                                <small class="text-muted"> (<?php echo $booking['duration']; ?> mins)</small>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($booking['carNumber']) && $booking['carNumber'] != 'N/A'): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-car"></i> Car:</strong><br>
                                            <span><?php echo htmlspecialchars($booking['carNumber']); ?></span>
                                            <?php if (!empty($booking['carModel']) && $booking['carModel'] != 'N/A'): ?>
                                                <span class="text-muted"> - <?php echo htmlspecialchars($booking['carModel']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($booking['price']) && $booking['price'] > 0): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-dollar-sign"></i> Price:</strong><br>
                                            <span>Rs. <?php echo number_format($booking['price'], 2); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($booking['contactNumber'])): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-phone"></i> Contact:</strong><br>
                                            <span><?php echo htmlspecialchars($booking['contactNumber']); ?></span>
                                        </div>
                                        <?php elseif (!empty($booking['mobileNumber'])): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-phone"></i> Contact:</strong><br>
                                            <span><?php echo htmlspecialchars($booking['mobileNumber']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($booking['expiryDate']) && isset($booking['status']) && ($booking['status'] == 'Pending' || $booking['status'] == 'New')): ?>
                                            <?php
                                            try {
                                                $expiryDate = new DateTime($booking['expiryDate']);
                                                $now = new DateTime();
                                                if ($expiryDate > $now) {
                                                    $interval = $now->diff($expiryDate);
                                                    if ($interval->days > 0) {
                                                        echo '<div class="mb-2"><small class="text-muted"><i class="fas fa-exclamation-circle"></i> Expires in ' . $interval->days . ' days</small></div>';
                                                    } else if ($interval->h > 0 || $interval->i > 0) {
                                                        echo '<div class="mb-2"><small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Expires soon</small></div>';
                                                    }
                                                } else {
                                                    echo '<div class="mb-2"><small class="text-danger"><i class="fas fa-times-circle"></i> Expired</small></div>';
                                                }
                                            } catch (Exception $e) {
                                                error_log("Date parsing error for booking ID " . (isset($booking['bookingId']) ? $booking['bookingId'] : 'unknown') . ": " . $e->getMessage());
                                            }
                                            ?>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($booking['message'])): ?>
                                        <div class="mb-2">
                                            <strong><i class="fas fa-comment"></i> Message:</strong><br>
                                            <small><?php echo htmlspecialchars($booking['message']); ?></small>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer bg-white">
                                        <div class="btn-group w-100" role="group">
                                            <?php 
                                            $bookingStatus = isset($booking['status']) ? $booking['status'] : '';
                                            $bookingId = isset($booking['id']) ? $booking['id'] : 0;
                                            if ($bookingStatus != 'Completed' && $bookingStatus != 'Cancelled' && $bookingStatus != 'Rejected' && $bookingId > 0): ?>
                                                <a href="edit-booking.php?id=<?php echo $bookingId; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="cancel-booking.php?id=<?php echo $bookingId; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Are you sure you want to cancel this booking?');">
                                                    <i class="fas fa-times"></i> Cancel
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled>
                                                    <i class="fas fa-lock"></i> No Actions Available
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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
    <script src="js/main.js"></script>
    <script>
        $(document).ready(function() {
            // Any additional JavaScript can go here
        });
    </script>
</body>
</html> 