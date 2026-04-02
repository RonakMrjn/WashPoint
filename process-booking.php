<?php
session_start();
require_once('includes/config.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: book-now.php');
    exit();
}

try {
    // Validate washing point
    $carWashPoint = isset($_POST['carWashPoint']) ? (int)$_POST['carWashPoint'] : 0;
    $selectedService = isset($_POST['selected_service']) ? (int)$_POST['selected_service'] : 0;

    // Verify washing point exists and is active
    $sql = "SELECT id FROM tblwashingpoints WHERE id = :id AND status = 1";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $carWashPoint, PDO::PARAM_INT);
    $query->execute();
    
    if (!$query->fetch()) {
        $_SESSION['error'] = "Invalid washing point selected.";
        header('Location: book-now.php');
        exit();
    }

    // Verify service exists and belongs to the selected washing point
    $sql = "SELECT id, price, duration FROM tblwashingpointservices 
            WHERE id = :id AND washingPointId = :washingPointId AND status = 1";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $selectedService, PDO::PARAM_INT);
    $query->bindParam(':washingPointId', $carWashPoint, PDO::PARAM_INT);
    $query->execute();
    
    $service = $query->fetch(PDO::FETCH_ASSOC);
    if (!$service) {
        $_SESSION['error'] = "Invalid service selected.";
        header('Location: book-now.php');
        exit();
    }

    // Validate other inputs
    $fullName = filter_var($_POST['fullName'], FILTER_SANITIZE_STRING);
    $phone = filter_var($_POST['phone'], FILTER_SANITIZE_STRING);
    $washDate = filter_var($_POST['bookingDate'], FILTER_SANITIZE_STRING);
    $washTime = filter_var($_POST['bookingTime'], FILTER_SANITIZE_STRING);
    $message = filter_var($_POST['message'], FILTER_SANITIZE_STRING);

    // Validate date and time
    $bookingDateTime = new DateTime($washDate . ' ' . $washTime);
    $now = new DateTime(); // Current date and time
    
    // Check if booking datetime is in the past
    if ($bookingDateTime <= $now) {
        $_SESSION['error'] = "Please select a future date and time for booking. You cannot book appointments in the past.";
        header('Location: book-now.php');
        exit();
    }
    
    $maxBookingDate = (clone $now)->modify('+7 days')->setTime(23, 59, 59);

    if ($bookingDateTime > $maxBookingDate) {
        $_SESSION['error'] = "Bookings can only be made up to 7 days in advance.";
        header('Location: book-now.php');
        exit();
    }

    // Check if the time is within business hours (8 AM to 9 PM)
    $hour = (int)$bookingDateTime->format('H');
    if ($hour < 8 || $hour >= 21) {
        $_SESSION['error'] = "Please select a time between 8:00 AM and 9:00 PM.";
        header('Location: book-now.php');
        exit();
    }

    // Check for overlapping bookings
    $startTime = clone $bookingDateTime;
    $endTime = clone $bookingDateTime;
    $endTime->modify('+' . $service['duration'] . ' minutes');

    $sql = "SELECT COUNT(*) FROM tblcarwashbooking 
            WHERE carWashPoint = :carWashPoint 
            AND washDate = :washDate
            AND status NOT IN ('Cancelled', 'Completed')
            AND (
                (washTime <= :endTime AND DATE_ADD(washTime, INTERVAL duration MINUTE) >= :startTime)
            )";
    
    $query = $dbh->prepare($sql);
    $query->bindParam(':carWashPoint', $carWashPoint, PDO::PARAM_INT);
    $query->bindParam(':washDate', $washDate, PDO::PARAM_STR);
    $query->bindParam(':startTime', $startTime->format('H:i:s'), PDO::PARAM_STR);
    $query->bindParam(':endTime', $endTime->format('H:i:s'), PDO::PARAM_STR);
    $query->execute();
    
    if ($query->fetchColumn() > 0) {
        $_SESSION['error'] = "This time slot is already booked. Please select a different time.";
        header('Location: book-now.php');
        exit();
    }

    // Generate booking ID
    $bookingId = time() . rand(1000, 9999);

    // Get car number and model from form (with defaults if not provided)
    $carNumber = trim($_POST['carNumber'] ?? 'N/A');
    $carModel = trim($_POST['carModel'] ?? 'N/A');
    
    // Ensure values are not empty
    if (empty($carNumber)) $carNumber = 'N/A';
    if (empty($carModel)) $carModel = 'N/A';
    
    // Insert booking
    $sql = "INSERT INTO tblcarwashbooking (
                bookingId, serviceId, carWashPoint, fullName, mobileNumber, 
                washDate, washTime, message, status, price, duration, user_id,
                postingDate, expiryDate, carNumber, carModel
            ) VALUES (
                :bookingId, :serviceId, :carWashPoint, :fullName, :mobileNumber, 
                :washDate, :washTime, :message, :status, :price, :duration, :userId,
                :postingDate, :expiryDate, :carNumber, :carModel
            )";

    $query = $dbh->prepare($sql);
    $query->bindParam(':bookingId', $bookingId, PDO::PARAM_STR);
    $query->bindParam(':serviceId', $selectedService, PDO::PARAM_INT);
    $query->bindParam(':carWashPoint', $carWashPoint, PDO::PARAM_INT);
    $query->bindParam(':fullName', $fullName, PDO::PARAM_STR);
    $query->bindParam(':mobileNumber', $phone, PDO::PARAM_STR);
    $query->bindParam(':washDate', $washDate, PDO::PARAM_STR);
    $query->bindParam(':washTime', $washTime, PDO::PARAM_STR);
    $query->bindParam(':message', $message, PDO::PARAM_STR);
    $query->bindValue(':status', 'Pending', PDO::PARAM_STR);
    $query->bindParam(':price', $service['price'], PDO::PARAM_STR);
    $query->bindParam(':duration', $service['duration'], PDO::PARAM_INT);
    $query->bindParam(':userId', $_SESSION['user_id'], PDO::PARAM_INT);
    $query->bindParam(':postingDate', date('Y-m-d H:i:s'), PDO::PARAM_STR);
    $query->bindParam(':expiryDate', (clone $bookingDateTime)->modify('+14 days')->format('Y-m-d H:i:s'), PDO::PARAM_STR);
    $query->bindParam(':carNumber', $carNumber, PDO::PARAM_STR);
    $query->bindParam(':carModel', $carModel, PDO::PARAM_STR);

    $query->execute();
    $lastInsertId = $dbh->lastInsertId();

    if ($lastInsertId) {
        $_SESSION['success'] = "Booking successful! Your booking ID is: " . $bookingId;
        header('Location: my-bookings.php');
        exit();
    } else {
        throw new Exception("Error processing booking.");
    }
} catch (Exception $e) {
    error_log("Booking error: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while processing your booking. Please try again.";
    header('Location: book-now.php');
    exit();
}
?> 