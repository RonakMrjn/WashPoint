<?php
session_start();
require_once('../includes/config.php');

// Check if user is logged in
if (!isset($_SESSION['alogin'])) {
    header('location:index.php');
    exit();
}

// Ensure adminResponse column exists (one-time, tolerant)
try {
    $columns = $dbh->query("SHOW COLUMNS FROM tblenquiry")->fetchAll(PDO::FETCH_COLUMN);
    if ($columns && !in_array('adminResponse', $columns, true)) {
        $dbh->exec("ALTER TABLE tblenquiry ADD COLUMN adminResponse TEXT NULL AFTER status");
    }
} catch (Exception $e) {
    // Do not break the page if the check fails
}

$flashMessage = '';
$flashClass = 'success';

// Handle respond action
if (isset($_POST['action']) && $_POST['action'] === 'respond') {
    $eid = (int)($_POST['eid'] ?? 0);
    $response = trim($_POST['adminResponse'] ?? '');
    if ($eid && $response !== '') {
        $sql = "UPDATE tblenquiry 
                SET status = 'replied', adminResponse = :response, updated_at = NOW() 
                WHERE id = :eid";
        $query = $dbh->prepare($sql);
        $query->bindParam(':response', $response, PDO::PARAM_STR);
        $query->bindParam(':eid', $eid, PDO::PARAM_INT);
        if ($query->execute()) {
            $flashMessage = 'Response saved and marked as replied.';
        } else {
            $flashMessage = 'Failed to save response.';
            $flashClass = 'danger';
        }
    } else {
        $flashMessage = 'Please enter a response.';
        $flashClass = 'warning';
    }
}

// Handle mark pending action
if (isset($_POST['action']) && $_POST['action'] === 'pending') {
    $eid = (int)($_POST['eid'] ?? 0);
    if ($eid) {
        $sql = "UPDATE tblenquiry SET status = 'pending', adminResponse = NULL, updated_at = NOW() WHERE id = :eid";
        $query = $dbh->prepare($sql);
        $query->bindParam(':eid', $eid, PDO::PARAM_INT);
        if ($query->execute()) {
            $flashMessage = 'Enquiry marked as pending.';
        } else {
            $flashMessage = 'Failed to update status.';
            $flashClass = 'danger';
        }
    }
}

$pageTitle = "Manage Enquiries";
require_once('includes/header.php');
?>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Enquiries List</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($flashMessage)): ?>
            <div class="alert alert-<?php echo $flashClass; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlentities($flashMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone Number</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Admin Response</th>
                        <th>Created At</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM tblenquiry ORDER BY created_at DESC";
                    $query = $dbh->prepare($sql);
                    $query->execute();
                    $results = $query->fetchAll(PDO::FETCH_ASSOC);
                    $cnt = 1;
                    if ($query->rowCount() > 0) {
                        foreach ($results as $result) {
                    ?>
                        <tr>
                            <td><?php echo htmlentities($cnt); ?></td>
                            <td><?php echo htmlentities($result['fullName'] ?? ''); ?></td>
                            <td><?php echo htmlentities($result['email'] ?? ''); ?></td>
                            <td><?php echo htmlentities($result['contactNumber'] ?? ''); ?></td>
                            <td><?php echo htmlentities($result['subject'] ?? ''); ?></td>
                            <td><?php echo htmlentities($result['message'] ?? ''); ?></td>
                            <td><?php echo htmlentities($result['adminResponse'] ?? ''); ?></td>
                            <td><?php echo htmlentities($result['created_at'] ?? ''); ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($result['status'] ?? 'pending') == 'replied' ? 'success' : 'warning'; ?>">
                                    <?php echo ($result['status'] ?? 'pending') == 'replied' ? 'Responded' : 'Pending'; ?>
                                </span>
                            </td>
                            <td>
                                <button 
                                    type="button" 
                                    class="btn btn-sm btn-success btn-respond"
                                    data-id="<?php echo htmlentities($result['id'] ?? ''); ?>"
                                    data-response="<?php echo htmlentities($result['adminResponse'] ?? ''); ?>"
                                >
                                    Respond
                                </button>
                                <form method="post" action="manage-enquiries.php" class="d-inline">
                                    <input type="hidden" name="action" value="pending">
                                    <input type="hidden" name="eid" value="<?php echo htmlentities($result['id'] ?? ''); ?>">
                                    <button type="submit" class="btn btn-sm btn-warning">Pending</button>
                                </form>
                            </td>
                        </tr>
                    <?php
                            $cnt++;
                        }
                    } else {
                        echo "<tr><td colspan='9' class='text-center'>No enquiries found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Respond Modal -->
<div class="modal fade" id="respondModal" tabindex="-1" aria-labelledby="respondModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="manage-enquiries.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="respondModalLabel">Respond to Enquiry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="respond">
                    <input type="hidden" name="eid" id="respondEid" value="">
                    <div class="mb-3">
                        <label for="adminResponse" class="form-label">Response</label>
                        <textarea class="form-control" name="adminResponse" id="adminResponse" rows="4" required placeholder="Enter your response"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Response</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const respondModalEl = document.getElementById('respondModal');
    const respondModal = respondModalEl && window.bootstrap ? new bootstrap.Modal(respondModalEl) : null;
    const respondEidInput = document.getElementById('respondEid');
    const respondTextarea = document.getElementById('adminResponse');

    document.querySelectorAll('.btn-respond').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!respondModal) return;
            const eid = this.getAttribute('data-id') || '';
            const existingResponse = this.getAttribute('data-response') || '';
            respondEidInput.value = eid;
            respondTextarea.value = existingResponse;
            respondModal.show();
        });
    });
});
</script>

<?php require_once('includes/footer.php'); ?>