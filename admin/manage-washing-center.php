<?php
require_once('../includes/session.php');
require_once('../includes/config.php');
require_once('includes/check-admin.php');

if (!is_admin_logged_in()) {
    redirect('login.php');
}

$pageTitle = "Manage Washing Centers";
$errors = [];
$success = '';

// Handle locking of editing state
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['washingPointName'] ?? '');
    $address = trim($_POST['washingPointAddress'] ?? '');
    $contact = trim($_POST['contactNumber'] ?? '');
    $latitude = trim($_POST['latitude'] ?? '');
    $longitude = trim($_POST['longitude'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $centerId = isset($_POST['center_id']) ? (int)$_POST['center_id'] : 0;

    if ($name === '') {
        $errors[] = 'Washing point name is required';
    }
    if ($address === '') {
        $errors[] = 'Address is required';
    }
    if ($contact === '') {
        $errors[] = 'Contact number is required';
    }
    if ($latitude === '' || $longitude === '') {
        $errors[] = 'Latitude and longitude are required';
    }

    if (empty($errors)) {
        try {
            if ($centerId > 0) {
                $query = $dbh->prepare("UPDATE tblwashingpoints
                                         SET washingPointName = :name,
                                             washingPointAddress = :address,
                                             contactNumber = :contact,
                                             latitude = :lat,
                                             longitude = :lng,
                                             description = :description,
                                             status = :status
                                         WHERE id = :id");
                $query->bindParam(':id', $centerId, PDO::PARAM_INT);
                $successMessage = 'Washing center updated successfully';
            } else {
                $query = $dbh->prepare("INSERT INTO tblwashingpoints
                                            (washingPointName, washingPointAddress, contactNumber, latitude, longitude, description, status, creationDate)
                                         VALUES
                                            (:name, :address, :contact, :lat, :lng, :description, :status, NOW())");
                $successMessage = 'Washing center added successfully';
            }

            $query->bindParam(':name', $name, PDO::PARAM_STR);
            $query->bindParam(':address', $address, PDO::PARAM_STR);
            $query->bindParam(':contact', $contact, PDO::PARAM_STR);
            $query->bindParam(':lat', $latitude, PDO::PARAM_STR);
            $query->bindParam(':lng', $longitude, PDO::PARAM_STR);
            $query->bindParam(':description', $description, PDO::PARAM_STR);
            $query->bindParam(':status', $status, PDO::PARAM_INT);
            $query->execute();

            $_SESSION['message'] = $successMessage;
            $_SESSION['message_type'] = 'success';

            redirect('manage-washing-center.php');
        } catch (PDOException $e) {
            error_log('Error saving washing center: ' . $e->getMessage());
            $errors[] = 'An error occurred while saving the washing center.'.$e->getMessage();
        }
    }
}

// Handle approve / reject actions
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        $sql = "UPDATE tblwashingpoints SET status = 1 WHERE id = :id";
    } elseif ($action === 'reject') {
        $sql = "UPDATE tblwashingpoints SET status = 0 WHERE id = :id";
    } elseif ($action === 'delete') {
        $sql = "DELETE FROM tblwashingpoints WHERE id = :id";
    } else {
        $sql = '';
    }

    if ($sql) {
        $query = $dbh->prepare($sql);
        $query->bindParam(':id', $id, PDO::PARAM_INT);

        if ($query->execute()) {
            $_SESSION['message'] = $action === 'delete'
                ? 'Washing center deleted successfully'
                : 'Washing center status updated';
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'Action could not be completed';
            $_SESSION['message_type'] = 'danger';
        }

        redirect('manage-washing-center.php');
    }
}

// Fetch centers for list
$centers = [];
try {
    $stmt = $dbh->query("SELECT * FROM tblwashingpoints ORDER BY creationDate DESC");
    $centers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error fetching centers: ' . $e->getMessage());
}

// Prepare data for editing if needed
$editCenter = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($centers as $center) {
        if ((int)$center['id'] === $editId) {
            $editCenter = $center;
            break;
        }
    }
}

require_once('includes/header.php');
?>

<style>
    @import url('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');

    #map,
    #centersMap {
        width: 100%;
        min-height: 240px;
        border-radius: 12px;
    }

    #centersMap {
        display: none;
    }
</style>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $editCenter ? 'Edit Washing Center' : 'Add Washing Center'; ?></h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" class="needs-validation" novalidate>
                    <input type="hidden" name="center_id" value="<?php echo htmlspecialchars($editCenter['id'] ?? 0); ?>">

                    <div class="mb-3">
                        <label for="washingPointName" class="form-label">Washing Point Name</label>
                        <input type="text" class="form-control" id="washingPointName" name="washingPointName" value="<?php echo htmlspecialchars($editCenter['washingPointName'] ?? ''); ?>" required>
                        <div class="invalid-feedback">Please enter washing point name.</div>
                    </div>

                    <div class="mb-3">
                        <label for="washingPointAddress" class="form-label">Address</label>
                        <textarea class="form-control" id="washingPointAddress" name="washingPointAddress" rows="3" required><?php echo htmlspecialchars($editCenter['washingPointAddress'] ?? ''); ?></textarea>
                        <div class="invalid-feedback">Please enter the address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="contactNumber" class="form-label">Contact Number</label>
                        <input type="text" class="form-control" id="contactNumber" name="contactNumber" value="<?php echo htmlspecialchars($editCenter['contactNumber'] ?? ''); ?>" required>
                        <div class="invalid-feedback">Contact number is required.</div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Optional details about this washing center."><?php echo htmlspecialchars($editCenter['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="row g-3 align-items-end">
                        <div class="col-sm-6">
                            <label for="latitude" class="form-label">Latitude</label>
                            <input type="text" class="form-control" id="latitude" name="latitude" value="<?php echo htmlspecialchars($editCenter['latitude'] ?? ''); ?>" required>
                            <div class="invalid-feedback">Latitude is required.</div>
                        </div>
                        <div class="col-sm-6">
                            <label for="longitude" class="form-label">Longitude</label>
                            <input type="text" class="form-control" id="longitude" name="longitude" value="<?php echo htmlspecialchars($editCenter['longitude'] ?? ''); ?>" required>
                            <div class="invalid-feedback">Longitude is required.</div>
                        </div>
                    </div>

                    <div class="my-3">
                        <button type="button" class="btn btn-secondary btn-sm" id="btnLocate">Pick location on map</button>
                        <small class="text-muted ms-2">Click the map or use the button to set coordinates.</small>
                    </div>

                    <div id="map" class="rounded" style="height: 240px;"></div>

                    <div class="mt-4">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="1" <?php echo isset($editCenter['status']) && (int)$editCenter['status'] === 1 ? 'selected' : ''; ?>>Approved</option>
                            <option value="0" <?php echo isset($editCenter['status']) && (int)$editCenter['status'] === 0 ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $editCenter ? 'Update Center' : 'Add Center'; ?>
                        </button>
                        <?php if ($editCenter): ?>
                            <a href="manage-washing-center.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card shadow-sm">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0">Washing Center List</h5>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-info btn-sm" id="btnMapViewToggle">
                        <i class="fas fa-map-marked-alt me-1"></i>Toggle Map View
                    </button>
                    <button class="btn btn-secondary btn-sm" id="btnMapLocate">
                        <i class="fas fa-location-arrow me-1"></i>Locate Me
                    </button>
                    <a href="manage-washing-center.php" class="btn btn-success btn-sm">
                        <i class="fas fa-plus me-1"></i>New Entry
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($centers)): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Address</th>
                                    <th>Contact</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($centers as $index => $center): ?>
                                    <tr data-lat="<?php echo htmlspecialchars($center['latitude']); ?>" data-lng="<?php echo htmlspecialchars($center['longitude']); ?>" data-name="<?php echo htmlspecialchars($center['washingPointName']); ?>">
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($center['washingPointName']); ?></td>
                                        <td class="text-muted small"><?php echo htmlspecialchars($center['washingPointAddress']); ?></td>
                                        <td><?php echo htmlspecialchars($center['contactNumber']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo ((int)$center['status'] === 1) ? 'success' : 'warning'; ?>">
                                                <?php echo ((int)$center['status'] === 1) ? 'Approved' : 'Pending'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($center['creationDate'])); ?></td>
                                        <td class="text-nowrap">
                                            <a href="manage-washing-center.php?edit=<?php echo $center['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="manage-washing-center.php?action=<?php echo ((int)$center['status'] === 1) ? 'reject' : 'approve'; ?>&id=<?php echo $center['id']; ?>" class="btn btn-sm btn-outline-<?php echo ((int)$center['status'] === 1) ? 'warning' : 'success'; ?>" onclick="return confirm('Are you sure you want to change the status of this center?');">
                                                <i class="fas fa-<?php echo ((int)$center['status'] === 1) ? 'ban' : 'check'; ?>"></i>
                                            </a>
                                            <a href="manage-washing-center.php?action=delete&id=<?php echo $center['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('This will permanently delete the washing center. Continue?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div id="centersMap" class="rounded mt-4" style="height: 320px; display: none;"></div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
                        <p class="text-muted mb-0">No washing centers found. Use the form to add your first location.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function() {
    'use strict';

    const form = document.querySelector('.needs-validation');
    if (form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    }

    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const mapElement = document.getElementById('map');
    let formMap;
    let formMarker;

    const DEFAULT_LAT = 27.7172;
    const DEFAULT_LNG = 85.3240;

    const getLatLngTuple = () => {
        const lat = parseFloat(latitudeInput?.value);
        const lng = parseFloat(longitudeInput?.value);
        if (!isNaN(lat) && !isNaN(lng)) {
            return [lat, lng];
        }
        return [DEFAULT_LAT, DEFAULT_LNG];
    };

    const normalizeLatLng = (value) => {
        if (!value) {
            return { lat: DEFAULT_LAT, lng: DEFAULT_LNG };
        }
        if (Array.isArray(value)) {
            const lat = parseFloat(value[0]);
            const lng = parseFloat(value[1]);
            return {
                lat: isNaN(lat) ? DEFAULT_LAT : lat,
                lng: isNaN(lng) ? DEFAULT_LNG : lng
            };
        }
        const lat = parseFloat(value.lat);
        const lng = parseFloat(value.lng);
        return {
            lat: isNaN(lat) ? DEFAULT_LAT : lat,
            lng: isNaN(lng) ? DEFAULT_LNG : lng
        };
    };

    const setCoordinateInputs = ({ lat, lng }) => {
        if (!isNaN(lat) && latitudeInput) {
            latitudeInput.value = lat.toFixed(6);
        }
        if (!isNaN(lng) && longitudeInput) {
            longitudeInput.value = lng.toFixed(6);
        }
    };

    const ensureFormMap = () => {
        if (!mapElement || formMap) {
            return formMap;
        }

        const startPoint = getLatLngTuple();
        formMap = L.map(mapElement).setView(startPoint, 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(formMap);

        addOrMoveFormMarker(startPoint, false);

        formMap.on('click', (event) => {
            addOrMoveFormMarker(event.latlng);
        });

        return formMap;
    };

    const addOrMoveFormMarker = (latLng, adjustView = true) => {
        if (!formMap) {
            return;
        }

        const coords = normalizeLatLng(latLng);
        const tuple = [coords.lat, coords.lng];

        if (!formMarker) {
            formMarker = L.marker(tuple, { draggable: true }).addTo(formMap);
            formMarker.on('dragend', (event) => {
                const newCoords = normalizeLatLng(event.target.getLatLng());
                setCoordinateInputs(newCoords);
            });
        } else {
            formMarker.setLatLng(tuple);
        }

        if (adjustView) {
            formMap.setView(tuple, formMap.getZoom() < 13 ? 13 : formMap.getZoom());
        }

        setCoordinateInputs(coords);
    };

    document.getElementById('btnLocate')?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser. Please enter coordinates manually.');
            return;
        }

        navigator.geolocation.getCurrentPosition((position) => {
            ensureFormMap();
            addOrMoveFormMarker({
                lat: position.coords.latitude,
                lng: position.coords.longitude
            });
        }, () => {
            alert('Unable to access your location. Please allow location access or set coordinates manually.');
        });
    });

    window.addEventListener('load', () => ensureFormMap());

    const mapViewToggle = document.getElementById('centersMap');
    const toggleButton = document.getElementById('btnMapViewToggle');
    const locateButton = document.getElementById('btnMapLocate');
    let listMap;
    let listMarkers = [];
    let userLocationMarker;

    if (toggleButton && mapViewToggle) {
        toggleButton.addEventListener('click', function() {
            const isVisible = mapViewToggle.style.display === 'block';
            mapViewToggle.style.display = isVisible ? 'none' : 'block';
            toggleButton.classList.toggle('btn-outline-info', isVisible);
            toggleButton.classList.toggle('btn-info', !isVisible);

            if (!isVisible) {
                setTimeout(() => {
                    if (!listMap) {
                        listMap = L.map(mapViewToggle).setView(getLatLngTuple(), 12);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '© OpenStreetMap contributors'
                        }).addTo(listMap);

                        const rows = document.querySelectorAll('tbody tr[data-lat]');
                        const bounds = L.latLngBounds();

                        rows.forEach(row => {
                            const lat = parseFloat(row.getAttribute('data-lat'));
                            const lng = parseFloat(row.getAttribute('data-lng'));
                            const name = row.getAttribute('data-name');
                            if (!isNaN(lat) && !isNaN(lng)) {
                                const marker = L.marker([lat, lng]).addTo(listMap);
                                marker.bindPopup(`<strong>${name}</strong>`);
                                listMarkers.push(marker);
                                bounds.extend([lat, lng]);
                            }
                        });

                        if (bounds.isValid()) {
                            listMap.fitBounds(bounds.pad(0.2));
                        }
                    } else {
                        setTimeout(() => listMap.invalidateSize(), 200);
                    }
                }, 200);
            }
        });
    }

    const ensureListMapReady = (callback, attempts = 0) => {
        if (listMap) {
            callback();
            return;
        }
        if (attempts >= 10) {
            console.warn('Map initialisation timeout.');
            return;
        }
        setTimeout(() => ensureListMapReady(callback, attempts + 1), 200);
    };

    locateButton?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }

        const locateAndCenter = () => {
            navigator.geolocation.getCurrentPosition((position) => {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                ensureListMapReady(() => {
                    if (!listMap) return;

                    const userPosition = [lat, lng];

                    if (!userLocationMarker) {
                        userLocationMarker = L.circleMarker(userPosition, {
                            radius: 8,
                            color: '#0d6efd',
                            fillColor: '#0d6efd',
                            fillOpacity: 0.9
                        }).addTo(listMap).bindPopup('You are here');
                    } else {
                        userLocationMarker.setLatLng(userPosition);
                    }

                    listMap.setView(userPosition, 14);
                    userLocationMarker.openPopup();
                });
            }, () => {
                alert('Unable to access your location. Please allow location access and try again.');
            });
        };

        if (mapViewToggle.style.display !== 'block') {
            toggleButton?.click();
            setTimeout(locateAndCenter, 400);
        } else {
            locateAndCenter();
        }
    });
})();
</script>

<?php require_once('includes/footer.php'); ?>
