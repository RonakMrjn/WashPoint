<?php
$pageTitle = "New Booking";
require_once('includes/header.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Generate booking ID
        $bookingId = mt_rand(100000000, 999999999);
        
        // Get car number and model with defaults
        $carNumber = trim($_POST['carNumber'] ?? 'N/A');
        $carModel = trim($_POST['carModel'] ?? 'N/A');
        if (empty($carNumber)) $carNumber = 'N/A';
        if (empty($carModel)) $carModel = 'N/A';
        
        // Get required fields with defaults
        $serviceId = $_POST['serviceId'] ?? 1; // Default service ID
        $price = $_POST['price'] ?? 0.00;
        $duration = $_POST['duration'] ?? 30; // Default 30 minutes
        $fullName = trim($_POST['fullName'] ?? 'Admin Booking');
        $mobileNumber = trim($_POST['mobileNumber'] ?? '0000000000');
        $washDate = $_POST['washDate'] ?? date('Y-m-d');
        $washTime = $_POST['washTime'] ?? '10:00:00';
        $message = trim($_POST['message'] ?? '');
        $status = $_POST['status'] ?? 'New';
        $user_id = $_POST['user_id'] ?? null;
        
        $sql = "INSERT INTO tblcarwashbooking (
                    bookingId, user_id, serviceId, carWashPoint, fullName, mobileNumber, 
                    washDate, washTime, message, status, price, duration, 
                    carNumber, carModel, postingDate
                ) VALUES (
                    :bookingId, :user_id, :serviceId, :carWashPoint, :fullName, :mobileNumber, 
                    :washDate, :washTime, :message, :status, :price, :duration, 
                    :carNumber, :carModel, :postingDate
                )";
        $query = $dbh->prepare($sql);
        $query->bindParam(':bookingId', $bookingId, PDO::PARAM_STR);
        $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $query->bindParam(':serviceId', $serviceId, PDO::PARAM_INT);
        $query->bindParam(':carWashPoint', $_POST['carWashPoint'], PDO::PARAM_INT);
        $query->bindParam(':fullName', $fullName, PDO::PARAM_STR);
        $query->bindParam(':mobileNumber', $mobileNumber, PDO::PARAM_STR);
        $query->bindParam(':washDate', $washDate, PDO::PARAM_STR);
        $query->bindParam(':washTime', $washTime, PDO::PARAM_STR);
        $query->bindParam(':message', $message, PDO::PARAM_STR);
        $query->bindParam(':status', $status, PDO::PARAM_STR);
        $query->bindParam(':price', $price, PDO::PARAM_STR);
        $query->bindParam(':duration', $duration, PDO::PARAM_INT);
        $query->bindParam(':carNumber', $carNumber, PDO::PARAM_STR);
        $query->bindParam(':carModel', $carModel, PDO::PARAM_STR);
        $query->bindValue(':postingDate', date('Y-m-d H:i:s'), PDO::PARAM_STR);
        
        if ($query->execute()) {
            echo "<script>alert('Booking created successfully! Booking ID: " . $bookingId . "');</script>";
            echo "<script>window.location.href='all-bookings.php'</script>";
        }
    } catch (PDOException $e) {
        error_log("Database error in new-booking.php: " . $e->getMessage());
        echo "<script>alert('Error creating booking: " . addslashes($e->getMessage()) . "');</script>";
    }
}

// Get washing points
try {
    $sql = "SELECT * FROM tblwashingpoints";
    $query = $dbh->prepare($sql);
    $query->execute();
    $washingPoints = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error in new-booking.php: " . $e->getMessage());
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Create New Booking</h5>
    </div>
    <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="user_id" class="form-label">Customer</label>
                    <input type="text" class="form-control" id="user_id" name="user_id" required>
                    <div class="invalid-feedback">
                        Please select a customer.
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="carWashPoint" class="form-label">Washing Point</label>
                    <select class="form-select" id="carWashPoint" name="carWashPoint" required>
                        <option value="">Select Washing Point</option>
                        <?php foreach ($washingPoints as $point): ?>
                        <option value="<?php echo $point['id']; ?>">
                            <?php echo htmlspecialchars($point['washingPointName']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">
                        Please select a washing point.
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="washTime" class="form-label">Wash Time</label>
                    <input type="time" class="form-control" id="washTime" name="washTime" required>
                    <div class="invalid-feedback">
                        Please select a wash time.
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Booking
                </button>
                <a href="all-bookings.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<?php require_once('includes/footer.php'); ?>