<?php
include('../includes/config.php');
include('../includes/session.php');

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Ensure description column exists before any insert/update
$hasDescription = false;
try {
    $cols = $dbh->query("SHOW COLUMNS FROM tblwashingpoints")->fetchAll(PDO::FETCH_COLUMN);
    if ($cols) {
        $hasDescription = in_array('description', $cols, true);
        if (!$hasDescription) {
            // Try to add the column; if it fails, continue with fallback SQL below
            if ($dbh->exec("ALTER TABLE tblwashingpoints ADD COLUMN description TEXT NULL AFTER contactNumber") !== false) {
                $hasDescription = true;
            }
        }
    }
} catch (Exception $e) {
    // Don't block the page if this check fails
}

// Handle form submission for adding/editing washing point
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['washingPointName'] ?? '';
    $address = $_POST['washingPointAddress'] ?? '';
    $contact = $_POST['contactNumber'] ?? '';
    $description = $_POST['description'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $status = $_POST['status'] ?? 1;

    if (isset($_POST['add'])) {
        if ($hasDescription) {
            $sql = "INSERT INTO tblwashingpoints (washingPointName, washingPointAddress, contactNumber, description, latitude, longitude, status) 
                    VALUES (:name, :address, :contact, :description, :lat, :lng, :status)";
        } else {
            $sql = "INSERT INTO tblwashingpoints (washingPointName, washingPointAddress, contactNumber, latitude, longitude, status) 
                    VALUES (:name, :address, :contact, :lat, :lng, :status)";
        }
    } elseif (isset($_POST['edit'])) {
        $id = $_POST['id'] ?? 0;
        if ($hasDescription) {
            $sql = "UPDATE tblwashingpoints 
                    SET washingPointName = :name, washingPointAddress = :address, contactNumber = :contact, description = :description,
                        latitude = :lat, longitude = :lng, status = :status 
                    WHERE id = :id";
        } else {
            $sql = "UPDATE tblwashingpoints 
                    SET washingPointName = :name, washingPointAddress = :address, contactNumber = :contact,
                        latitude = :lat, longitude = :lng, status = :status 
                    WHERE id = :id";
        }
    }

    try {
        $stmt = $dbh->prepare($sql);
        $params = [
            ':name' => $name,
            ':address' => $address,
            ':contact' => $contact,
            ':lat' => $latitude,
            ':lng' => $longitude,
            ':status' => $status
        ];
        
        if ($hasDescription) {
            $params[':description'] = $description;
        }
        if (isset($_POST['edit'])) {
            $params[':id'] = $id;
        }

        $stmt->execute($params);
        $_SESSION['success'] = "Washing point " . (isset($_POST['edit']) ? "updated" : "added") . " successfully";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header('Location: manage-washing-points.php');
    exit();
}

// Handle deletion
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $dbh->prepare("DELETE FROM tblwashingpoints WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Washing point deleted successfully";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting washing point: " . $e->getMessage();
    }
    header('Location: manage-washing-points.php');
    exit();
}

// Handle approve/reject actions
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    try {
        $stmt = $dbh->prepare("UPDATE tblwashingpoints SET status = 1 WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Washing point approved successfully";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error approving washing point: " . $e->getMessage();
    }
    header('Location: manage-washing-points.php');
    exit();
}

if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    try {
        $stmt = $dbh->prepare("DELETE FROM tblwashingpoints WHERE id = ? AND status = 0");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Washing point rejected and removed";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error rejecting washing point: " . $e->getMessage();
    }
    header('Location: manage-washing-points.php');
    exit();
}

// Get all washing points - separate pending and approved
$stmt = $dbh->query("SELECT * FROM tblwashingpoints ORDER BY status ASC, washingPointName ASC");
$washingPoints = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate pending and approved points
$pendingPoints = array_filter($washingPoints, function($point) {
    return $point['status'] == 0;
});
$approvedPoints = array_filter($washingPoints, function($point) {
    return $point['status'] == 1;
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>CWMS - Manage Washing Points</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    
    <!-- Include your CSS files -->
    <link href="../css/admin-style.css" rel="stylesheet">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <!-- Leaflet CSS for map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
    <?php include('includes/header.php'); ?>

    <div class="container-fluid">
        <div class="row">
            <?php include('includes/sidebar.php'); ?>
            
            <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Washing Points</h1>
                    <button class="btn btn-primary" data-toggle="modal" data-target="#washingPointModal">
                        <i class="fas fa-plus"></i> Add New Washing Point
                    </button>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Pending Approval Section -->
                <?php if (count($pendingPoints) > 0): ?>
                <div class="card mb-4">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0"><i class="fas fa-clock"></i> Pending Approval (<?php echo count($pendingPoints); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Address</th>
                                        <th>Contact</th>
                                        <th>Description</th>
                                        <th>Location</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingPoints as $point): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($point['id']); ?></td>
                                        <td><?php echo htmlspecialchars($point['washingPointName']); ?></td>
                                        <td><?php echo htmlspecialchars($point['washingPointAddress']); ?></td>
                                        <td><?php echo htmlspecialchars($point['contactNumber']); ?></td>
                                        <td><?php echo htmlspecialchars($point['description'] ?? ''); ?></td>
                                        <td>
                                            <small>
                                                <?php echo htmlspecialchars($point['latitude']); ?>, 
                                                <?php echo htmlspecialchars($point['longitude']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <a href="?approve=<?php echo $point['id']; ?>" 
                                               class="btn btn-sm btn-success"
                                               onclick="return confirm('Approve this washing point?')">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <a href="?reject=<?php echo $point['id']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Reject and delete this washing point?')">
                                                <i class="fas fa-times"></i> Reject
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Approved/Active Washing Points Section -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-check-circle"></i> Active Washing Points (<?php echo count($approvedPoints); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Address</th>
                                        <th>Contact</th>
                                        <th>Description</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($approvedPoints) > 0): ?>
                                        <?php foreach ($approvedPoints as $point): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($point['id']); ?></td>
                                            <td><?php echo htmlspecialchars($point['washingPointName']); ?></td>
                                            <td><?php echo htmlspecialchars($point['washingPointAddress']); ?></td>
                                            <td><?php echo htmlspecialchars($point['contactNumber']); ?></td>
                                            <td><?php echo htmlspecialchars($point['description'] ?? ''); ?></td>
                                            <td>
                                                <span class="badge badge-success">Active</span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-info edit-point" 
                                                        data-id="<?php echo $point['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($point['washingPointName']); ?>"
                                                        data-address="<?php echo htmlspecialchars($point['washingPointAddress']); ?>"
                                                        data-contact="<?php echo htmlspecialchars($point['contactNumber']); ?>"
                                                        data-description="<?php echo htmlspecialchars($point['description'] ?? ''); ?>"
                                                        data-lat="<?php echo htmlspecialchars($point['latitude']); ?>"
                                                        data-lng="<?php echo htmlspecialchars($point['longitude']); ?>"
                                                        data-status="<?php echo htmlspecialchars($point['status']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $point['id']; ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Are you sure you want to delete this washing point?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No active washing points found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add/Edit Washing Point Modal -->
    <div class="modal fade" id="washingPointModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add/Edit Washing Point</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="washingPointForm" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="pointId">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Washing Point Name</label>
                                    <input type="text" class="form-control" name="washingPointName" required>
                                </div>
                                <div class="form-group">
                                    <label>Address</label>
                                    <input type="text" class="form-control" name="washingPointAddress" required>
                                </div>
                                <div class="form-group">
                                    <label>Contact Number</label>
                                    <input type="text" class="form-control" name="contactNumber" required>
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea class="form-control" name="description" rows="3" placeholder="Short description of this washing point"></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select class="form-control" name="status">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div id="map" style="height: 300px;"></div>
                                <div class="form-group mt-3">
                                    <label>Latitude</label>
                                    <input type="text" class="form-control" name="latitude" required>
                                </div>
                                <div class="form-group">
                                    <label>Longitude</label>
                                    <input type="text" class="form-control" name="longitude" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" name="add">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        let map;
        let marker;

        // Initialize map
        function initMap() {
            if (!map) {
                map = L.map('map').setView([27.7172, 85.3240], 12);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);

                // Add click event to map
                map.on('click', function(e) {
                    const lat = e.latlng.lat;
                    const lng = e.latlng.lng;
                    
                    $('input[name="latitude"]').val(lat.toFixed(6));
                    $('input[name="longitude"]').val(lng.toFixed(6));
                    
                    if (marker) {
                        marker.setLatLng([lat, lng]);
                    } else {
                        marker = L.marker([lat, lng]).addTo(map);
                    }
                });
            }
        }

        // Handle modal events
        $('#washingPointModal').on('shown.bs.modal', function () {
            initMap();
            setTimeout(function() {
                map.invalidateSize();
            }, 10);
        });

        // Handle edit button click
        $('.edit-point').click(function() {
            const data = $(this).data();
            $('#pointId').val(data.id);
            $('input[name="washingPointName"]').val(data.name);
            $('input[name="washingPointAddress"]').val(data.address);
            $('input[name="contactNumber"]').val(data.contact);
            $('textarea[name="description"]').val(data.description || '');
            $('input[name="latitude"]').val(data.lat);
            $('input[name="longitude"]').val(data.lng);
            $('select[name="status"]').val(data.status);
            
            // Update map marker
            if (map) {
                const lat = parseFloat(data.lat);
                const lng = parseFloat(data.lng);
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng]).addTo(map);
                }
                map.setView([lat, lng], 15);
            }
            
            $('#washingPointModal').modal('show');
            $('button[name="add"]').attr('name', 'edit');
        });

        // Handle add new button
        $('[data-target="#washingPointModal"]').click(function() {
            $('#washingPointForm')[0].reset();
            $('#pointId').val('');
            if (marker && map) {
                map.removeLayer(marker);
                marker = null;
                map.setView([27.7172, 85.3240], 12);
            }
            $('button[name="edit"]').attr('name', 'add');
        });
    </script>
</body>
</html> 