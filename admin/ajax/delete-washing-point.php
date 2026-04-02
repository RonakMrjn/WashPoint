<?php
require_once('../../includes/config.php');
require_once('../../includes/check-admin.php');

header('Content-Type: application/json');

try {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    
    if ($id <= 0) {
        throw new Exception('Invalid washing point ID');
    }
    
    // Check if washing point exists
    $checkSql = "SELECT id FROM tblwashingpoints WHERE id = :id";
    $checkQuery = $dbh->prepare($checkSql);
    $checkQuery->bindParam(':id', $id, PDO::PARAM_INT);
    $checkQuery->execute();
    
    if (!$checkQuery->fetch()) {
        throw new Exception('Washing point not found');
    }
    
    // Check if washing point has any active bookings
    $bookingSql = "SELECT COUNT(*) as bookingCount FROM tblbookings WHERE washingPointId = :id AND status IN ('pending', 'confirmed')";
    $bookingQuery = $dbh->prepare($bookingSql);
    $bookingQuery->bindParam(':id', $id, PDO::PARAM_INT);
    $bookingQuery->execute();
    $bookingCount = $bookingQuery->fetch(PDO::FETCH_ASSOC)['bookingCount'];
    
    if ($bookingCount > 0) {
        throw new Exception('Cannot delete washing point with active bookings');
    }
    
    // Start transaction
    $dbh->beginTransaction();
    
    try {
        // Delete associated services first
        $sql = "DELETE FROM tblwashingpointservices WHERE washingPointId = :id";
        $query = $dbh->prepare($sql);
        $query->bindParam(':id', $id, PDO::PARAM_INT);
        $query->execute();
        
        // Delete washing point
        $sql = "DELETE FROM tblwashingpoints WHERE id = :id";
        $query = $dbh->prepare($sql);
        $query->bindParam(':id', $id, PDO::PARAM_INT);
        $query->execute();
        
        // Commit transaction
        $dbh->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Washing point deleted successfully'
        ]);
    } catch (Exception $e) {
        // Rollback transaction on error
        $dbh->rollBack();
        error_log("Error in delete-washing-point.php: " . $e->getMessage());
        throw $e;
    }
} catch (Exception $e) {
    error_log("Error in delete-washing-point.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 