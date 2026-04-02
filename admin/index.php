<?php
$pageTitle = "Dashboard Overview";
require_once('includes/check-admin.php');
require_once('includes/header.php');

// Initialize variables
$recentBookings = [];
$recentEnquiries = [];
$totalBookings = 0;
$totalWashingPoints = 0;
$totalEnquiries = 0;
$totalUsers = 0;

try {
    // Get total counts
    $sql = "SELECT COUNT(*) as count FROM tblcarwashbooking";
    $query = $dbh->prepare($sql);
    $query->execute();
    $result = $query->fetch(PDO::FETCH_ASSOC);
    $totalBookings = $result['count'] ?? 0;

    $sql = "SELECT COUNT(*) as count FROM tblwashingpoints";
    $query = $dbh->prepare($sql);
    $query->execute();
    $result = $query->fetch(PDO::FETCH_ASSOC);
    $totalWashingPoints = $result['count'] ?? 0;

    $sql = "SELECT COUNT(*) as count FROM tblenquiry";
    $query = $dbh->prepare($sql);
    $query->execute();
    $result = $query->fetch(PDO::FETCH_ASSOC);
    $totalEnquiries = $result['count'] ?? 0;

    $sql = "SELECT COUNT(*) as count FROM users";
    $query = $dbh->prepare($sql);
    $query->execute();
    $result = $query->fetch(PDO::FETCH_ASSOC);
    $totalUsers = $result['count'] ?? 0;

    // Get recent bookings
    $sql = "SELECT b.*, w.washingPointName, u.full_name as customer_name 
            FROM tblcarwashbooking b 
            JOIN tblwashingpoints w ON b.carWashPoint = w.id 
            LEFT JOIN users u ON b.user_id = u.id
            ORDER BY b.postingDate DESC LIMIT 5";
    $query = $dbh->prepare($sql);
    $query->execute();
    $recentBookings = $query->fetchAll(PDO::FETCH_ASSOC);

    // Get recent enquiries
    $sql = "SELECT * FROM tblenquiry ORDER BY PostingDate DESC LIMIT 5";
    $query = $dbh->prepare($sql);
    $query->execute();
    $recentEnquiries = $query->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error in index.php: " . $e->getMessage());
    $_SESSION['error'] = "Error loading dashboard data. Please try again later.";
}
?>
<style>
    .dashboard-card {
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
    }
    .dashboard-card:hover {
        transform: translateY(-5px);
    }
    .card-icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
    }
    .recent-table {
        border-radius: 10px;
        overflow: hidden;
    }
    .status-badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.8rem;
    }
    .status-new {
        background-color: #ffc107;
        color: #000;
    }
    .status-completed {
        background-color: #28a745;
        color: #fff;
    }
    .status-pending {
        background-color: #17a2b8;
        color: #fff;
    }
</style>

<!-- <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Dashboard Overview</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="new-booking.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Booking
            </a>
        </div>
    </div>
</div> -->

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <img src="images/wash.png" alt="Washing Icon" class="mb-3" style="width: 40px; height: 40px">
                <!-- <i class="fas fa-car-wash text-primary mb-3" style="font-size: 2.5rem;"></i> -->
                <div class="display-4 text-primary mb-2"><?php echo $totalWashingPoints; ?></div>
                <h5 class="card-title text-muted">Washing Points</h5>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <i class="fas fa-calendar-check text-success mb-3" style="font-size: 2.5rem;"></i>
                <div class="display-4 text-success mb-2"><?php echo $totalBookings; ?></div>
                <h5 class="card-title text-muted">Total Bookings</h5>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <i class="fas fa-envelope text-info mb-3" style="font-size: 2.5rem;"></i>
                <div class="display-4 text-info mb-2"><?php echo $totalEnquiries; ?></div>
                <h5 class="card-title text-muted">Enquiries</h5>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body text-center">
                <i class="fas fa-users text-warning mb-3" style="font-size: 2.5rem;"></i>
                <div class="display-4 text-warning mb-2"><?php echo $totalUsers; ?></div>
                <h5 class="card-title text-muted">Registered Users</h5>
            </div>
        </div>
    </div>
</div>

<!-- Recent Bookings -->
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Bookings</h5>
                <a href="all-bookings.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Washing Point</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentBookings)): ?>
                                <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest'); ?></td>
                                    <td><?php echo htmlspecialchars($booking['washingPointName'] ?? ''); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($booking['postingDate'] ?? '')); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo ($booking['status'] ?? '') == 'Completed' ? 'success' : 
                                                (($booking['status'] ?? '') == 'New' ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo htmlspecialchars($booking['status'] ?? ''); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No recent bookings found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Enquiries -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Enquiries</h5>
                <a href="manage-enquiries.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Subject</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentEnquiries)): ?>
                                <?php foreach ($recentEnquiries as $enquiry): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($enquiry['FullName'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($enquiry['Subject'] ?? ''); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($enquiry['PostingDate'] ?? '')); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo ($enquiry['Status'] ?? '') == 'Read' ? 'success' : 
                                                (($enquiry['Status'] ?? '') == 'New' ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo htmlspecialchars($enquiry['Status'] ?? ''); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No recent enquiries found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/footer.php'); ?>
