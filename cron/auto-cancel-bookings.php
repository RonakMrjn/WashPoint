<?php
require_once('../includes/config.php');

try {
    // Get all pending bookings that have expired
    $sql = "SELECT id, bookingId, user_id, fullName, mobileNumber 
            FROM tblcarwashbooking 
            WHERE status = 'Pending' 
            AND expiryDate < NOW()";
    
    $query = $dbh->prepare($sql);
    $query->execute();
    $expiredBookings = $query->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($expiredBookings)) {
        // Update expired bookings to cancelled status
        $sql = "UPDATE tblcarwashbooking 
                SET status = 'Cancelled', 
                    adminRemark = 'Automatically cancelled due to expiry (14 days)' 
                WHERE status = 'Pending' 
                AND expiryDate < NOW()";
        
        $query = $dbh->prepare($sql);
        $query->execute();

        // Log the cancellations
        foreach ($expiredBookings as $booking) {
            error_log(sprintf(
                "Auto-cancelled booking ID: %s for user %s (ID: %d). Contact: %s",
                $booking['bookingId'],
                $booking['fullName'],
                $booking['user_id'],
                $booking['mobileNumber']
            ));
        }
    }
} catch (PDOException $e) {
    error_log("Error in auto-cancel-bookings.php: " . $e->getMessage());
}
?> 