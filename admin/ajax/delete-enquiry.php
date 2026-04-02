<?php
require_once('../../includes/config.php');

header('Content-Type: application/json');

try {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id <= 0) {
        throw new Exception('Invalid enquiry ID');
    }

    // Delete enquiry
    $stmt = $dbh->prepare("DELETE FROM tblenquiry WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 