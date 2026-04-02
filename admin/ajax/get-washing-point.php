<?php
require_once('../../includes/config.php');
require_once('../../includes/check-admin.php');

header('Content-Type: application/json');

try {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id <= 0) {
        throw new Exception('Invalid washing point ID');
    }
    
    // Get washing point details with services
    $sql = "SELECT wp.*, 
            GROUP_CONCAT(ws.serviceName) as services,
            GROUP_CONCAT(ws.price) as prices,
            GROUP_CONCAT(ws.duration) as durations,
            GROUP_CONCAT(ws.serviceDescription) as descriptions
            FROM tblwashingpoints wp
            LEFT JOIN tblwashingpointservices ws ON wp.id = ws.washingPointId
            WHERE wp.id = :id
            GROUP BY wp.id";
            
    $query = $dbh->prepare($sql);
    $query->bindParam(':id', $id, PDO::PARAM_INT);
    $query->execute();
    
    // Log the SQL query and any database errors
    error_log("SQL Query: " . $sql);
    error_log("SQL Params: id=" . $id);
    if ($query->errorCode() != '00000') {
        error_log("Database Error: " . implode(' | ', $query->errorInfo()));
    }
    
    $point = $query->fetch(PDO::FETCH_ASSOC);
    
    if (!$point) {
        throw new Exception('Washing point not found');
    }

    // Format services data
    if (!empty($point['services'])) {
        $services = explode(',', $point['services']);
        $prices = explode(',', $point['prices']);
        $durations = explode(',', $point['durations']);
        $descriptions = explode(',', $point['descriptions']);
        
        $formattedServices = [];
        foreach ($services as $index => $service) {
            $formattedServices[] = [
                'serviceName' => $service,
                'price' => $prices[$index] ?? '',
                'duration' => $durations[$index] ?? '',
                'serviceDescription' => $descriptions[$index] ?? ''
            ];
        }
        $point['formattedServices'] = $formattedServices;
    } else {
        $point['formattedServices'] = [];
    }
    
    // Remove raw concatenated fields
    unset($point['services'], $point['prices'], $point['durations'], $point['descriptions']);
    
    echo json_encode([
        'success' => true,
        'point' => $point
    ]);
} catch (Exception $e) {
    error_log("Error in get-washing-point.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 