<?php
require_once('includes/config.php');

header('Content-Type: application/json');

if (!isset($_GET['point_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing point_id parameter']);
    exit;
}

$pointId = (int)$_GET['point_id'];

try {
    $sql = "SELECT * FROM tblwashingpointservices 
            WHERE washingPointId = :pointId AND status = 1 
            ORDER BY price";
    $query = $dbh->prepare($sql);
    $query->bindParam(':pointId', $pointId, PDO::PARAM_INT);
    $query->execute();
    
    $services = $query->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($services);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
    error_log("Error loading services: " . $e->getMessage());
}
?> 