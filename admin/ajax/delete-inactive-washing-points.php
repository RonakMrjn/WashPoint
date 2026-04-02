<?php
require_once('../../includes/config.php');
require_once('../../includes/check-admin.php');

header('Content-Type: application/json');

try {
    // Delete ALL washing points for a fresh start
    $sql = "DELETE FROM tblwashingpoints";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $deleted = $stmt->rowCount();

    echo json_encode([
        'success' => true,
        'message' => "Deleted $deleted washing point(s). Table is now empty."
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 