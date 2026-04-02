<?php
session_start();
require_once('includes/config.php');

header('Content-Type: application/json');

if (!isset($_POST['washingPoint']) || !isset($_POST['washDate']) || !isset($_POST['washTime'])) {
    echo json_encode(['error' => 'Missing required parameters']);
    exit;
}

$washingPoint = $_POST['washingPoint'];
$washDate = $_POST['washDate'];
$washTime = $_POST['washTime'];

try {
    // Get washing point capacity
    $stmt = $dbh->prepare("SELECT capacity FROM tblwashingpoints WHERE id = ? AND status = 1");
    $stmt->execute([$washingPoint]);
    $point = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$point) {
        echo json_encode(['error' => 'Invalid washing point']);
        exit;
    }

    // Check current bookings for the time slot
    $stmt = $dbh->prepare("
        SELECT COUNT(*) as booking_count 
        FROM tblcarwashbooking 
        WHERE carWashPoint = ? 
        AND washDate = ? 
        AND washTime = ? 
        AND status != 'Cancelled'
    ");
    $stmt->execute([$washingPoint, $washDate, $washTime]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $isAvailable = $result['booking_count'] < $point['capacity'];

    echo json_encode([
        'available' => $isAvailable,
        'current_bookings' => $result['booking_count'],
        'capacity' => $point['capacity']
    ]);

} catch (PDOException $e) {
    error_log("Database error in check-availability.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error occurred']);
} 