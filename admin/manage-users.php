<?php
$pageTitle = "Manage Users";
require_once('includes/header.php');

$users = [];
$error = '';
$sqlError = '';

try {
    // Get all users with only existing columns
    $sql = "SELECT id, full_name, email, phone, created_at FROM users ORDER BY id DESC";
    $query = $dbh->prepare($sql);
    $query->execute();
    $users = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error in manage-users.php: " . $e->getMessage());
    $error = "Error loading users. Please try again later.";
    $sqlError = $e->getMessage(); // Show this for debugging
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Users</h5>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus"></i> Add New User
        </button>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php if ($sqlError): ?>
                <div class="alert alert-warning"><strong>SQL Error:</strong> <?php echo htmlspecialchars($sqlError); ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <div class="table-responsive">
            <table id="usersTable" class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (is_array($users) && count($users) > 0): ?>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary" onclick="editUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center">No users found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addUserForm">
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control" id="phone" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" required>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="saveUser()">Save</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#usersTable').DataTable({
        responsive: true,
        order: [[0, 'desc']],
        language: {
            search: "Search users:"
        }
    });
});

let editUserId = null;

function editUser(id) {
    // Fetch user data from the table (or via AJAX if needed)
    const row = $("#usersTable tbody tr").filter(function() {
        return $(this).find('td:first').text() == id;
    });
    if (row.length === 0) {
        alert('User not found.');
        return;
    }
    // Pre-fill modal fields
    $('#full_name').val(row.find('td:nth-child(2)').text());
    $('#email').val(row.find('td:nth-child(3)').text());
    $('#phone').val(row.find('td:nth-child(4)').text());
    $('#role').val(row.find('td:nth-child(5) .badge').text().trim().toLowerCase());
    $status = isset($row['status']) ? $row['status'] : '';
    $('#status').val($status === 'Active' ? '1' : '0');
    $('#password').val(''); // Leave password blank for edit
    editUserId = id;
    // Change modal title and button
    $('#addUserModal .modal-title').text('Edit User');
    $('#addUserModal').modal('show');
}

function saveUser() {
    var formData = {
        full_name: $('#full_name').val(),
        email: $('#email').val(),
        phone: $('#phone').val(),
        password: $('#password').val(),
        role: $('#role').val(),
        status: $('#status').val()
    };
    // If editing, add id
    if (editUserId) {
        formData.id = editUserId;
    }
    // Basic validation
    if (!formData.full_name || !formData.email || !formData.phone || !formData.role || formData.status === null) {
        alert('Please fill in all required fields.');
        return;
    }
    // If adding, password is required
    if (!editUserId && !formData.password) {
        alert('Password is required for new users.');
        return;
    }
    // If editing and password is empty, don't send it
    if (editUserId && !formData.password) {
        delete formData.password;
    }
    $.ajax({
        url: editUserId ? 'ajax/edit-user.php' : 'ajax/save-user.php',
        type: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr) {
            let msg = 'Error saving user. Please try again.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            alert(msg);
        }
    });
}

// Reset modal on close
$('#addUserModal').on('hidden.bs.modal', function() {
    $('#addUserForm')[0].reset();
    $('#addUserModal .modal-title').text('Add New User');
    editUserId = null;
});

function deleteUser(id) {
    if (confirm('Are you sure you want to delete this user?')) {
        $.ajax({
            url: 'ajax/delete-user.php',
            type: 'POST',
            data: { id: id },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error deleting user: ' + response.message);
                }
            },
            error: function() {
                alert('Error deleting user. Please try again.');
            }
        });
    }
}
</script>

<?php require_once('includes/footer.php'); ?> 