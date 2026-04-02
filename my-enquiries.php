<?php
session_start();
require_once('includes/config.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to view your enquiries.";
    header("Location: login.php");
    exit();
}

// Get user's email from session
$user_email = $_SESSION['email'] ?? $_SESSION['user_email'] ?? '';

if (empty($user_email)) {
    $_SESSION['error'] = "User email not found. Please login again.";
    header("Location: login.php");
    exit();
}

// Detect available columns to build a compatible query (avoids missing column errors)
$columns = $dbh->query("SHOW COLUMNS FROM tblenquiry")->fetchAll(PDO::FETCH_COLUMN);
$hasEmail   = in_array('email', $columns, true);
$hasEmailId = in_array('EmailId', $columns, true);
$hasPosting = in_array('PostingDate', $columns, true);
$hasCreated = in_array('created_at', $columns, true);

if (!$hasEmail && !$hasEmailId) {
    $_SESSION['error'] = "Email column missing in tblenquiry.";
    header("Location: index.php");
    exit();
}

// Build WHERE clause based on available email columns
if ($hasEmail && $hasEmailId) {
    $whereEmail = "(email = :email OR EmailId = :email)";
} elseif ($hasEmail) {
    $whereEmail = "email = :email";
} else {
    $whereEmail = "EmailId = :email";
}

// Build ORDER BY based on available date columns
if ($hasPosting && $hasCreated) {
    $orderBy = "COALESCE(PostingDate, created_at) DESC, id DESC";
} elseif ($hasPosting) {
    $orderBy = "PostingDate DESC, id DESC";
} elseif ($hasCreated) {
    $orderBy = "created_at DESC, id DESC";
} else {
    $orderBy = "id DESC";
}

$sql = "SELECT * FROM tblenquiry WHERE {$whereEmail} ORDER BY {$orderBy}";
$query = $dbh->prepare($sql);
$query->bindParam(':email', $user_email, PDO::PARAM_STR);
$query->execute();
$enquiries = $query->fetchAll(PDO::FETCH_OBJ);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Enquiries</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<?php include('includes/header.php'); ?>
<div class="container py-5">
    <h2>My Enquiries</h2>
    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Description</th>
                    <th>Posting Date</th>
                    <th>Status</th>
                    <th>Admin Response</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($enquiries): foreach ($enquiries as $enquiry): 
                    // Handle both column name variations (camelCase and lowercase)
                    $subject = $enquiry->Subject ?? $enquiry->subject ?? '';
                    $message = $enquiry->Description ?? $enquiry->message ?? '';
                    $date = $enquiry->PostingDate ?? $enquiry->created_at ?? '';
                    $status = $enquiry->Status ?? $enquiry->status ?? 'pending';
                    $adminResponse = $enquiry->adminResponse ?? '';
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($subject); ?></td>
                    <td><?php echo htmlspecialchars($message); ?></td>
                    <td><?php echo htmlspecialchars($date); ?></td>
                    <td>
                        <?php 
                        $statusValue = is_numeric($status) ? $status : (strtolower($status) === 'replied' ? 1 : 0);
                        echo $statusValue == 1 || strtolower($status) === 'replied' 
                            ? '<span class="badge bg-success">Responded</span>' 
                            : '<span class="badge bg-warning text-dark">Pending</span>'; 
                        ?>
                    </td>
                    <td>
                        <?php echo !empty($adminResponse) ? htmlspecialchars($adminResponse) : '<em>No response yet</em>'; ?>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr>
                    <td colspan="5" class="text-center">No enquiries found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html> 