<?php

// Helper functions for admin dashboard

/**
 * Format a number as currency.
 */
function formatCurrency($amount)
{
    if ($amount === null || $amount === '') {
        return 'Rs 0.00';
    }
    return 'Rs ' . number_format((float)$amount, 2);
}

/**
 * Get booking statistics from tblcarwashbooking.
 */
function getBookingStats(PDO $dbh)
{
    $stats = [
        'today' => 0,
        'total_revenue' => 0,
        'pending' => 0,
        'confirmed' => 0,
        'completed' => 0,
        'cancelled' => 0,
    ];

    // Today's bookings
    $stmt = $dbh->prepare("SELECT COUNT(*) FROM tblcarwashbooking WHERE washDate = CURDATE()");
    $stmt->execute();
    $stats['today'] = (int)$stmt->fetchColumn();

    // Total revenue (sum of price)
    $stmt = $dbh->prepare("SELECT SUM(price) FROM tblcarwashbooking");
    $stmt->execute();
    $stats['total_revenue'] = (float)($stmt->fetchColumn() ?: 0);

    // Status counts (map existing statuses to buckets)
    $statusMap = [
        'pending' => ['New'],
        'confirmed' => ['In Process'],
        'completed' => ['Completed'],
        'cancelled' => ['Rejected', 'Cancelled']
    ];

    foreach ($statusMap as $key => $statuses) {
        $placeholders = implode(',', array_fill(0, count($statuses), '?'));
        $stmt = $dbh->prepare("SELECT COUNT(*) FROM tblcarwashbooking WHERE status IN ($placeholders)");
        $stmt->execute($statuses);
        $stats[$key] = (int)$stmt->fetchColumn();
    }

    return $stats;
}

/**
 * Get recent bookings with joined metadata.
 */
function getRecentBookings(PDO $dbh, $limit = 5)
{
    $sql = "SELECT b.*, 
                   u.full_name AS customer_name,
                   w.washingPointName AS washing_point_name
            FROM tblcarwashbooking b
            LEFT JOIN users u ON b.user_id = u.id
            LEFT JOIN tblwashingpoints w ON b.carWashPoint = w.id
            ORDER BY b.postingDate DESC
            LIMIT :limit";
    $stmt = $dbh->prepare($sql);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

/**
 * Get active services count.
 */
function getActiveServicesCount(PDO $dbh)
{
    $stmt = $dbh->prepare("SELECT COUNT(*) FROM tblwashingpointservices WHERE status = 1");
    $stmt->execute();
    return (int)$stmt->fetchColumn();
}

