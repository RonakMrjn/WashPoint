<?php
require_once('../../includes/config.php');
require_once('../../includes/check-admin.php');

header('Content-Type: application/json');

try {
    $washingPointId = $_POST['washingPointId'] ?? 0;
    $services = json_decode($_POST['services'], true) ?? [];
    
    if (!$washingPointId) {
        throw new Exception('Washing point ID is required');
    }
    
    if (empty($services)) {
        throw new Exception('At least one service is required');
    }
    
    // Start transaction
    $dbh->beginTransaction();
    
    try {
        // Delete existing services
        $sql = "DELETE FROM tblwashingpointservices WHERE washingPointId = :id";
        $query = $dbh->prepare($sql);
        $query->bindParam(':id', $washingPointId, PDO::PARAM_INT);
        $query->execute();
        
        // Insert new services
        $sql = "INSERT INTO tblwashingpointservices (washingPointId, serviceName, serviceDescription, price, duration, status) 
                VALUES (:washingPointId, :serviceName, :serviceDescription, :price, :duration, 1)";
        $query = $dbh->prepare($sql);
        
        foreach ($services as $service) {
            $query->bindParam(':washingPointId', $washingPointId, PDO::PARAM_INT);
            $query->bindParam(':serviceName', $service['serviceName'], PDO::PARAM_STR);
            $query->bindParam(':serviceDescription', $service['serviceDescription'], PDO::PARAM_STR);
            $query->bindParam(':price', $service['price'], PDO::PARAM_STR);
            $query->bindParam(':duration', $service['duration'], PDO::PARAM_INT);
            $query->execute();
        }
        
        // Commit transaction
        $dbh->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Services saved successfully'
        ]);
    } catch (Exception $e) {
        // Rollback transaction on error
        $dbh->rollBack();
        throw $e;
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 