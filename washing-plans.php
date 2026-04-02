<?php
include('includes/config.php'); 
include('includes/session.php');

// Check if user is logged in when trying to book
if(isset($_POST['book']))
{
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please login to make a booking.";
        $_SESSION['redirect_after_login'] = 'washing-plans.php';
        header("Location: login.php");
        exit();
    }

    $ptype=$_POST['packagetype'];
    $wpoint=$_POST['washingpoint'];   
    $date=$_POST['washdate'];
    $time=$_POST['washtime'];
    $message=$_POST['message'];
    $carNumber = isset($_POST['carNumber']) ? trim($_POST['carNumber']) : '';
    $carModel = isset($_POST['carModel']) ? trim($_POST['carModel']) : '';
    $status='New';
    $bno=mt_rand(100000000, 999999999);
    $user_id = $_SESSION['user_id'];

    // Get user information from session
    $stmt = $dbh->prepare("SELECT full_name, phone FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get service information
    $stmt = $dbh->prepare("SELECT id, price, duration FROM tblwashingpointservices WHERE washingPointId = ? AND serviceName = ? AND status = 1");
    $stmt->execute([$wpoint, $ptype]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        $_SESSION['error'] = "Invalid service selected.";
        header("Location: washing-plans.php");
        exit();
    }

    $sql="INSERT INTO tblcarwashbooking(
        bookingId, serviceId, packageType, carWashPoint, fullName, 
        mobileNumber, washDate, washTime, message, status, user_id, 
        price, duration, carNumber, carModel
    ) VALUES(
        :bno, :serviceId, :ptype, :wpoint, :fname, 
        :mobile, :date, :time, :message, :status, :user_id,
        :price, :duration, :carNumber, :carModel
    )";
    
    $query = $dbh->prepare($sql);
    $query->bindParam(':bno', $bno, PDO::PARAM_STR);
    $query->bindParam(':serviceId', $service['id'], PDO::PARAM_INT);
    $query->bindParam(':ptype', $ptype, PDO::PARAM_STR);
    $query->bindParam(':wpoint', $wpoint, PDO::PARAM_STR);
    $query->bindParam(':fname', $user['full_name'], PDO::PARAM_STR);
    $query->bindParam(':mobile', $user['phone'], PDO::PARAM_STR);
    $query->bindParam(':date', $date, PDO::PARAM_STR);
    $query->bindParam(':time', $time, PDO::PARAM_STR);
    $query->bindParam(':message', $message, PDO::PARAM_STR);
    $query->bindParam(':status', $status, PDO::PARAM_STR);
    $query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $query->bindParam(':price', $service['price'], PDO::PARAM_STR);
    $query->bindParam(':duration', $service['duration'], PDO::PARAM_INT);
    $query->bindParam(':carNumber', $carNumber, PDO::PARAM_STR);
    $query->bindParam(':carModel', $carModel, PDO::PARAM_STR);
    
    if($query->execute()) {
        $_SESSION['success'] = "Your booking was successful. Booking number is " . $bno;
        header("Location: my-bookings.php");
        exit();
    } else {
        $_SESSION['error'] = "Something went wrong. Please try again.";
        header("Location: washing-plans.php");
        exit();
    }
}

// Get washing points
$sql = "SELECT * FROM tblwashingpoints WHERE status = 1 ORDER BY washingPointName";
$query = $dbh->prepare($sql);
$query->execute();
$washingPoints = $query->fetchAll(PDO::FETCH_ASSOC);

// Get services for each washing point
$sql = "SELECT wp.*, wps.* 
        FROM tblwashingpoints wp 
        INNER JOIN tblwashingpointservices wps ON wp.id = wps.washingPointId 
        WHERE wp.status = 1 AND wps.status = 1 
        ORDER BY wp.washingPointName, wps.price";
$query = $dbh->prepare($sql);
$query->execute();
$services = $query->fetchAll(PDO::FETCH_ASSOC);

// Group services by washing point
$servicesByPoint = [];
foreach ($services as $service) {
    if (!isset($servicesByPoint[$service['washingPointId']])) {
        $servicesByPoint[$service['washingPointId']] = [];
    }
    $servicesByPoint[$service['washingPointId']][] = $service;
}

// Build unique services list (dedupe by service name, case-insensitive)
$uniqueServices = [];
$seenServices = [];
foreach ($services as $service) {
    $key = strtolower(trim($service['serviceName']));
    if (!isset($seenServices[$key])) {
        $uniqueServices[] = $service;
        $seenServices[$key] = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>CWMS | Washing Plans</title>
        <meta content="width=device-width, initial-scale=1.0" name="viewport">
        <meta content="Free Website Template" name="keywords">
        <meta content="Free Website Template" name="description">

        <!-- Favicon -->
        <link href="img/favicon.ico" rel="icon">

        <!-- Google Font -->
        <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"> 
        
        <!-- CSS Libraries -->
        <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
        <link href="lib/flaticon/font/flaticon.css" rel="stylesheet">
        <link href="lib/animate/animate.min.css" rel="stylesheet">
        <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
        <!-- Leaflet CSS -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

        <!-- Template Stylesheet -->
        <link href="css/style.css" rel="stylesheet">
        <style>
            /* Modern Pricing Cards */
            .price {
                padding: 60px 0;
                background: #f8f9fa;
            }

            .price-item {
                background: #ffffff;
                border-radius: 20px;
                padding: 30px;
                margin-bottom: 30px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
                transition: all 0.3s ease;
                position: relative;
                overflow: hidden;
            }

            .price-item:hover {
                transform: translateY(-10px);
                box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
            }

            .price-header {
                text-align: center;
                margin-bottom: 30px;
                position: relative;
                padding-bottom: 30px;
            }

            .price-header:after {
                content: '';
                position: absolute;
                bottom: 0;
                left: 50%;
                transform: translateX(-50%);
                width: 50px;
                height: 2px;
                background: #E81C2E;
            }

            .price-header h3 {
                font-size: 24px;
                font-weight: 600;
                color: #1d1d1d;
                margin-bottom: 20px;
            }

            .price-header h2 {
                font-size: 48px;
                font-weight: 700;
                color: #E81C2E;
                margin: 0;
                line-height: 1;
            }

            .price-header h2 span {
                font-size: 20px;
                font-weight: 500;
                vertical-align: top;
                margin-right: 5px;
            }

            .price-body {
                padding: 30px 0;
            }

            .price-body ul {
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .price-body ul li {
                padding: 12px 0;
                font-size: 16px;
                color: #666666;
                display: flex;
                align-items: center;
            }

            .price-body ul li i {
                width: 24px;
                font-size: 18px;
                margin-right: 10px;
            }

            .price-body ul li i.fa-check-circle {
                color: #28a745;
            }

            .price-body ul li i.fa-times-circle {
                color: #dc3545;
            }

            .price-footer {
                text-align: center;
                padding-top: 20px;
            }

            .btn-custom {
                padding: 12px 30px;
                font-size: 16px;
                font-weight: 600;
                color: #ffffff;
                background: #E81C2E;
                border: none;
                border-radius: 50px;
                transition: all 0.3s ease;
            }

            .btn-custom:hover {
                background: #d41726;
                color: #ffffff;
                transform: translateY(-2px);
            }

            .featured-item {
                border: 2px solid #E81C2E;
            }

            .featured-item:before {
                content: 'POPULAR';
                position: absolute;
                top: 20px;
                right: -35px;
                padding: 5px 40px;
                background: #E81C2E;
                color: #ffffff;
                font-size: 12px;
                font-weight: 600;
                transform: rotate(45deg);
            }

            /* Map Styles */
            #map {
                height: 400px;
                width: 100%;
                border-radius: 12px;
                margin: 20px 0;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            }

            .map-container {
                position: relative;
                margin-bottom: 20px;
            }

            .location-select {
                margin-top: 20px;
            }

            .location-info {
                padding: 15px;
                background: #f8f9fa;
                border-radius: 8px;
                margin-top: 15px;
            }

            .location-info p {
                margin-bottom: 8px;
                color: #666;
            }

            .location-info i {
                width: 20px;
                color: #E81C2E;
                margin-right: 8px;
            }

            /* Modal Styles */
            .modal-content {
                border-radius: 20px;
                border: none;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            }

            .modal-header {
                border-radius: 20px 20px 0 0;
                background: #f8f9fa;
                border-bottom: 1px solid #eee;
                padding: 20px 30px;
            }

            .modal-body {
                padding: 30px;
            }

            .modal-footer {
                border-top: 1px solid #eee;
                padding: 20px 30px;
                border-radius: 0 0 20px 20px;
            }

            .form-group label {
                font-weight: 500;
                color: #444;
                margin-bottom: 8px;
            }

            .form-control {
                border-radius: 8px;
                border: 1px solid #ddd;
                padding: 12px 15px;
                height: auto;
            }

            .form-control:focus {
                box-shadow: 0 0 0 3px rgba(232, 28, 46, 0.1);
                border-color: #E81C2E;
            }

            @media (max-width: 768px) {
                .price-header h2 {
                    font-size: 36px;
                }

                .price-item {
                    padding: 20px;
                }

                .featured-item:before {
                    font-size: 10px;
                    padding: 5px 30px;
                    right: -30px;
                }
            }

            .user-location-marker {
                color: #E81C2E;
                font-size: 30px;
                text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            }

            .washing-point-popup {
                min-width: 200px;
            }

            .washing-point-popup h5 {
                color: #E81C2E;
                margin-bottom: 10px;
            }

            .location-info {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }

            .location-info h5 {
                color: #E81C2E;
                margin-bottom: 15px;
            }

            .location-info p {
                margin-bottom: 8px;
                color: #666;
            }

            .location-info i {
                width: 20px;
                color: #E81C2E;
                margin-right: 8px;
            }

            #findNearest {
                background: #E81C2E;
                border-color: #E81C2E;
            }

            #findNearest:hover {
                background: #d41726;
                border-color: #d41726;
            }
        </style>
    </head>

    <body>
    
        <?php include_once('includes/header.php');?>
        
        <!-- Page Header Start -->
        <div class="page-header">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <h2>Washing Plan</h2>
                    </div>
                    <div class="col-12">
                        <a href="index.php">Home</a>
                        <a href="washing-plans.php">Price</a>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page Header End -->
        
        
        <!-- Price Start -->
        <div class="price">
            <div class="container">
                <div class="section-header text-center">
                    <p>Washing Plan</p>
                    <h2>Choose Your Plan</h2>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="price-item">
                            <div class="price-header">
                                <h3>Basic Cleaning</h3>
                                <h2><span>Rs</span><strong>1000</strong><span></span></h2>
                            </div>
                            <div class="price-body">
                                <ul>
                                    <li><i class="far fa-check-circle"></i>Seats Washing</li>
                                    <li><i class="far fa-check-circle"></i>Vacuum Cleaning</li>
                                    <li><i class="far fa-check-circle"></i>Exterior Cleaning</li>
                                    <li><i class="far fa-times-circle"></i>Interior Wet Cleaning</li>
                                    <li><i class="far fa-times-circle"></i>Window Wiping</li>
                                </ul>
                            </div>
                            <div class="price-footer">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <a class="btn btn-custom" data-toggle="modal" data-target="#myModal" data-package-type="Basic Cleaning">Book Now</a>
                                <?php else: ?>
                                    <a class="btn btn-custom" href="login.php?redirect=washing-plans.php">Login to Book</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="price-item featured-item">
                            <div class="price-header">
                                <h3>Premium Cleaning</h3>
                                <h2><span>Rs</span><strong>2000</strong><span></span></h2>
                            </div>
                            <div class="price-body">
                                <ul>
                                    <li><i class="far fa-check-circle"></i>Seats Washing</li>
                                    <li><i class="far fa-check-circle"></i>Vacuum Cleaning</li>
                                    <li><i class="far fa-check-circle"></i>Exterior Cleaning</li>
                                    <li><i class="far fa-check-circle"></i>Interior Wet Cleaning</li>
                                    <li><i class="far fa-times-circle"></i>Window Wiping</li>
                                </ul>
                            </div>
                            <div class="price-footer">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <a class="btn btn-custom" data-toggle="modal" data-target="#myModal" data-package-type="Premium Cleaning">Book Now</a>
                                <?php else: ?>
                                    <a class="btn btn-custom" href="login.php?redirect=washing-plans.php">Login to Book</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="price-item">
                            <div class="price-header">
                                <h3>Complex Cleaning</h3>
                                <h2><span>Rs</span><strong>3000</strong><span></span></h2>
                            </div>
                            <div class="price-body">
                                <ul>
                                    <li><i class="far fa-check-circle"></i>Seats Washing</li>
                                    <li><i class="far fa-check-circle"></i>Vacuum Cleaning</li>
                                    <li><i class="far fa-check-circle"></i>Exterior Cleaning</li>
                                    <li><i class="far fa-check-circle"></i>Interior Wet Cleaning</li>
                                    <li><i class="far fa-check-circle"></i>Window Wiping</li>
                                </ul>
                            </div>
                            <div class="price-footer">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <a class="btn btn-custom" data-toggle="modal" data-target="#myModal" data-package-type="Complex Cleaning">Book Now</a>
                                <?php else: ?>
                                    <a class="btn btn-custom" href="login.php?redirect=washing-plans.php">Login to Book</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Price End -->
        
       <?php include_once('includes/footer.php');?>

<!--Model-->
<?php if (isset($_SESSION['user_id'])): ?>
<div class="modal fade" id="myModal" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Book Car Wash</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                    </div>
                <?php endif; ?>
                <form method="post" id="bookingForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Package Type</label>
                                <select style="height:150%" name="packagetype" class="form-control" required>
                                    <option value="">Select Package Type</option>
                                    <?php foreach($uniqueServices as $service): ?>
                                        <option value="<?php echo htmlspecialchars($service['serviceName']); ?>" 
                                                data-price="<?php echo htmlspecialchars($service['price']); ?>"
                                                data-duration="<?php echo htmlspecialchars($service['duration']); ?>">
                                            <?php echo htmlspecialchars($service['serviceName']); ?> (Rs <?php echo number_format($service['price'], 2); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Washing Point</label>
                                <div class="input-group">
                                    <select style="height:150%" name="washingpoint" class="form-control" id="washingpoint" required>
                                        <option value="">Select Washing Point</option>
                                        <?php foreach($washingPoints as $point): ?>
                                            <option value="<?php echo htmlspecialchars($point['id']); ?>" 
                                                    data-lat="<?php echo htmlspecialchars($point['latitude']); ?>"
                                                    data-lng="<?php echo htmlspecialchars($point['longitude']); ?>"
                                                    data-address="<?php echo htmlspecialchars($point['washingPointAddress']); ?>"
                                                    data-contact="<?php echo htmlspecialchars($point['contactNumber']); ?>">
                                                <?php echo htmlspecialchars($point['washingPointName']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-primary" id="findNearest">
                                            <i class="fas fa-location-arrow"></i> Find Nearest
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Washing Date</label>
                                <input style="height:150%" type="date" class="form-control" name="washdate" id="washdate" required 
                                       min="<?php echo date('Y-m-d'); ?>" 
                                       max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                            </div>
                            <div class="form-group">
                                <label>Washing Time</label>
                                <input style="height:150%" type="time" class="form-control" name="washtime" id="washtime" required
                                       min="08:00" max="21:00">
                                <small class="text-muted">Business hours: 8:00 AM to 9:00 PM</small>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Car Number/Plate *</label>
                                        <input style="height:150%" type="text" class="form-control" name="carNumber" id="carNumber" required 
                                               placeholder="Enter car number (e.g., ABC-1234)" maxlength="20">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Car Brand/Model *</label>
                                        <input style="height:150%" type="text" class="form-control" name="carModel" id="carModel" required 
                                               placeholder="Enter car brand/model (e.g., Toyota Corolla)" maxlength="100">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Message (if any)</label>
                                <textarea class="form-control" name="message" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="map-container">
                                <div id="map" style="height: 300px; width: 100%;"></div>
                                <div class="location-info mt-3" id="locationInfo">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> Select a washing point or click "Find Nearest" to see locations
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group text-center mt-4">
                        <button type="submit" name="book" class="btn btn-custom" id="submitBooking">Book Now</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add JavaScript for map functionality -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let map = null;
    let markers = [];
    let userMarker = null;
    let userLocation = null;
    let circle = null;

    // Initialize map on page load if modal exists
    document.addEventListener('DOMContentLoaded', function() {
        if (document.getElementById('map')) {
            initMap();
        }
    });

    function initMap() {
        if (!map) {
            map = L.map('map').setView([27.7172, 85.3240], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);
        }
        addWashingPointMarkers();
        setTimeout(function() {
            if (map) map.invalidateSize();
        }, 200);
    }

    // Calculate distance using Haversine formula
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6378; // Earth's radius in kilometers
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
                Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }

    // Add or update user location marker
    function updateUserLocationMarker(lat, lng) {
        if (userMarker) {
            map.removeLayer(userMarker);
        }
        if (circle) {
            map.removeLayer(circle);
        }

        userMarker = L.marker([lat, lng], {
            icon: L.divIcon({
                className: 'user-location-marker',
                html: '<i class="fas fa-user-circle"></i>',
                iconSize: [30, 30]
            })
        }).addTo(map);

        // Add a circle to show 5km radius
        circle = L.circle([lat, lng], {
            radius: 5000, // 5km in meters
            color: '#E81C2E',
            fillColor: '#E81C2E',
            fillOpacity: 0.1
        }).addTo(map);

        userMarker.bindPopup('Your Location').openPopup();
    }

    // Add markers for washing points
    function addWashingPointMarkers(userLat = null, userLng = null) {
        // Remove old markers
        markers.forEach(marker => map.removeLayer(marker));
        markers = [];
        const washingPoints = <?php echo json_encode($washingPoints); ?>;
        washingPoints.forEach(point => {
            const marker = L.marker([point.latitude, point.longitude]).addTo(map);
            marker.bindPopup(
                `<div class='washing-point-popup'>
                    <h5>${point.washingPointName}</h5>
                    <p><i class='fa fa-map-marker'></i> ${point.address}</p>
                    <p><i class='fa fa-phone'></i> ${point.contactNumber}</p>
                    <p><i class='fa fa-clock'></i> ${point.openingHours || 'Not specified'}</p>
                </div>`
            );
            markers.push(marker);
        });
    }

    // Sort washing points by distance from user
    function sortWashingPointsByDistance(position) {
        const washingPoints = <?php echo json_encode($washingPoints); ?>;
        const userLat = position.coords.latitude;
        const userLng = position.coords.longitude;

        // Calculate distances and sort
        const pointsWithDistance = washingPoints.map(point => {
            const distance = calculateDistance(
                userLat,
                userLng,
                parseFloat(point.latitude),
                parseFloat(point.longitude)
            );
            return { ...point, distance };
        }).sort((a, b) => a.distance - b.distance);

        // Update the select options
        const select = document.getElementById('washingpoint');
        select.innerHTML = '<option value="">Select Washing Point</option>';

        pointsWithDistance.forEach(point => {
            const option = document.createElement('option');
            option.value = point.id;
            option.textContent = `${point.washingPointName} (${point.distance.toFixed(1)} km)`;
            option.dataset.lat = point.latitude;
            option.dataset.lng = point.longitude;
            option.dataset.address = point.address;
            option.dataset.contact = point.contactNumber;
            option.dataset.hours = point.openingHours;
            select.appendChild(option);
        });

        // Update map view
        updateUserLocationMarker(userLat, userLng);
        addWashingPointMarkers(userLat, userLng);

        // Fit map to show user location and nearest points
        const bounds = L.latLngBounds([userLat, userLng]);
        markers.forEach(marker => bounds.extend(marker.getLatLng()));
        map.fitBounds(bounds.pad(0.1));

        // Select the nearest washing point
        if (pointsWithDistance.length > 0) {
            select.value = pointsWithDistance[0].id;
            select.dispatchEvent(new Event('change'));
        }
    }

    // Update location info panel
    function updateLocationInfo(point, distance = null) {
        const info = document.getElementById('locationInfo');
        let content = `
            <h5 class="mb-3">${point.washingPointName}</h5>
            <p><i class="fa fa-map-marker"></i> ${point.address}</p>
            <p><i class="fa fa-phone"></i> ${point.contactNumber}</p>
            <p><i class="fa fa-clock"></i> ${point.openingHours || 'Not specified'}</p>
        `;
        if (distance !== null) {
            content += `<p><i class="fa fa-road"></i> Distance: ${distance.toFixed(1)} km</p>`;
        }
        info.innerHTML = content;
    }

    // Handle "Find Nearest" button click
    document.getElementById('findNearest').addEventListener('click', function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    userLocation = position;
                    sortWashingPointsByDistance(position);
                },
                function(error) {
                    alert('Error getting your location: ' + error.message);
                }
            );
        } else {
            alert('Geolocation is not supported by your browser');
        }
    });

    // Handle washing point selection
    document.getElementById('washingpoint').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const point = {
            id: selectedOption.value,
            latitude: selectedOption.dataset.lat,
            longitude: selectedOption.dataset.lng,
            washingPointName: selectedOption.text.split(' (')[0],
            address: selectedOption.dataset.address,
            contactNumber: selectedOption.dataset.contact,
            openingHours: selectedOption.dataset.hours
        };
        if (point.latitude && point.longitude) {
            map.setView([point.latitude, point.longitude], 15);
            let distance = null;
            if (userLocation) {
                distance = calculateDistance(
                    userLocation.coords.latitude,
                    userLocation.coords.longitude,
                    parseFloat(point.latitude),
                    parseFloat(point.longitude)
                );
            }
            updateLocationInfo(point, distance);
        }
    });

    // Add form validation
    $(document).ready(function() {
        $('#bookingForm').on('submit', function(e) {
            e.preventDefault();
            
            // Validate date and time
            const selectedDate = new Date($('#washdate').val());
            const selectedTime = $('#washtime').val();
            const now = new Date();
            
            if (selectedDate < now) {
                alert('Please select a future date');
                return false;
            }
            
            const [hours, minutes] = selectedTime.split(':');
            if (hours < 8 || hours > 21) {
                alert('Please select a time between 8:00 AM and 9:00 PM');
                return false;
            }
            
            // Check washing point availability
            const washingPoint = $('#washingpoint').val();
            const washDate = $('#washdate').val();
            const washTime = $('#washtime').val();
            
            $.ajax({
                url: 'check-availability.php',
                method: 'POST',
                data: {
                    washingPoint: washingPoint,
                    washDate: washDate,
                    washTime: washTime
                },
                success: function(response) {
                    if (response.available) {
                        $('#bookingForm')[0].submit();
                    } else {
                        alert('Sorry, this time slot is not available. Please choose another time.');
                    }
                },
                error: function() {
                    alert('Error checking availability. Please try again.');
                }
            });
        });
    });
</script>

<!-- Add this before the modal -->
<div class="modal fade" id="locationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Share Your Location</h5>
                <button type="button" class="btn-close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>To find the nearest car wash locations, please share your location.</p>
                <div class="text-center">
                    <button type="button" class="btn btn-primary" id="shareLocation">
                        <i class="fas fa-map-marker-alt"></i> Share Location
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Haversine formula in JS -->
<script>
function haversineDistance(lat1, lon1, lat2, lon2) {
    const R = 6378; // km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
}

// Add a modal for map navigation to nearest car wash
$(document).ready(function() {
    // Add the modal HTML to the body
    $('body').append(`
    <div class="modal fade" id="nearestMapModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nearest Car Wash Location</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="nearestMap" style="height: 400px; width: 100%;"></div>
                    <div class="mt-3" id="nearestInfo"></div>
                    <button class="btn btn-success mt-3" id="redirectToNearest">Go to Nearest Car Wash</button>
                </div>
            </div>
        </div>
    </div>
    `);

    let nearestMap = null;
    let nearestUserMarker = null;
    let nearestWashMarker = null;
    let nearestWashLatLng = null;

    // Show the modal and map when user clicks a new button
    $(document).on('click', '#showNearestMap', function() {
        $('#nearestMapModal').modal('show');
        setTimeout(function() {
            if (!nearestMap) {
                nearestMap = L.map('nearestMap').setView([27.7172, 85.3240], 12);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(nearestMap);
            }
            nearestMap.invalidateSize();
            // Get user location
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const userLat = position.coords.latitude;
                    const userLng = position.coords.longitude;
                    if (nearestUserMarker) nearestMap.removeLayer(nearestUserMarker);
                    nearestUserMarker = L.marker([userLat, userLng], {
                        icon: L.divIcon({
                            className: 'user-location-marker',
                            html: '<i class="fas fa-user-circle"></i>',
                            iconSize: [30, 30]
                        })
                    }).addTo(nearestMap).bindPopup('Your Location').openPopup();
                    // Find nearest washing point
                    const washingPoints = <?php echo json_encode($washingPoints); ?>;
                    let nearestDistance = Infinity;
                    let nearestPoint = null;
                    washingPoints.forEach(point => {
                        const distance = haversineDistance(userLat, userLng, parseFloat(point.latitude), parseFloat(point.longitude));
                        if (distance < nearestDistance) {
                            nearestDistance = distance;
                            nearestPoint = point;
                        }
                    });
                    if (nearestPoint) {
                        if (nearestWashMarker) nearestMap.removeLayer(nearestWashMarker);
                        nearestWashMarker = L.marker([parseFloat(nearestPoint.latitude), parseFloat(nearestPoint.longitude)]).addTo(nearestMap);
                        nearestWashLatLng = [parseFloat(nearestPoint.latitude), parseFloat(nearestPoint.longitude)];
                        updateLocationInfo(nearestPoint, nearestDistance);
                    }
                });
            }
        }, 200);
    });

    // Handle redirect to nearest car wash
    $('#redirectToNearest').click(function() {
        if (nearestWashLatLng) {
            const [lat, lng] = nearestWashLatLng;
            const url = `https://maps.google.com/maps?q=${lat},${lng}`;
            window.open(url, '_blank');
        }
    });
});
</script>

        <!-- JavaScript Libraries -->
        <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
        <script src="lib/easing/easing.min.js"></script>
        <script src="lib/owlcarousel/owl.carousel.min.js"></script>
        <script src="lib/waypoints/waypoints.min.js"></script>
        <script src="lib/counterup/counterup.min.js"></script>
        
        <!-- Pre-select package type when opening the booking modal -->
        <script>
        $(function () {
            var packageSelect = $('select[name="packagetype"]');
            var selectedPackageType = null;

            // Capture which package was clicked
            $(document).on('click', 'a[data-package-type][data-target="#myModal"]', function () {
                selectedPackageType = $(this).data('package-type');
                applyPackageSelection(selectedPackageType);
            });

            // Also handle when modal is shown (safety for keyboard triggers)
            $('#myModal').on('shown.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var pkg = (button && button.data('package-type')) ? button.data('package-type') : selectedPackageType;
                applyPackageSelection(pkg);
                selectedPackageType = null;
            });

            function applyPackageSelection(pkg) {
                if (!pkg || !packageSelect.length) return;

                // try exact value first
                packageSelect.val(pkg);
                if (packageSelect.val()) {
                    packageSelect.trigger('change');
                    return;
                }

                // fallback to case-insensitive match
                packageSelect.find('option').each(function () {
                    var val = $(this).val();
                    if (val && val.toLowerCase().trim() === String(pkg).toLowerCase().trim()) {
                        packageSelect.val(val);
                        packageSelect.trigger('change');
                        return false; // break
                    }
                });
            }
        });
        </script>
        
        <!-- Contact Javascript File -->
        <script src="mail/jqBootstrapValidation.min.js"></script>
        <script src="mail/contact.js"></script>

        <!-- Template Javascript -->
        <script src="js/main.js"></script>
    </body>
</html>
