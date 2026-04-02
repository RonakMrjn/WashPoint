<?php
require_once('../../includes/config.php');
require_once('../../includes/check-admin.php');

header('Content-Type: application/json');

try {
    $washingPointId = $_GET['washingPointId'] ?? 0;
    
    if (!$washingPointId) {
        throw new Exception('Washing point ID is required');
    }
    
    // Get services for the washing point
    $sql = "SELECT * FROM tblwashingpointservices WHERE washingPointId = :id ORDER BY id";
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $washingPointId, PDO::PARAM_INT);
    $query->execute();
    
    $services = $query->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'services' => $services
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 