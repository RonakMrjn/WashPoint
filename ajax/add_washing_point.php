<?php
session_start();
require_once('../includes/config.php');

header('Content-Type: application/json');

// Check if user is logged in (admin or regular user)
if (!isset($_SESSION['alogin']) && !isset($_SESSION['user_id']) && (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin')) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to submit a washing point']);
    exit;
}

try {
    // Validate required fields
    if (!isset($_POST['name']) || empty($_POST['name'])) {
        throw new Exception('Washing Point Name is required');
    }
    
    if (!isset($_POST['address']) || empty($_POST['address'])) {
        throw new Exception('Address is required');
    }
    
    if (!isset($_POST['contact']) || empty($_POST['contact'])) {
        throw new Exception('Contact Number is required');
    }
    
    if (!isset($_POST['latitude']) || empty($_POST['latitude'])) {
        throw new Exception('Latitude is required. Please click on the map to select a location.');
    }
    
    if (!isset($_POST['longitude']) || empty($_POST['longitude'])) {
        throw new Exception('Longitude is required. Please click on the map to select a location.');
    }
    
    // Validate coordinates
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    
    if ($latitude < -90 || $latitude > 90) {
        throw new Exception('Invalid latitude value');
    }
    
    if ($longitude < -180 || $longitude > 180) {
        throw new Exception('Invalid longitude value');
    }
    
    // Sanitize inputs
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $contact = trim($_POST['contact']);
    $openingHours = isset($_POST['hours']) ? trim($_POST['hours']) : '8:00 AM - 9:00 PM';
    
    // Validate phone number format (more flexible)
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $contact)) {
        throw new Exception('Invalid contact number format');
    }
    
    // Insert into tblwashingpoints table
    // Status 1 = active/approved, 0 = pending approval
    // User submissions need admin approval
    $status = 0; // Set to pending approval
    
    $sql = "INSERT INTO tblwashingpoints 
            (washingPointName, washingPointAddress, contactNumber, latitude, longitude, status) 
            VALUES (:name, :address, :contact, :latitude, :longitude, :status)";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':name', $name, PDO::PARAM_STR);
    $stmt->bindParam(':address', $address, PDO::PARAM_STR);
    $stmt->bindParam(':contact', $contact, PDO::PARAM_STR);
    $stmt->bindParam(':latitude', $latitude, PDO::PARAM_STR);
    $stmt->bindParam(':longitude', $longitude, PDO::PARAM_STR);
    $stmt->bindParam(':status', $status, PDO::PARAM_INT);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Washing point submitted successfully! It is pending admin approval and will be available after approval.'
        ]);
    } else {
        throw new Exception('Error saving washing point to database');
    }
    
} catch (PDOException $e) {
    error_log("Database error in add_washing_point.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
