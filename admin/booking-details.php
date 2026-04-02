<?php
require_once('../includes/session.php');
require_once('../includes/config.php');
require_once('includes/check-admin.php');

error_reporting(0);

if (strlen($_SESSION['alogin']) == 0) {
    header('location:index.php');
    exit();
}

$pageTitle = "Booking Details";
$bid = isset($_GET['bid']) ? (int)$_GET['bid'] : 0;
$booking = null;
$packages = [
    1 => 'BASIC CLEANING ($10.99)',
    2 => 'PREMIUM CLEANING ($20.99)',
    3 => 'COMPLEX CLEANING ($30.99)'
];

if ($bid > 0) {
    $sql = "SELECT b.*, w.washingPointName, w.washingPointAddress
            FROM tblcarwashbooking b
            LEFT JOIN tblwashingpoints w ON w.id = b.carWashPoint
            WHERE b.id = :bid";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':bid', $bid, PDO::PARAM_INT);
    $stmt->execute();
    $booking = $stmt->fetch(PDO::FETCH_OBJ);
}

if (isset($_POST['update']) && $booking) {
    $transactionType = trim($_POST['txntype']);
    $transactionNumber = trim($_POST['transactionno']);
    $adminRemark = trim($_POST['message']);

    $updateSql = "UPDATE tblcarwashbooking 
                  SET adminRemark = :remark,
                      paymentMode = :mode,
                      txnNumber = :txn,
                      status = 'Completed'
                  WHERE id = :id";
    $updateStmt = $dbh->prepare($updateSql);
    $updateStmt->bindParam(':remark', $adminRemark, PDO::PARAM_STR);
    $updateStmt->bindParam(':mode', $transactionType, PDO::PARAM_STR);
    $updateStmt->bindParam(':txn', $transactionNumber, PDO::PARAM_STR);
    $updateStmt->bindParam(':id', $bid, PDO::PARAM_INT);
    $updateStmt->execute();

    echo "<script>alert('Booking details updated successfully'); window.location.href='booking-details.php?bid=".$bid."';</script>";
    exit();
}

require_once('includes/header.php');
?>

<div class="row g-4">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-1">Booking Details</h5>
                    <?php if ($booking): ?>
                        <div class="text-muted small">Reference #<?php echo htmlspecialchars($booking->bookingId); ?></div>
                    <?php else: ?>
                        <div class="text-muted small">Booking not found</div>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($booking): ?>
                        <span class="badge bg-<?php
                            echo $booking->status === 'Completed' ? 'success' :
                                ($booking->status === 'Rejected' ? 'danger' :
                                    ($booking->status === 'Incomplete' ? 'warning' : 'info'));
                        ?>">
                            <?php echo htmlspecialchars($booking->status); ?>
                        </span>
                    <?php endif; ?>
                    <a href="all-bookings.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to bookings
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if ($booking): ?>
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h6 class="text-uppercase text-muted small fw-semibold mb-3">Customer</h6>
                            <div class="d-flex flex-column gap-2">
                                <div class="fw-semibold fs-5">
                                    <?php echo htmlspecialchars($booking->fullName); ?>
                                </div>
                                <div class="text-muted">
                                    <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($booking->mobileNumber); ?>
                                </div>
                                <div class="text-muted">
                                    <i class="fas fa-calendar-alt me-2"></i>
                                    Posted on <?php echo date('M d, Y h:i A', strtotime($booking->postingDate)); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <h6 class="text-uppercase text-muted small fw-semibold mb-3">Service Slot</h6>
                            <div class="d-flex flex-column gap-2">
                                <div>
                                    <span class="fw-semibold">Package: </span>
                                    <?php echo htmlspecialchars($packages[$booking->packageType] ?? 'Custom Package'); ?>
                                </div>
                                <div class="text-muted">
                                    <i class="fas fa-calendar-day me-2"></i>
                                    <?php echo date('M d, Y', strtotime($booking->washDate)); ?>
                                </div>
                                <div class="text-muted">
                                    <i class="fas fa-clock me-2"></i><?php echo htmlspecialchars($booking->washTime); ?>
                                </div>
                                <div class="text-muted">
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    <strong><?php echo htmlspecialchars($booking->washingPointName); ?></strong><br>
                                    <?php echo htmlspecialchars($booking->washingPointAddress); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div>
                        <h6 class="text-uppercase text-muted small fw-semibold mb-3">Customer Message</h6>
                        <p class="mb-0 text-muted">
                            <?php echo $booking->message ? nl2br(htmlspecialchars($booking->message)) : 'No additional notes provided.'; ?>
                        </p>
                    </div>

                    <?php if (!empty($booking->adminRemark)): ?>
                        <hr class="my-4">
                        <div class="row g-4">
                            <div class="col-md-4">
                                <h6 class="text-uppercase text-muted small fw-semibold mb-2">Transaction Type</h6>
                                <div class="fw-semibold"><?php echo htmlspecialchars($booking->paymentMode); ?></div>
                            </div>
                            <div class="col-md-4">
                                <h6 class="text-uppercase text-muted small fw-semibold mb-2">Transaction No.</h6>
                                <div class="text-muted"><?php echo htmlspecialchars($booking->txnNumber ?: 'N/A'); ?></div>
                            </div>
                            <div class="col-12">
                                <h6 class="text-uppercase text-muted small fw-semibold mb-2">Admin Remark</h6>
                                <p class="mb-0 text-muted"><?php echo nl2br(htmlspecialchars($booking->adminRemark)); ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="mt-4">
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#updateBookingModal">
                                <i class="fas fa-edit me-2"></i>Take action
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
                        <p class="lead">We couldn't find booking information for that reference.</p>
                        <p class="text-muted">It may have been removed or the link is incorrect.</p>
                        <a href="all-bookings.php" class="btn btn-primary">Go to all bookings</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($booking && empty($booking->adminRemark)): ?>
    <div class="modal fade" id="updateBookingModal" tabindex="-1" aria-labelledby="updateBookingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateBookingModalLabel">Update booking #<?php echo htmlspecialchars($booking->bookingId); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="txntype" class="form-label">Transaction Type</label>
                            <select name="txntype" id="txntype" class="form-select" required>
                                <option value="">Select transaction type</option>
                                <option value="e-Wallet">e-Wallet</option>
                                <option value="UPI">UPI</option>
                                <option value="Debit/Credit Card">Debit/Credit Card</option>
                                <option value="Cash">Cash</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="transactionno" class="form-label">Transaction Number (optional)</label>
                            <input type="text" name="transactionno" id="transactionno" class="form-control" placeholder="Enter transaction reference">
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Admin Remark</label>
                            <textarea name="message" id="message" class="form-control" rows="4" placeholder="Add a remark" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update" value="1" class="btn btn-primary">Update booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once('includes/footer.php'); ?>