<?php
session_start();
require_once('includes/config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = 'book-now.php';
    header("Location: login.php");
    exit();
}

// Get washing points from database
$sql = "SELECT wp.*, 
        GROUP_CONCAT(
            JSON_OBJECT(
                'id', wps.id,
                'name', wps.serviceName,
                'description', wps.serviceDescription,
                'price', wps.price,
                'duration', wps.duration
            )
        ) as services
        FROM tblwashingpoints wp 
        LEFT JOIN tblwashingpointservices wps ON wp.id = wps.washingPointId 
        WHERE wp.status = 1 
        GROUP BY wp.id";
$query = $dbh->prepare($sql);
$query->execute();
$washingPoints = $query->fetchAll(PDO::FETCH_ASSOC);

// Format services for each washing point
foreach ($washingPoints as &$point) {
    $point['services'] = json_decode('[' . $point['services'] . ']', true);
}

// Get user details
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = :user_id";
$query = $dbh->prepare($sql);
$query->bindParam(':user_id', $user_id, PDO::PARAM_INT);
$query->execute();
$user = $query->fetch(PDO::FETCH_ASSOC);

// Haversine formula implementation
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Earth's radius in kilometers

    $latDelta = deg2rad($lat2 - $lat1);
    $lonDelta = deg2rad($lon2 - $lon1);

    $lat1 = deg2rad($lat1);
    $lat2 = deg2rad($lat2);

    $a = sin($latDelta/2) * sin($latDelta/2) +
         cos($lat1) * cos($lat2) * 
         sin($lonDelta/2) * sin($lonDelta/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c; // Returns distance in kilometers
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Car Wash - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .washing-point-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .washing-point-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .washing-point-card.selected {
            border-color: #007bff;
            background-color: #f8f9fa;
        }
        .distance-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        .services-container {
            border-top: 1px solid #ddd;
            margin-top: 10px;
            padding-top: 10px;
        }
        .list-group-item {
            display: flex;
            align-items: flex-start;
            padding: 10px;
            cursor: pointer;
        }
        .list-group-item:hover {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include('includes/header.php'); ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Book Car Wash</h4>
                    </div>
                    <div class="card-body">
                        <form id="bookingForm" action="process-booking.php" method="POST">
                            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['id']); ?>">
                            <input type="hidden" name="carWashPoint" id="selectedWashingPoint">
                            
                            <div class="mb-3">
                                <label for="fullName" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="fullName" name="fullName" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required readonly>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required readonly>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>" required readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Select Washing Point</label>
                                <select name="washingpoint" id="washingpoint" class="form-control mb-3" required>
                                    <option value="">Select Washing Point</option>
                                    <?php foreach ($washingPoints as $point): ?>
                                    <option value="<?php echo $point['id']; ?>" 
                                            data-lat="<?php echo $point['latitude']; ?>" 
                                            data-lng="<?php echo $point['longitude']; ?>">
                                        <?php echo htmlspecialchars($point['washingPointName']); ?> - 
                                        <?php echo htmlspecialchars($point['washingPointAddress']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-primary mb-3" id="findNearest">
                                    <i class="fas fa-location-arrow"></i> Find Nearest Location
                                </button>
                                
                                <div id="selectedPointDetails" class="card mb-3" style="display: none;">
                                    <div class="card-body">
                                        <h5 class="card-title">Selected Location Details</h5>
                                        <p class="mb-1"><i class="fas fa-map-marker-alt"></i> <span id="selectedAddress"></span></p>
                                        <p class="mb-1"><i class="fas fa-phone"></i> <span id="selectedPhone"></span></p>
                                        <div id="servicesContainer" class="mt-3">
                                            <h6>Available Services:</h6>
                                            <div class="list-group">
                                                <!-- Services will be populated here -->
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="washingPointMap" style="height: 300px; margin-bottom: 20px;"></div>

                            <div class="mb-3">
                                <label for="bookingDate" class="form-label">Booking Date</label>
                                <input type="date" class="form-control" id="bookingDate" name="bookingDate" required>
                                <small class="text-muted">Bookings can be made up to 7 days in advance. Bookings expire after 14 days if not completed.</small>
                            </div>

                            <div class="mb-3">
                                <label for="bookingTime" class="form-label">Booking Time</label>
                                <input type="time" class="form-control" id="bookingTime" name="bookingTime" required>
                                <small class="text-muted">Business hours: 8:00 AM - 9:00 PM</small>
                                <div id="pastTimeWarning" class="alert alert-warning mt-2" style="display: none;">
                                    <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> You cannot book appointments in the past. Please select a future date and time.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="carNumber" class="form-label">Car Number</label>
                                <input type="text" class="form-control" id="carNumber" name="carNumber" required>
                            </div>

                            <div class="mb-3">
                                <label for="carModel" class="form-label">Car Model</label>
                                <input type="text" class="form-control" id="carModel" name="carModel" required>
                            </div>

                            <div class="mb-3">
                                <label for="message" class="form-label">Additional Message (Optional)</label>
                                <textarea class="form-control" id="message" name="message" rows="3"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">Book Now</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include('includes/footer.php'); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let map = null;
            let markers = [];
            let userMarker = null;
            let userLocation = null;
            const washingPoints = <?php echo json_encode($washingPoints); ?>;

            // Initialize map
            function initMap() {
                if (!map) {
                    map = L.map('washingPointMap').setView([27.7172, 85.3240], 12);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap contributors'
                    }).addTo(map);

                    // Add markers for all washing points
                    washingPoints.forEach(point => {
                        const marker = L.marker([point.latitude, point.longitude])
                            .bindPopup(`
                                <strong>${point.washingPointName}</strong><br>
                                ${point.washingPointAddress}<br>
                                ${point.contactNumber}
                            `)
                            .addTo(map);
                        markers.push(marker);
                    });

                    // Fit map to show all markers
                    const group = new L.featureGroup(markers);
                    map.fitBounds(group.getBounds().pad(0.1));
                }
            }

            // Initialize map
            initMap();

            // Handle washing point selection
            document.getElementById('washingpoint').addEventListener('change', function() {
                const selectedPoint = this.value;
                const selectedOption = this.options[this.selectedIndex];
                
                if (selectedPoint) {
                    const point = washingPoints.find(p => p.id === selectedPoint);
                    if (point) {
                        // Update map
                        const lat = parseFloat(selectedOption.dataset.lat);
                        const lng = parseFloat(selectedOption.dataset.lng);
                        map.setView([lat, lng], 15);
                        
                        // Open popup for this location
                        markers.forEach(marker => {
                            if (marker.getLatLng().lat === lat && marker.getLatLng().lng === lng) {
                                marker.openPopup();
                            }
                        });

                        // Update selected point details
                        document.getElementById('selectedPointDetails').style.display = 'block';
                        document.getElementById('selectedAddress').textContent = point.washingPointAddress;
                        document.getElementById('selectedPhone').textContent = point.contactNumber;

                        // Load services for this point
                        loadServices(selectedPoint);
                    }
                } else {
                    document.getElementById('selectedPointDetails').style.display = 'none';
                }
            });

            // Load services for selected point
            function loadServices(pointId) {
                fetch(`get-services.php?point_id=${pointId}`)
                    .then(response => response.json())
                    .then(services => {
                        const container = document.getElementById('servicesContainer');
                        const listGroup = container.querySelector('.list-group');
                        listGroup.innerHTML = '';

                        services.forEach(service => {
                            const item = document.createElement('label');
                            item.className = 'list-group-item';
                            item.innerHTML = `
                                <input type="radio" name="selected_service" value="${service.id}"
                                       data-price="${service.price}" data-duration="${service.duration}">
                                <div class="ms-2">
                                    <div class="fw-bold">${service.serviceName}</div>
                                    <small>${service.serviceDescription}</small>
                                    <div class="text-primary">
                                        Price: Rs. ${parseFloat(service.price).toLocaleString()} 
                                        (${service.duration} mins)
                                    </div>
                                </div>
                            `;
                            listGroup.appendChild(item);
                        });
                    })
                    .catch(error => {
                        console.error('Error loading services:', error);
                    });
            }

            // Find nearest location
            document.getElementById('findNearest').addEventListener('click', function() {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            const userLat = position.coords.latitude;
                            const userLng = position.coords.longitude;
                            userLocation = [userLat, userLng];

                            // Add or update user marker
                            if (userMarker) {
                                userMarker.setLatLng(userLocation);
                            } else {
                                userMarker = L.marker(userLocation, {
                                    icon: L.divIcon({
                                        html: '<i class="fas fa-user-circle fa-2x text-primary"></i>',
                                        className: 'user-marker',
                                        iconSize: [24, 24]
                                    })
                                }).addTo(map);
                            }

                            // Find nearest point
                            let nearestPoint = null;
                            let shortestDistance = Infinity;

                            washingPoints.forEach(point => {
                                const distance = calculateDistance(
                                    userLat, userLng,
                                    parseFloat(point.latitude),
                                    parseFloat(point.longitude)
                                );

                                if (distance < shortestDistance) {
                                    shortestDistance = distance;
                                    nearestPoint = point;
                                }
                            });*

                            if (nearestPoint) {
                                // Select the nearest point in dropdown
                                document.getElementById('washingpoint').value = nearestPoint.id;
                                // Trigger change event
                                document.getElementById('washingpoint').dispatchEvent(new Event('change'));
                            }

                            // Fit map to show both user and selected point
                            const bounds = L.latLngBounds([
                                userLocation,
                                [parseFloat(nearestPoint.latitude), parseFloat(nearestPoint.longitude)]
                            ]);
                            map.fitBounds(bounds.pad(0.1));
                        },
                        function(error) {
                            alert('Unable to get your location. Please enable location services or select a washing point manually.');
                        }
                    );
                } else {
                    alert('Geolocation is not supported by your browser. Please select a washing point manually.');
                }
            });

            // Form validation
            document.getElementById('bookingForm').addEventListener('submit', function(e) {
                const selectedPoint = document.getElementById('washingpoint').value;
                const selectedService = document.querySelector('input[name="selected_service"]:checked');
                
                if (!selectedPoint) {
                    e.preventDefault();
                    alert('Please select a washing point.');
                    return;
                }
                
                if (!selectedService) {
                    e.preventDefault();
                    alert('Please select a service for the chosen washing point.');
                    return;
                }
            });

            const bookingDateInput = document.getElementById('bookingDate');
            const bookingTimeInput = document.getElementById('bookingTime');
            
            // Set min and max dates
            const today = new Date();
            const maxDate = new Date();
            maxDate.setDate(today.getDate() + 7);
            
            bookingDateInput.min = today.toISOString().split('T')[0];
            bookingDateInput.max = maxDate.toISOString().split('T')[0];
            
            // Function to validate date and time together
            function validateDateTime() {
                const selectedDate = bookingDateInput.value;
                const selectedTime = bookingTimeInput.value;
                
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
                    const warningDiv = document.getElementById('pastTimeWarning');
                    if (warningDiv) {
                        warningDiv.style.display = 'block';
                        setTimeout(function() {
                            warningDiv.style.display = 'none';
                        }, 5000);
                    }
                    alert('⚠️ You cannot book appointments in the past!\n\nCurrent time: ' + now.toLocaleString() + '\nSelected time: ' + bookingDateTime.toLocaleString() + '\n\nPlease select a future date and time.');
                    bookingTimeInput.value = '';
                    return false;
                } else {
                    const warningDiv = document.getElementById('pastTimeWarning');
                    if (warningDiv) {
                        warningDiv.style.display = 'none';
                    }
                }
                
                // Check if booking is more than 7 days in advance
                if (bookingDateTime > maxBookingDate) {
                    alert('Bookings can only be made up to 7 days in advance.');
                    bookingDateInput.value = '';
                    bookingTimeInput.value = '';
                    return false;
                }
                
                // Check business hours (8 AM to 9 PM)
                const hours = bookingDateTime.getHours();
                if (hours < 8 || hours >= 21) {
                    alert('Please select a time between 8:00 AM and 9:00 PM');
                    bookingTimeInput.value = '';
                    return false;
                }
                
                return true;
            }
            
            // Validate time
            bookingTimeInput.addEventListener('change', function() {
                validateDateTime();
            });
            
            // Validate date
            bookingDateInput.addEventListener('change', function() {
                const selectedDate = new Date(this.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const maxDate = new Date();
                maxDate.setDate(today.getDate() + 7);
                maxDate.setHours(23, 59, 59, 999);
                
                if (selectedDate < today || selectedDate > maxDate) {
                    alert('Please select a date within the next 7 days');
                    this.value = '';
                    bookingTimeInput.value = '';
                } else if (bookingTimeInput.value) {
                    // If time is already selected, validate both together
                    validateDateTime();
                }
            });
            
            // Validate on form submit
            document.getElementById('bookingForm').addEventListener('submit', function(e) {
                if (!validateDateTime()) {
                    e.preventDefault();
                    return false;
                }
            });
        });
    </script>
</body>
</html> 