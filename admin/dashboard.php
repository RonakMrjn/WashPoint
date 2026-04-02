<?php
$pageTitle = "Dashboard";
require_once('includes/header.php');
require_once('includes/db_helper.php');

// Booking statistics
$stats = getBookingStats($dbh);

// Recent bookings
$recentBookings = getRecentBookings($dbh, 5);

// Active services count (from tblwashingpointservices)
$activeServices = getActiveServicesCount($dbh);
?>

<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Today's Bookings</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['today']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-day fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Monthly Revenue</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo formatCurrency($stats['total_revenue']); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Active Services</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $activeServices; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-car-wash fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Booking Status Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white shadow">
                <div class="card-body">
                    Pending Bookings
                    <div class="h4"><?php echo $stats['pending']; ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white shadow">
                <div class="card-body">
                    Confirmed Bookings
                    <div class="h4"><?php echo $stats['confirmed']; ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white shadow">
                <div class="card-body">
                    Completed Bookings
                    <div class="h4"><?php echo $stats['completed']; ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white shadow">
                <div class="card-body">
                    Cancelled Bookings
                    <div class="h4"><?php echo $stats['cancelled']; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Recent Bookings</h6>
            <a href="bookings.php" class="btn btn-primary btn-sm">View All</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Location</th>
                            <th>Date & Time</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentBookings as $booking): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($booking->bookingId ?? $booking->id); ?></td>
                            <td><?php echo htmlspecialchars($booking->customer_name ?? $booking->fullName ?? 'Guest'); ?></td>
                            <td><?php echo htmlspecialchars($booking->packageType ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($booking->washing_point_name ?? 'Unknown Location'); ?></td>
                            <td><?php echo date('M d, Y h:i A', strtotime(($booking->washDate ?? '') . ' ' . ($booking->washTime ?? '00:00'))); ?></td>
                            <td><?php echo formatCurrency($booking->price ?? 0); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    switch($booking->status) {
                                        case 'New': echo 'warning'; break;
                                        case 'In Process': echo 'info'; break;
                                        case 'Completed': echo 'success'; break;
                                        case 'Rejected': echo 'danger'; break;
                                        case 'Cancelled': echo 'danger'; break;
                                        default: echo 'secondary';
                                    }
                                ?>">
                                    <?php echo htmlspecialchars($booking->status ?? ''); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($recentBookings)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No recent bookings found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/footer.php'); ?> 