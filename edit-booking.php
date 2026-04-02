<?php
session_start();
require_once('includes/config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to edit bookings.";
    header("Location: login.php");
    exit();
}

// Check if booking ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid booking ID.";
    header("Location: my-bookings.php");
    exit();
}

$booking_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$booking = null;
$error = '';
$washingPoints = [];
$services = [];

try {
    // Verify that the booking belongs to the user and can be edited
    // Try with user_id first, then fallback to basic query
    try {
        $sql = "SELECT b.*, w.washingPointName, s.serviceName, s.serviceDescription
                FROM tblcarwashbooking b
                LEFT JOIN tblwashingpoints w ON b.carWashPoint = w.id
                LEFT JOIN tblwashingpointservices s ON b.serviceId = s.id
                WHERE b.id = :id AND b.user_id = :user_id 
                AND b.status NOT IN ('Completed', 'Cancelled', 'Rejected')";
        $query = $dbh->prepare($sql);
        $query->bindParam(':id', $booking_id, PDO::PARAM_INT);
        $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $query->execute();
        $booking = $query->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e1) {
        // Fallback if user_id column doesn't exist
        $sql = "SELECT b.*, w.washingPointName, s.serviceName, s.serviceDescription
                FROM tblcarwashbooking b
                LEFT JOIN tblwashingpoints w ON b.carWashPoint = w.id
                LEFT JOIN tblwashingpointservices s ON b.serviceId = s.id
                WHERE b.id = :id 
                AND b.status NOT IN ('Completed', 'Cancelled', 'Rejected')";
        $query = $dbh->prepare($sql);
        $query->bindParam(':id', $booking_id, PDO::PARAM_INT);
        $query->execute();
        $booking = $query->fetch(PDO::FETCH_ASSOC);
    }
    
    if (!$booking) {
        $_SESSION['error'] = "Booking not found or cannot be edited.";
        header("Location: my-bookings.php");
        exit();
    }
    
    // Get all washing points
    $sql = "SELECT * FROM tblwashingpoints WHERE status = 1 ORDER BY washingPointName";
    $query = $dbh->prepare($sql);
    $query->execute();
    $washingPoints = $query->fetchAll(PDO::FETCH_ASSOC);
    
    // Get services for the current washing point
    if (!empty($booking['carWashPoint'])) {
        $sql = "SELECT * FROM tblwashingpointservices 
                WHERE washingPointId = :pointId AND status = 1 
                ORDER BY price";
        $query = $dbh->prepare($sql);
        $query->bindParam(':pointId', $booking['carWashPoint'], PDO::PARAM_INT);
        $query->execute();
        $services = $query->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log("Database error in edit-booking.php: " . $e->getMessage());
    $_SESSION['error'] = "Error loading booking details. Please try again later.";
    header("Location: my-bookings.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Booking - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <?php include('includes/header.php'); ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-edit"></i> Edit Booking #<?php echo htmlspecialchars(isset($booking['bookingId']) ? $booking['bookingId'] : (isset($booking['id']) ? $booking['id'] : 'N/A')); ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle"></i> <?php 
                                echo $_SESSION['error'];
                                unset($_SESSION['error']);
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> <?php 
                                echo $_SESSION['success'];
                                unset($_SESSION['success']);
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (!$booking): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> Booking not found. Please go back and try again.
                            </div>
                            <a href="my-bookings.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Bookings
                            </a>
                        <?php else: ?>
                        <form action="update-booking.php" method="POST" id="editBookingForm">
                            <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars(isset($booking['id']) ? $booking['id'] : $booking_id); ?>">
                            
                            <div class="mb-3">
                                <label for="carWashPoint" class="form-label">Washing Point</label>
                                <select class="form-control" id="carWashPoint" name="carWashPoint" required>
                                    <option value="">Select Washing Point</option>
                                    <?php foreach ($washingPoints as $point): ?>
                                        <option value="<?php echo $point['id']; ?>" 
                                                <?php echo (isset($booking['carWashPoint']) && $point['id'] == $booking['carWashPoint']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($point['washingPointName']); ?> - 
                                            <?php echo htmlspecialchars($point['washingPointAddress']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="serviceId" class="form-label">Service</label>
                                <select class="form-control" id="serviceId" name="serviceId" required>
                                    <option value="">Select Service</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['id']; ?>" 
                                                data-price="<?php echo $service['price']; ?>"
                                                data-duration="<?php echo $service['duration']; ?>"
                                                <?php echo (isset($booking['serviceId']) && $service['id'] == $booking['serviceId']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($service['serviceName']); ?> - 
                                            Rs. <?php echo number_format($service['price'], 2); ?> 
                                            (<?php echo $service['duration']; ?> mins)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Services will update when you select a washing point.</small>
                            </div>

                            <div class="mb-3">
                                <label for="washDate" class="form-label">Booking Date</label>
                                <input type="date" class="form-control" id="washDate" name="washDate" 
                                       value="<?php echo htmlspecialchars(isset($booking['washDate']) ? $booking['washDate'] : ''); ?>" required>
                                <small class="text-muted">Bookings can be made up to 7 days in advance.</small>
                            </div>

                            <div class="mb-3">
                                <label for="washTime" class="form-label">Booking Time</label>
                                <input type="time" class="form-control" id="washTime" name="washTime" 
                                       value="<?php echo htmlspecialchars(isset($booking['washTime']) ? $booking['washTime'] : ''); ?>" required>
                                <small class="text-muted">Business hours: 8:00 AM - 9:00 PM</small>
                                <div id="pastTimeWarning" class="alert alert-warning mt-2" style="display: none;">
                                    <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> You cannot book appointments in the past. Please select a future date and time.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="carNumber" class="form-label">Car Number</label>
                                <input type="text" class="form-control" id="carNumber" name="carNumber" 
                                       value="<?php echo htmlspecialchars(isset($booking['carNumber']) ? $booking['carNumber'] : ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="carModel" class="form-label">Car Model</label>
                                <input type="text" class="form-control" id="carModel" name="carModel" 
                                       value="<?php echo htmlspecialchars(isset($booking['carModel']) ? $booking['carModel'] : ''); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="message" class="form-label">Additional Message (Optional)</label>
                                <textarea class="form-control" id="message" name="message" rows="3"><?php echo htmlspecialchars(isset($booking['message']) ? $booking['message'] : ''); ?></textarea>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="my-bookings.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Bookings
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Booking
                                </button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include('includes/footer.php'); ?>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Load services when washing point changes
            $('#carWashPoint').on('change', function() {
                const pointId = $(this).val();
                const serviceSelect = $('#serviceId');
                
                if (pointId) {
                    // Fetch services for selected point
                    $.ajax({
                        url: 'get-services.php',
                        method: 'GET',
                        data: { point_id: pointId },
                        dataType: 'json',
                        success: function(services) {
                            serviceSelect.html('<option value="">Select Service</option>');
                            services.forEach(function(service) {
                                serviceSelect.append(
                                    $('<option></option>')
                                        .attr('value', service.id)
                                        .attr('data-price', service.price)
                                        .attr('data-duration', service.duration)
                                        .text(service.serviceName + ' - Rs. ' + 
                                              parseFloat(service.price).toLocaleString() + 
                                              ' (' + service.duration + ' mins)')
                                );
                            });
                        },
                        error: function() {
                            alert('Error loading services. Please try again.');
                        }
                    });
                } else {
                    serviceSelect.html('<option value="">Select Service</option>');
                }
            });

            // Set min and max dates
            const today = new Date();
            const maxDate = new Date();
            maxDate.setDate(today.getDate() + 7);
            
            $('#washDate').attr('min', today.toISOString().split('T')[0]);
            $('#washDate').attr('max', maxDate.toISOString().split('T')[0]);
            
            // Function to validate date and time together
            function validateDateTime() {
                const selectedDate = $('#washDate').val();
                const selectedTime = $('#washTime').val();
                
                if (!selectedDate || !selectedTime) {
                    return true; // Let required attribute handle empty fields
                }
                
                const bookingDateTime = new Date(selectedDate + 'T' + selectedTime);
                const now = new Date();
                const maxBookingDate = new Date();
                maxBookingDate.setDate(now.getDate() + 7);
                maxBookingDate.setHours(23, 59, 59, 999);
                
                // Check if booking is in the past
                if (bookingDateTime <= now) {
                    // Show warning message
                    $('#pastTimeWarning').show();
                    alert('⚠️ You cannot book appointments in the past!\n\nCurrent time: ' + now.toLocaleString() + '\nSelected time: ' + bookingDateTime.toLocaleString() + '\n\nPlease select a future date and time.');
                    $('#washTime').val('');
                    setTimeout(function() {
                        $('#pastTimeWarning').fadeOut();
                    }, 5000);
                    return false;
                } else {
                    $('#pastTimeWarning').hide();
                }
                
                // Check if booking is more than 7 days in advance
                if (bookingDateTime > maxBookingDate) {
                    alert('Bookings can only be made up to 7 days in advance.');
                    $('#washDate').val('');
                    $('#washTime').val('');
                    return false;
                }
                
                // Check business hours (8 AM to 9 PM)
                const hours = bookingDateTime.getHours();
                if (hours < 8 || hours >= 21) {
                    alert('Please select a time between 8:00 AM and 9:00 PM');
                    $('#washTime').val('');
                    return false;
                }
                
                return true;
            }
            
            // Validate time
            $('#washTime').on('change', function() {
                validateDateTime();
            });
            
            // Validate date
            $('#washDate').on('change', function() {
                const selectedDate = new Date($(this).val());
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const maxDate = new Date();
                maxDate.setDate(today.getDate() + 7);
                maxDate.setHours(23, 59, 59, 999);
                
                if (selectedDate < today || selectedDate > maxDate) {
                    alert('Please select a date within the next 7 days');
                    $(this).val('');
                    $('#washTime').val('');
                } else if ($('#washTime').val()) {
                    // If time is already selected, validate both together
                    validateDateTime();
                }
            });
            
            // Validate on form submit
            $('form').on('submit', function(e) {
                if (!validateDateTime()) {
                    e.preventDefault();
                    return false;
                }
            });
        });
    </script>
</body>
</html>

