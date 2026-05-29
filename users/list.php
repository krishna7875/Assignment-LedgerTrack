<?php
/**
 * LedgerTrack - User Management Directory Listing
 *
 * Displays active system users utilizing DataTables integration.
 * Gated exclusively for super_admin access level.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce role: super_admin only
requireRole('super_admin');

try {
    // Query active users only
    $stmt = $pdo->prepare("SELECT id, login_id, full_name, role, created_at FROM users WHERE deleted_at IS NULL ORDER BY id DESC");
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("LedgerTrack User Listing Exception: " . $e->getMessage());
    set_flash_message('danger', 'Database error occurred while fetching system users.');
    $users = [];
}

$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- DataTables CSS injected in body -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

<!-- Content Wrapper -->
<main class="app-main">
    <!-- Content Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h3 class="mb-0"><i class="fas fa-users-cog me-2 text-primary"></i>User Management</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Users</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="app-content">
        <div class="container-fluid">
            
            <?php display_flash_message(); ?>

            <!-- Users Table Card -->
            <div class="card card-primary card-outline shadow-sm">
                <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
                    <h5 class="card-title text-primary mb-0 font-weight-bold">
                        <i class="fas fa-users me-2"></i>Active System Users
                    </h5>
                    <a href="add.php" class="btn btn-primary btn-sm px-3">
                        <i class="fas fa-user-plus me-1"></i> Add User
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="users-table" class="table table-bordered table-striped table-hover align-middle w-100">
                            <thead class="table-light text-secondary">
                                <tr>
                                    <th style="width: 80px;">ID</th>
                                    <th>Login ID</th>
                                    <th>Full Name</th>
                                    <th>Role</th>
                                    <th>Created Date</th>
                                    <th style="width: 150px;" class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($user['login_id']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td>
                                            <?php
                                            $roleBadgeClass = 'bg-secondary';
                                            $roleDisplay = 'Guest';
                                            switch ($user['role']) {
                                                case 'super_admin':
                                                    $roleBadgeClass = 'bg-danger';
                                                    $roleDisplay = 'Super Admin';
                                                    break;
                                                case 'admin':
                                                    $roleBadgeClass = 'bg-primary';
                                                    $roleDisplay = 'Admin';
                                                    break;
                                                case 'audit_admin':
                                                    $roleBadgeClass = 'bg-info text-dark';
                                                    $roleDisplay = 'Audit Admin';
                                                    break;
                                            }
                                            ?>
                                            <span class="badge <?php echo $roleBadgeClass; ?> px-2 py-1 fs-7">
                                                <?php echo $roleDisplay; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($user['created_at']))); ?></td>
                                        <td class="text-center">
                                            <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-primary btn-xs me-1" title="Edit User">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <!-- Disable soft-delete button if deleting self to prevent locking out self -->
                                            <?php if ((int)$user['id'] === (int)$_SESSION['user_id']): ?>
                                                <button class="btn btn-outline-secondary btn-xs" disabled title="You cannot delete yourself">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            <?php else: ?>
                                                <a href="delete.php?id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-outline-danger btn-xs delete-btn" 
                                                   title="Delete User"
                                                   onclick="return confirm('Are you sure you want to soft-delete this user (<?php echo htmlspecialchars($user['login_id']); ?>)?');">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div><!-- /.container-fluid -->
    </div>
</main>
<!-- /.content-wrapper -->

<?php
require_once __DIR__ . '/../includes/footer.php';
?>

<!-- DataTables Scripts and configuration -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    $('#users-table').DataTable({
        "order": [[ 0, "desc" ]],
        "responsive": true,
        "language": {
            "search": "_INPUT_",
            "searchPlaceholder": "Search users..."
        }
    });
});
</script>
