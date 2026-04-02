<?php
$pageTitle = "Admin Profile";
require_once('includes/header.php');

// Get admin details
try {
    $stmt = $conn->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        echo '<div class="alert alert-danger">Admin profile not found.</div>';
        require_once('includes/footer.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error fetching admin details: " . $e->getMessage());
    redirect('index.php', 'Error fetching admin details');
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['message'] = 'All fields are required';
        $_SESSION['message_type'] = 'danger';
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['message'] = 'New passwords do not match';
        $_SESSION['message_type'] = 'danger';
    } elseif (strlen($new_password) < MIN_PASSWORD_LENGTH) {
        $_SESSION['message'] = 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters long';
        $_SESSION['message_type'] = 'danger';
    } else {
        try {
            // Verify current password
            if (password_verify($current_password, $admin['Password'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE admin SET Password = ? WHERE id = ?");
                $update_stmt->execute([$hashed_password, $_SESSION['user_id']]);
                
                $_SESSION['message'] = 'Password updated successfully';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Current password is incorrect';
                $_SESSION['message_type'] = 'danger';
            }
        } catch (PDOException $e) {
            error_log("Error updating password: " . $e->getMessage());
            $_SESSION['message'] = 'Error updating password';
            $_SESSION['message_type'] = 'danger';
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Account Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" value="<?php echo isset($admin['UserName']) ? htmlspecialchars($admin['UserName']) : ''; ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" value="<?php echo isset($admin['FullName']) ? htmlspecialchars($admin['FullName']) : ''; ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?php echo isset($admin['Email']) ? htmlspecialchars($admin['Email']) : ''; ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Last Updated</label>
                        <input type="text" class="form-control" value="<?php echo isset($admin['updated_at']) ? date('F j, Y g:i a', strtotime($admin['updated_at'])) : ''; ?>" readonly>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('includes/footer.php'); ?> 