<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
include('includes/config.php');

// Haversine formula implementation
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6378; // Earth's radius in kilometers

    $latDelta = deg2rad($lat2 - $lat1);
    $lonDelta = deg2rad($lon2 - $lon1);

    $lat1 = deg2rad($lat1);
    $lat2 = deg2rad($lat2);

    $a = sin($latDelta/2) * sin($latDelta/2) +
         cos($lat1) * cos($lat2) * 
         sin($lonDelta/2) * sin($lonDelta/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return round($earthRadius * $c, 2); 
}

// Get real-time availability for washing points
function getWashingPointAvailability($dbh, $washingPointId) {
    $sql = "SELECT 
                COUNT(*) as current_bookings,
                (SELECT capacity FROM tblwashingpoints WHERE id = :washingPointId) as capacity
            FROM tblcarwashbooking 
            WHERE carWashPoint = :washingPointId 
            AND washDate = CURDATE()
            AND status NOT IN ('Cancelled', 'Completed')";
    
    $query = $dbh->prepare($sql);
    $query->bindParam(':washingPointId', $washingPointId, PDO::PARAM_INT);
    $query->execute();
    
    $result = $query->fetch(PDO::FETCH_ASSOC);
    return [
        'available' => ($result['current_bookings'] < $result['capacity']),
        'current_bookings' => $result['current_bookings'],
        'capacity' => $result['capacity']
    ];
}

// Fixed washing points with additional information
$washingPointsWithCoords = [
    [
        'id' => 1,
        'washingPointName' => 'Kathmandu Washing Point',
        'washingPointAddress' => 'Kathmandu',
        'lat' => 27.709092,  // Converted from 27° 42' 32.73" N
        'lng' => 85.306131,  // Converted from 85° 18' 22.07" E
        'contactNo' => '+977-1-4XXXXXX',
        'openingHours' => '8:00 AM - 9:00 PM',
        'capacity' => 5,
        'services' => ['Basic Wash', 'Premium Wash', 'Interior Cleaning']
    ],
    [
        'id' => 2,
        'washingPointName' => 'Bhaktpur Washing Point',
        'washingPointAddress' => 'Bhaktpur',
        'lat' => 27.672968,
        'lng' => 85.429291,
        'contactNo' => '+977-1-6XXXXXX',
        'openingHours' => '8:00 AM - 9:00 PM',
        'capacity' => 3,
        'services' => ['Basic Wash', 'Premium Wash']
    ],
    [
        'id' => 3,
        'washingPointName' => 'Lalitpur Washing Point',
        'washingPointAddress' => 'Lalitpur',
        'lat' => 27.666667,
        'lng' => 85.316667,
        'contactNo' => '+977-1-5XXXXXX',
        'openingHours' => '8:00 AM - 9:00 PM',
        'capacity' => 4,
        'services' => ['Basic Wash', 'Premium Wash', 'Interior Cleaning', 'Engine Cleaning']
    ]
];

// Add approved washing points from database with availability
$userWashingPoints = []; // Initialize as empty array
if ($dbh) {
    try {
        // Query from tblwashingpoints table (status = 1 means approved/active)
        // Only show approved washing points to users
        $sql = "SELECT * FROM tblwashingpoints WHERE status = 1 ORDER BY washingPointName ASC";
        $query = $dbh->prepare($sql);
        $query->execute();
        $dbWashingPoints = $query->fetchAll(PDO::FETCH_ASSOC);
        
        // Get fixed point names to avoid duplicates (case-insensitive)
        $fixedPointNames = array_map(function($point) {
            return strtolower(trim($point['washingPointName']));
        }, $washingPointsWithCoords);
        
        // Transform database results to match the expected format
        foreach ($dbWashingPoints as $point) {
            // Skip if this point name matches a fixed point (case-insensitive)
            $pointName = strtolower(trim($point['washingPointName'] ?? ''));
            if (in_array($pointName, $fixedPointNames)) {
                continue; // Skip duplicates by name
            }
            
            // Validate coordinates
            $lat = floatval($point['latitude'] ?? 0);
            $lng = floatval($point['longitude'] ?? 0);
            
            // Skip if coordinates are invalid
            if ($lat == 0 || $lng == 0 || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                error_log("Invalid coordinates for washing point ID: " . ($point['id'] ?? 'unknown') . " - Name: " . ($point['washingPointName'] ?? 'unknown'));
                continue;
            }
            
            // Map database fields to expected format
            $formattedPoint = [
                'id' => $point['id'],
                'washingPointName' => $point['washingPointName'],
                'washingPointAddress' => $point['washingPointAddress'],
                'lat' => $lat,
                'lng' => $lng,
                'contactNo' => $point['contactNumber'],
                'openingHours' => '8:00 AM - 9:00 PM', // Default since not in database
                'capacity' => 5, // Default capacity
                'services' => ['Basic Wash', 'Premium Wash'] // Default services
            ];
            
            // Add availability information
            try {
                $availability = getWashingPointAvailability($dbh, $point['id']);
                $formattedPoint['availability'] = $availability;
            } catch (Exception $e) {
                // If availability check fails, set default
                $formattedPoint['availability'] = ['available' => true, 'current_bookings' => 0, 'capacity' => 5];
            }
            
            $userWashingPoints[] = $formattedPoint;
        }
    } catch (PDOException $e) {
        error_log("Database error in location.php: " . $e->getMessage());
        // Keep $userWashingPoints as empty array if there's an error
    }
}

// Combine fixed and user-submitted washing points
$allWashingPoints = array_merge($washingPointsWithCoords, $userWashingPoints);

// Cache all washing points data with timestamp
$cacheData = [
    'timestamp' => time(),
    'points' => $allWashingPoints
];
$cacheFile = 'cache/washing_points.json';
file_put_contents($cacheFile, json_encode($cacheData));

?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Wash Point | Washing Points</title>

        <!-- Favicon -->
        <link href="img/favicon.ico" rel="icon">

        <!-- Google Font - Poppins -->
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"> 
        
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
            /* Map and Container Styles */
            #map {
                height: 600px;
                width: 100%;
                border-radius: 12px;
                margin-top: 20px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            }

            .map-container {
                position: relative;
                margin-bottom: 40px;
                padding-top: 20px; /* keep content clear of the navbar */
            }

            /* Control Panel Styles */
            .map-controls {
                position: absolute;
                top: 50px; /* align with zoom controls */
                right: 20px;
                z-index: 900; /* keep below header */
                background: white;
                padding: 10px;
                border-radius: 10px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
                border: 1px solid #e6e6e6; /* thinner border */
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            /* Keep Leaflet zoom controls fixed and aligned near the top-left (original y-axis) */
            .leaflet-top {
                top: 20px !important;
                left: 20px !important;
                z-index: 900;
            }

            /* Hide default map attribution */
            .leaflet-control-attribution {
                display: none !important;
            }

            .map-controls .btn {
                width: 100%;
                padding: 10px 15px;
                font-weight: 500;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                transition: all 0.3s ease;
            }

            .map-controls .btn i {
                font-size: 16px;
            }

            .map-controls .btn-primary {
                background-color: #E81C2E;
                border-color: #E81C2E;
            }

            .map-controls .btn-primary:hover {
                background-color: #d41726;
                border-color: #d41726;
                transform: translateY(-2px);
            }

            .map-controls .btn-success {
                background-color: #28a745;
                border-color: #28a745;
            }

            .map-controls .btn-success:hover {
                background-color: #218838;
                border-color: #218838;
                transform: translateY(-2px);
            }

            /* Search Box Styles */
            .search-box {
                position: absolute;
                top: 20px;
                left: 20px;
                z-index: 1000;
                background: white;
                padding: 15px;
                border-radius: 12px;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
                width: 350px;
            }

            .search-box .input-group {
                border-radius: 8px;
                overflow: hidden;
            }

            .search-box .form-control {
                border: 1px solid #e0e0e0;
                padding: 12px 15px;
                font-size: 14px;
                border-right: none;
            }

            .search-box .form-control:focus {
                box-shadow: none;
                border-color: #E81C2E;
            }

            .search-box .btn {
                padding: 0 20px;
                background-color: #E81C2E;
                border-color: #E81C2E;
            }

            .search-box .btn:hover {
                background-color: #d41726;
                border-color: #d41726;
            }

            /* Location Item Cards */
            .location-item {
                background: white;
                border-radius: 12px;
                padding: 25px;
                margin-bottom: 30px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
                transition: all 0.3s ease;
                border: 1px solid #f0f0f0;
            }

            .location-item:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            }

            /* Top icon - slightly larger but still small */
            .location-item > i.fa-map-marker-alt {
                font-size: 14px !important;
                color: #E81C2E;
                margin-bottom: 10px;
                display: inline-block;
            }

            /* Ensure all other icons in location items are small */
            .location-item .location-text i,
            .location-item .distance-info i {
                font-size: 11px !important;
            }

            .location-text h3 {
                color: #1d1d1d;
                font-size: 20px;
                font-weight: 600;
                margin-bottom: 15px;
            }

            .location-text p {
                margin-bottom: 8px;
                color: #555;
                font-size: 14px;
                display: flex;
                align-items: flex-start;
                gap: 8px;
                line-height: 1.6;
            }

            .location-text p i,
            .location-text p i.fa-map-marker,
            .location-text p i.fa-phone,
            .location-text p i.fa-clock {
                color: #E81C2E !important;
                font-size: 11px !important;
                width: 14px !important;
                min-width: 14px;
                text-align: center;
                flex-shrink: 0;
                margin-top: 2px;
                display: inline-block;
            }

            .distance-info {
                margin-top: 12px;
                padding-top: 12px;
                border-top: 1px solid #f0f0f0;
                color: #666;
                font-size: 14px;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .distance-info i,
            .distance-info i.fa-road {
                color: #E81C2E !important;
                font-size: 11px !important;
                width: 14px !important;
                min-width: 14px;
                text-align: center;
                flex-shrink: 0;
                display: inline-block;
            }

            /* Popup Styles */
            .washing-point-popup {
                min-width: 280px;
                padding: 5px;
            }

            .washing-point-popup h5 {
                color: #E81C2E;
                margin-bottom: 12px;
                font-size: 18px;
                font-weight: 600;
            }

            .washing-point-popup p {
                margin-bottom: 8px;
                color: #555;
                font-size: 14px;
                display: flex;
                align-items: flex-start;
                gap: 8px;
                line-height: 1.6;
            }

            .washing-point-popup i,
            .washing-point-popup i.fa-map-marker,
            .washing-point-popup i.fa-phone,
            .washing-point-popup i.fa-clock {
                color: #E81C2E !important;
                font-size: 11px !important;
                width: 14px !important;
                min-width: 14px;
                text-align: center;
                flex-shrink: 0;
                margin-top: 2px;
                display: inline-block;
            }

            /* Modal Styles */
            .modal-content {
                border-radius: 12px;
                border: none;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            }

            .modal-header {
                background-color: #f8f9fa;
                border-bottom: 1px solid #f0f0f0;
                border-radius: 12px 12px 0 0;
                padding: 20px 25px;
            }

            .modal-header .modal-title {
                color: #1d1d1d;
                font-weight: 600;
            }

            .modal-body {
                padding: 25px;
            }

            .modal-footer {
                border-top: 1px solid #f0f0f0;
                padding: 20px 25px;
            }

            .form-group {
                margin-bottom: 20px;
            }

            .form-group label {
                color: #555;
                font-weight: 500;
                margin-bottom: 8px;
            }

            .form-control {
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                padding: 12px 15px;
                font-size: 14px;
                transition: all 0.3s ease;
            }

            .form-control:focus {
                border-color: #E81C2E;
                box-shadow: 0 0 0 3px rgba(232, 28, 46, 0.1);
            }

            /* User Location Marker */
            .user-location-marker {
                color: #E81C2E;
                font-size: 32px;
                text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            }

            /* Responsive Adjustments */
            @media (max-width: 768px) {
                .search-box {
                    width: calc(100% - 40px);
                    top: auto;
                    bottom: 20px;
                }

                .map-controls {
                    flex-direction: row;
                    width: calc(100% - 40px);
                    left: 20px;
                    right: 20px;
                    top: 20px;
                }

                .map-controls .btn {
                    flex: 1;
                }

                #map {
                    height: 500px;
                }

                .location-item {
                    margin-bottom: 20px;
                }
            }
        </style>
    </head>

    <body>
        <!-- Top Bar Start -->
        <?php include_once('includes/header.php');?>
        
        <!-- Page Header Start -->
        <div class="page-header">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <h2>Washing Points</h2>
                    </div>
                    <div class="col-12">
                        <a href="index.php">Home</a>
                        <a href="location.php">Location</a>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page Header End -->
        
        <!-- Location Start -->
        <div class="location">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="section-header text-left">
                            <p>Washing Points</p>
                            <h2>Find a Washing Point Near You</h2>
                        </div>
                        
                        <div class="map-container">
                            <div id="map"></div>
                            <!-- <div class="search-box">
                                <div class="input-group">
                                    <input type="text" id="searchInput" class="form-control" placeholder="Search location...">
                                    <button class="btn btn-primary" type="button" id="searchButton">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div> -->
                            <div class="map-controls">
                                <button class="btn btn-primary mb-2" id="locateMe">
                                    <i class="fas fa-location-arrow"></i> Locate Me
                                </button>
                                <?php if (isset($_SESSION['alogin']) || (isset($_SESSION['role']) && $_SESSION['role'] == 'admin')): ?>
                                <button class="btn btn-success mb-2" id="addWashingPoint" data-toggle="modal" data-target="#addWashingPointModal">
                                    <i class="fas fa-plus"></i> Add Washing Point
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row mt-5">
                            <?php foreach ($allWashingPoints as $point): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="location-item">
                                    <i class="fa fa-map-marker-alt"></i>
                                    <div class="location-text">
                                        <h3><?php echo htmlspecialchars($point['washingPointName']); ?></h3>
                                        <p><i class="fa fa-map-marker"></i> <?php echo htmlspecialchars($point['washingPointAddress']); ?></p>
                                        <p><i class="fa fa-phone"></i> <?php echo htmlspecialchars($point['contactNo']); ?></p>
                                        <p><i class="fa fa-clock"></i> <?php echo htmlspecialchars($point['openingHours']); ?></p>
                                        <div class="distance-info" id="distance-<?php echo $point['id']; ?>"></div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Location End -->

        <?php if (isset($_SESSION['alogin']) || (isset($_SESSION['role']) && $_SESSION['role'] == 'admin')): ?>
        <!-- Add New Washing Point Modal -->
        <div class="modal fade" id="addWashingPointModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Washing Point</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="addWashingPointForm">
                            <div class="form-group">
                                <label>Washing Point Name</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="form-group">
                                <label>Address</label>
                                <input type="text" class="form-control" name="address" required>
                            </div>
                            <div class="form-group">
                                <label>Contact Number</label>
                                <input type="tel" class="form-control" name="contact" required>
                            </div>
                            <div class="form-group">
                                <label>Opening Hours</label>
                                <input type="text" class="form-control" name="hours" placeholder="e.g., 8:00 AM - 9:00 PM" required>
                            </div>
                            <div class="form-group">
                                <label>Location (Click on map to set)</label>
                                <div id="modalMap" style="height: 250px; width: 100%; margin-bottom: 10px;"></div>
                                <input type="text" class="form-control" id="selectedLocation" readonly placeholder="Latitude, Longitude">
                                <input type="hidden" name="latitude" id="selectedLat">
                                <input type="hidden" name="longitude" id="selectedLng">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="submitWashingPoint">Submit</button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- JavaScript Libraries -->
        <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
        <script src="lib/easing/easing.min.js"></script>
        <script src="lib/owlcarousel/owl.carousel.min.js"></script>
        <script src="lib/waypoints/waypoints.min.js"></script>
        <script src="lib/counterup/counterup.min.js"></script>
        
        <!-- Leaflet JS -->
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        
        <!-- Template Javascript -->
        <script src="js/main.js"></script>

        <script>
            // Initialize map
            const map = L.map('map').setView([27.7172, 85.3240], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Add markers for washing points
            const washingPoints = <?php echo json_encode($allWashingPoints, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const markers = [];

            // Validate and add markers for all washing points
            washingPoints.forEach(point => {
                // Validate coordinates before adding marker
                if (!point.lat || !point.lng || isNaN(point.lat) || isNaN(point.lng)) {
                    console.warn('Invalid coordinates for washing point:', point.washingPointName);
                    return;
                }
                
                // Validate coordinate ranges
                if (point.lat < -90 || point.lat > 90 || point.lng < -180 || point.lng > 180) {
                    console.warn('Coordinates out of range for washing point:', point.washingPointName);
                    return;
                }
                
                try {
                    const marker = L.marker([point.lat, point.lng]).addTo(map);
                    markers.push(marker);
                    
                    const popupContent = `
                        <div class="washing-point-popup">
                            <h5>${point.washingPointName || 'Unknown'}</h5>
                            <p><i class="fa fa-map-marker"></i> ${point.washingPointAddress || 'N/A'}</p>
                            <p><i class="fa fa-phone"></i> ${point.contactNo || 'N/A'}</p>
                            <p><i class="fa fa-clock"></i> ${point.openingHours || '8:00 AM - 9:00 PM'}</p>
                        </div>
                    `;
                    
                    marker.bindPopup(popupContent);
                } catch (error) {
                    console.error('Error adding marker for washing point:', point.washingPointName, error);
                }
            });

            // Fit map to show all markers (only if we have markers)
            if (markers.length > 0) {
                try {
                    const group = new L.featureGroup(markers);
                    map.fitBounds(group.getBounds().pad(0.1));
                } catch (error) {
                    console.error('Error fitting map bounds:', error);
                    // Fallback to default view if bounds calculation fails
                    map.setView([27.7172, 85.3240], 12);
                }
            } else {
                // If no markers, use default view
                map.setView([27.7172, 85.3240], 12);
            }

            let userLocation = null;
            let tempMarker = null;

            // Function to calculate distance using Haversine formula
            function calculateDistance(lat1, lon1, lat2, lon2) {
                const R = 6378; // Earth's radius in kilometers
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLon = (lon2 - lon1) * Math.PI / 180;
                const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                          Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
                          Math.sin(dLon/2) * Math.sin(dLon/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                return R * c; // Distance in kilometers
            }

            // Update distances when user location is available
            function updateDistances() {
                if (!userLocation) return;
                
                washingPoints.forEach((point, index) => {
                    const distance = calculateDistance(
                        userLocation.lat,
                        userLocation.lng,
                        point.lat,
                        point.lng
                    );
                    
                    const distanceElement = document.getElementById(`distance-${point.id}`);
                    if (distanceElement) {
                        distanceElement.innerHTML = `<i class="fa fa-road"></i> Distance: ${distance.toFixed(2)} km`;
                    }
                });

                // Sort washing points by distance
                const sortedPoints = [...washingPoints].sort((a, b) => {
                    const distA = calculateDistance(userLocation.lat, userLocation.lng, a.lat, a.lng);
                    const distB = calculateDistance(userLocation.lat, userLocation.lng, b.lat, b.lng);
                    return distA - distB;
                });

                // Update the list of washing points
                const container = document.querySelector('.row.mt-5');
                container.innerHTML = sortedPoints.map(point => `
                    <div class="col-lg-4 col-md-6">
                        <div class="location-item">
                            <i class="fa fa-map-marker-alt"></i>
                            <div class="location-text">
                                <h3>${point.washingPointName}</h3>
                                <p><i class="fa fa-map-marker"></i> ${point.washingPointAddress}</p>
                                <p><i class="fa fa-phone"></i> ${point.contactNo}</p>
                                <p><i class="fa fa-clock"></i> ${point.openingHours}</p>
                                <div class="distance-info" id="distance-${point.id}">
                                    <i class="fa fa-road"></i> Distance: ${calculateDistance(
                                        userLocation.lat,
                                        userLocation.lng,
                                        point.lat,
                                        point.lng
                                    ).toFixed(2)} km
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
            }

            // Locate me button functionality
            document.getElementById('locateMe').addEventListener('click', () => {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            userLocation = {
                                lat: position.coords.latitude,
                                lng: position.coords.longitude
                            };
                        
                            // Center map on user location
                            map.setView([userLocation.lat, userLocation.lng], 13);
                        
                            // Add or update user location marker
                            if (tempMarker) map.removeLayer(tempMarker);
                            tempMarker = L.marker([userLocation.lat, userLocation.lng], {
                            icon: L.divIcon({
                                    className: 'user-location-marker',
                                    html: '<i class="fas fa-user-circle"></i>',
                                    iconSize: [30, 30]
                            })
                        }).addTo(map);
                        
                            updateDistances();
                        },
                        (error) => {
                            alert('Error getting your location: ' + error.message);
                        }
                    );
                } else {
                    alert('Geolocation is not supported by your browser');
                }
            });

            // Add washing point functionality - modal will handle its own map
            // The modal map click handler is defined below in the PHP conditional block

            // Submit new washing point
            document.getElementById('submitWashingPoint').addEventListener('click', () => {
                const form = document.getElementById('addWashingPointForm');
                
                // Validate that location is selected
                const lat = document.getElementById('selectedLat').value;
                const lng = document.getElementById('selectedLng').value;
                
                if (!lat || !lng) {
                    alert('Please click on the map to select a location for the washing point.');
                    return;
                }
                
                // Validate form fields
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                
                const formData = new FormData(form);
                
                fetch('ajax/add_washing_point.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Washing point submitted successfully! It is pending admin approval and will be available after approval.');
                        $('#addWashingPointModal').modal('hide');
                        form.reset();
                        if (tempMarker) map.removeLayer(tempMarker);
                        // Don't reload since it's pending approval and won't show yet
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error submitting washing point. Please try again.');
                });
            });

            // Search functionality
            document.getElementById('searchButton').addEventListener('click', () => {
                const searchInput = document.getElementById('searchInput').value;

                // Use a geocoding service to convert address to coordinates
                fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchInput)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length > 0) {
                            const { lat, lon } = data[0];
                            map.setView([lat, lon], 13);
                            
                            // Set as user location and update distances
                            userLocation = { lat: parseFloat(lat), lng: parseFloat(lon) };
                            updateDistances();
                        } else {
                            alert('Location not found');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error searching location');
                    });
            });

            // Add custom styles
            const style = document.createElement('style');
            style.textContent = `
                .user-location-marker {
                    color: #007bff;
                    font-size: 30px;
                }
                .distance-info {
                    margin-top: 10px;
                    color: #666;
                }
            `;
            document.head.appendChild(style);

            <?php if (isset($_SESSION['alogin']) || (isset($_SESSION['role']) && $_SESSION['role'] == 'admin')): ?>
            let modalMap;
            let modalMarker;

            $('#addWashingPointModal').on('shown.bs.modal', function () {
                if (!modalMap) {
                    modalMap = L.map('modalMap').setView([27.7172, 85.3240], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap contributors'
                    }).addTo(modalMap);
                    modalMap.on('click', function(e) {
                        const lat = e.latlng.lat.toFixed(6);
                        const lng = e.latlng.lng.toFixed(6);
                        $('#selectedLocation').val(lat + ', ' + lng);
                        $('#selectedLat').val(lat);
                        $('#selectedLng').val(lng);
                        if (modalMarker) {
                            modalMarker.setLatLng(e.latlng);
                        } else {
                            modalMarker = L.marker(e.latlng).addTo(modalMap);
                        }
                    });
                }
                setTimeout(function() {
                    modalMap.invalidateSize();
                }, 10);
            });
            $('#addWashingPointModal').on('hidden.bs.modal', function () {
                if (modalMarker && modalMap) {
                    modalMap.removeLayer(modalMarker);
                    modalMarker = null;
                }
                $('#selectedLocation').val('');
                $('#selectedLat').val('');
                $('#selectedLng').val('');
            });
            <?php endif; ?>
        </script>
    </body>
</html>
