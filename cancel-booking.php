<?php
session_start();
require_once('includes/config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to cancel bookings.";
    header("Location: login.php");
    exit();
}

// Check if booking ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid booking ID.";
    header("Location: my-bookings.php");
    exit();
}

$booking_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

try {
    // Verify that the booking belongs to the user and can be cancelled
    $sql = "SELECT * FROM tblcarwashbooking 
            WHERE id = :id AND user_id = :user_id 
            AND status NOT IN ('Completed', 'Cancelled', 'Rejected')";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $booking_id, PDO::PARAM_INT);
    $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $query->execute();
    
    $booking = $query->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        throw new Exception("Booking not found or cannot be cancelled.");
    }

    // Update booking status to cancelled
    $sql = "UPDATE tblcarwashbooking SET status = 'Cancelled', lastUpdationDate = :lastUpdationDate 
            WHERE id = :id AND user_id = :user_id";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $booking_id, PDO::PARAM_INT);
    $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $query->bindParam(':lastUpdationDate', date('Y-m-d H:i:s'), PDO::PARAM_STR);
    
    if ($query->execute()) {
        $_SESSION['success'] = "Booking cancelled successfully.";
    } else {
        throw new Exception("Failed to cancel booking. Please try again.");
    }
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    error_log("Cancel booking error: " . $e->getMessage());
}

header("Location: my-bookings.php");
exit();
?> 