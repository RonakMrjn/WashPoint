<?php
session_start();
require_once('includes/config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to update bookings.";
    header("Location: login.php");
    exit();
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = "Invalid request method.";
    header("Location: my-bookings.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;

if ($booking_id <= 0) {
    $_SESSION['error'] = "Invalid booking ID.";
    header("Location: my-bookings.php");
    exit();
}

try {
    // Verify that the booking belongs to the user and can be edited
    $sql = "SELECT * FROM tblcarwashbooking 
            WHERE id = :id AND user_id = :user_id 
            AND status NOT IN ('Completed', 'Cancelled', 'Rejected')";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $booking_id, PDO::PARAM_INT);
    $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $query->execute();
    $existingBooking = $query->fetch(PDO::FETCH_ASSOC);
    
    if (!$existingBooking) {
        $_SESSION['error'] = "Booking not found or cannot be edited.";
        header("Location: my-bookings.php");
        exit();
    }

    // Validate washing point
    $carWashPoint = isset($_POST['carWashPoint']) ? (int)$_POST['carWashPoint'] : 0;
    $sql = "SELECT id FROM tblwashingpoints WHERE id = :id AND status = 1";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $carWashPoint, PDO::PARAM_INT);
    $query->execute();
    
    if (!$query->fetch()) {
        $_SESSION['error'] = "Invalid washing point selected.";
        header("Location: edit-booking.php?id=" . $booking_id);
        exit();
    }

    // Validate service
    $serviceId = isset($_POST['serviceId']) ? (int)$_POST['serviceId'] : 0;
    $sql = "SELECT id, price, duration FROM tblwashingpointservices 
            WHERE id = :id AND washingPointId = :washingPointId AND status = 1";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $serviceId, PDO::PARAM_INT);
    $query->bindParam(':washingPointId', $carWashPoint, PDO::PARAM_INT);
    $query->execute();
    
    $service = $query->fetch(PDO::FETCH_ASSOC);
    if (!$service) {
        $_SESSION['error'] = "Invalid service selected.";
        header("Location: edit-booking.php?id=" . $booking_id);
        exit();
    }

    // Validate other inputs
    $washDate = filter_var($_POST['washDate'], FILTER_SANITIZE_STRING);
    $washTime = filter_var($_POST['washTime'], FILTER_SANITIZE_STRING);
    $carNumber = trim($_POST['carNumber'] ?? 'N/A');
    $carModel = trim($_POST['carModel'] ?? 'N/A');
    $message = filter_var($_POST['message'] ?? '', FILTER_SANITIZE_STRING);

    if (empty($carNumber)) $carNumber = 'N/A';
    if (empty($carModel)) $carModel = 'N/A';

    // Validate date and time
    $bookingDateTime = new DateTime($washDate . ' ' . $washTime);
    $now = new DateTime(); // Current date and time
    
    // Check if booking datetime is in the past
    if ($bookingDateTime <= $now) {
        $_SESSION['error'] = "Please select a future date and time for booking. You cannot book appointments in the past.";
        header("Location: edit-booking.php?id=" . $booking_id);
        exit();
    }
    
    $maxBookingDate = (clone $now)->modify('+7 days')->setTime(23, 59, 59);

    if ($bookingDateTime > $maxBookingDate) {
        $_SESSION['error'] = "Bookings can only be made up to 7 days in advance.";
        header("Location: edit-booking.php?id=" . $booking_id);
        exit();
    }

    // Check if the time is within business hours (8 AM to 9 PM)
    $hour = (int)$bookingDateTime->format('H');
    if ($hour < 8 || $hour >= 21) {
        $_SESSION['error'] = "Please select a time between 8:00 AM and 9:00 PM.";
        header("Location: edit-booking.php?id=" . $booking_id);
        exit();
    }

    // Check for overlapping bookings (excluding current booking)
    $startTime = clone $bookingDateTime;
    $endTime = clone $bookingDateTime;
    $endTime->modify('+' . $service['duration'] . ' minutes');

    $sql = "SELECT COUNT(*) FROM tblcarwashbooking 
            WHERE carWashPoint = :carWashPoint 
            AND washDate = :washDate
            AND id != :bookingId
            AND status NOT IN ('Cancelled', 'Completed')
            AND (
                (washTime <= :endTime AND DATE_ADD(washTime, INTERVAL duration MINUTE) >= :startTime)
            )";
    
    $query = $dbh->prepare($sql);
    $query->bindParam(':carWashPoint', $carWashPoint, PDO::PARAM_INT);
    $query->bindParam(':washDate', $washDate, PDO::PARAM_STR);
    $query->bindParam(':bookingId', $booking_id, PDO::PARAM_INT);
    $query->bindParam(':startTime', $startTime->format('H:i:s'), PDO::PARAM_STR);
    $query->bindParam(':endTime', $endTime->format('H:i:s'), PDO::PARAM_STR);
    $query->execute();
    
    if ($query->fetchColumn() > 0) {
        $_SESSION['error'] = "This time slot is already booked. Please select a different time.";
        header("Location: edit-booking.php?id=" . $booking_id);
        exit();
    }

    // Update booking
    $sql = "UPDATE tblcarwashbooking SET
                carWashPoint = :carWashPoint,
                serviceId = :serviceId,
                washDate = :washDate,
                washTime = :washTime,
                message = :message,
                price = :price,
                duration = :duration,
                carNumber = :carNumber,
                carModel = :carModel,
                lastUpdationDate = :lastUpdationDate,
                expiryDate = :expiryDate
            WHERE id = :id AND user_id = :user_id";

    $query = $dbh->prepare($sql);
    $query->bindParam(':carWashPoint', $carWashPoint, PDO::PARAM_INT);
    $query->bindParam(':serviceId', $serviceId, PDO::PARAM_INT);
    $query->bindParam(':washDate', $washDate, PDO::PARAM_STR);
    $query->bindParam(':washTime', $washTime, PDO::PARAM_STR);
    $query->bindParam(':message', $message, PDO::PARAM_STR);
    $query->bindParam(':price', $service['price'], PDO::PARAM_STR);
    $query->bindParam(':duration', $service['duration'], PDO::PARAM_INT);
    $query->bindParam(':carNumber', $carNumber, PDO::PARAM_STR);
    $query->bindParam(':carModel', $carModel, PDO::PARAM_STR);
    $query->bindParam(':lastUpdationDate', date('Y-m-d H:i:s'), PDO::PARAM_STR);
    $query->bindParam(':expiryDate', (clone $bookingDateTime)->modify('+14 days')->format('Y-m-d H:i:s'), PDO::PARAM_STR);
    $query->bindParam(':id', $booking_id, PDO::PARAM_INT);
    $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    
    if ($query->execute()) {
        $_SESSION['success'] = "Booking updated successfully!";
        header('Location: my-bookings.php');
        exit();
    } else {
        throw new Exception("Failed to update booking.");
    }
} catch (Exception $e) {
    error_log("Booking update error: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while updating your booking. Please try again.";
    header("Location: edit-booking.php?id=" . $booking_id);
    exit();
}
?>

