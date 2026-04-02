<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

try {
    // Validate required fields
    $required_fields = ['washingPointName', 'washingPointAddress', 'contactNumber', 'status', 'latitude', 'longitude'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            throw new Exception("$field is required");
        }
    }

    // Validate phone number format
    if (!preg_match('/^[0-9+\-\s()]{10,15}$/', $_POST['contactNumber'])) {
        throw new Exception("Invalid phone number format");
    }

    // Validate coordinates
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        throw new Exception("Invalid coordinates");
    }

    // Validate status
    $status = intval($_POST['status']);
    if ($status !== 0 && $status !== 1) {
        throw new Exception("Invalid status value");
    }

    // Start transaction
    $dbh->beginTransaction();

    try {
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            // Update existing washing point
            $stmt = $dbh->prepare("
                UPDATE tblwashingpoints 
                SET washingPointName = ?, 
                    washingPointAddress = ?, 
                    contactNumber = ?, 
                    status = ?, 
                    latitude = ?, 
                    longitude = ? 
                WHERE id = ?
            ");
            $result = $stmt->execute([
                $_POST['washingPointName'],
                $_POST['washingPointAddress'],
                $_POST['contactNumber'],
                $_POST['status'],
                $latitude,
                $longitude,
                $_POST['id']
            ]);
        } else {
            // Insert new washing point
            $stmt = $dbh->prepare("
                INSERT INTO tblwashingpoints 
                (washingPointName, washingPointAddress, contactNumber, status, latitude, longitude) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([
                $_POST['washingPointName'],
                $_POST['washingPointAddress'],
                $_POST['contactNumber'],
                $_POST['status'],
                $latitude,
                $longitude
            ]);
        }

        if (!$result) {
            throw new Exception("Error saving washing point: " . implode(' | ', $stmt->errorInfo()));
        }

        // Commit transaction
        $dbh->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Washing point saved successfully'
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $dbh->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage() . (isset($stmt) ? ' | SQL: ' . $stmt->queryString . ' | Error: ' . implode(' | ', $stmt->errorInfo()) : '')
    ]);
}

// Close connection (PDO will close automatically at script end) 