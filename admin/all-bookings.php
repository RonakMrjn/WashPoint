<?php
require_once('../includes/config.php'); // Ensure DB connection is available
// Handle status update actions FIRST, before any output!
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    $allowed = ['Completed', 'Incomplete', 'Rejected'];
    if (in_array($action, $allowed)) {
        $sql = "UPDATE tblcarwashbooking SET status = :status WHERE id = :id";
        $query = $dbh->prepare($sql);
        $query->bindParam(':status', $action, PDO::PARAM_STR);
        $query->bindParam(':id', $id, PDO::PARAM_INT);
        $query->execute();
        header("Location: all-bookings.php");
        exit();
    }
}

$pageTitle = "All Bookings";
require_once('includes/header.php');

// Initialize bookings array
$bookings = [];

try {
    // Get all bookings with related information
    $sql = "SELECT b.*, w.washingPointName, u.full_name as customer_name 
            FROM tblcarwashbooking b 
            LEFT JOIN tblwashingpoints w ON b.carWashPoint = w.id 
            LEFT JOIN users u ON b.user_id = u.id
            ORDER BY b.postingDate DESC";
    $query = $dbh->prepare($sql);
    $query->execute();
    $bookings = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error in all-bookings.php: " . $e->getMessage());
    echo '<div class="alert alert-danger">Error loading bookings. Please try again later.</div>';
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">All Bookings</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="bookingsTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Customer</th>
                        <th>Washing Point</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($bookings)): ?>
                        <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['id']); ?></td>
                            <td><?php echo htmlspecialchars($booking['customer_name'] ?? 'Guest'); ?></td>
                            <td><?php echo htmlspecialchars($booking['washingPointName']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($booking['washDate'])); ?></td>
                            <td><?php echo htmlspecialchars($booking['washTime']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $booking['status'] == 'Completed' ? 'success' : 
                                        ($booking['status'] == 'New' ? 'warning' : ($booking['status'] == 'Rejected' ? 'danger' : 'info'));
                                ?>">
                                    <?php echo htmlspecialchars($booking['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="booking-details.php?bid=<?php echo $booking['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <?php if ($booking['status'] !== 'Completed'): ?>
                                    <a href="all-bookings.php?action=Completed&id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Mark as completed?');">
                                        <i class="fas fa-check"></i> Complete
                                    </a>
                                <?php endif; ?>
                                <?php if ($booking['status'] !== 'Incomplete'): ?>
                                    <a href="all-bookings.php?action=Incomplete&id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Mark as incomplete?');">
                                        <i class="fas fa-times"></i> Incomplete
                                    </a>
                                <?php endif; ?>
                                <?php if ($booking['status'] !== 'Rejected'): ?>
                                    <a href="all-bookings.php?action=Rejected&id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject this booking?');">
                                        <i class="fas fa-ban"></i> Reject
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">No bookings found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#bookingsTable').DataTable({
        responsive: true,
        order: [[0, 'desc']],
        language: {
            search: "Search bookings:"
        }
    });
});
</script>

<?php require_once('includes/footer.php'); ?> 