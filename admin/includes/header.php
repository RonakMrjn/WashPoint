<?php
require_once('../includes/session.php');
require_once('../includes/config.php');

// Check if user is logged in as admin
if (!is_admin_logged_in()) {
    redirect('login.php', 'Please login to access the admin dashboard');
}

// Get admin details
try {
    // Use admin_id if available, otherwise fall back to user_id for backward compatibility
    $adminId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
    if ($adminId) {
        $stmt = $conn->prepare("SELECT * FROM admin WHERE id = ?");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();
    } else {
        $admin = null;
    }
} catch (PDOException $e) {
    error_log("Error fetching admin details: " . $e->getMessage());
    $admin = null;
}

// Set page title
$pageTitle = isset($pageTitle) ? $pageTitle : "Admin Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="css/admin-style.css" rel="stylesheet">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <h3><?php echo SITE_NAME; ?></h3>
            </div>

            <ul class="list-unstyled components">
                <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'all-bookings.php' ? 'active' : ''; ?>">
                    <a href="all-bookings.php">
                        <i class="fas fa-calendar-check"></i> Bookings
                    </a>
                </li>
                <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage-users.php' ? 'active' : ''; ?>">
                    <a href="manage-users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <!-- <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                    <a href="profile.php">
                        <i class="fas fa-user-cog"></i> Profile
                    </a>
                </li> -->
                <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage-enquiries.php' ? 'active' : ''; ?>">
                    <a href="manage-enquiries.php">
                        <i class="fas fa-envelope"></i> Enquiries
                    </a>
                </li>
                <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'manage-washing-center.php' ? 'active' : ''; ?>">
                    <a href="manage-washing-center.php">
                        <i class="fas fa-building"></i> Washing Center
                    </a>
                </li>
                <li>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div id="content">
            <!-- Top Navbar -->
            <!-- <nav class="navbar navbar-expand-lg navbar-light bg-light">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-info">
                        <i class="fas fa-bars"></i>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <ul class="navbar-nav ms-auto">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($admin['FullName'] ?? 'Admin'); ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-cog"></i> Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav> -->

            <!-- Main Content -->
            <div class="container-fluid">
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['message_type'] ?? 'info'; ?> alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['message'];
                        unset($_SESSION['message']);
                        unset($_SESSION['message_type']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Page Header -->
                <div class="page-header d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0"><?php echo $pageTitle; ?></h1>
                    <?php if (basename($_SERVER['PHP_SELF']) == 'index.php'): ?>
                    <!-- <div class="page-actions">
                        <a href="new-booking.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> New Booking
                        </a>
                    </div> -->
                    <?php endif; ?>
                </div>

                <!-- Main Content Container -->
                <div class="main-content-container">
    </div>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/perfect-scrollbar@1.5.5/dist/perfect-scrollbar.min.js"></script>
    <script src="js/admin.js"></script>
</body>
</html>