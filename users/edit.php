<?php
/**
 * LedgerTrack - Edit System User
 *
 * Fetches user parameters and processes updates.
 * - Login ID is read-only.
 * - Password updates are optional.
 * Gated exclusively for super_admin access level.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/audit_helper.php';

// Enforce role: super_admin only
requireRole('super_admin');

$errors = [];
$user = null;
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    set_flash_message('danger', 'Invalid user specification.');
    header("Location: " . BASE_URL . "users/list.php");
    exit;
}

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT id, login_id, full_name, role, password_hash FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1");
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        set_flash_message('danger', 'User not found.');
        header("Location: " . BASE_URL . "users/list.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("LedgerTrack Fetch User Edit Exception: " . $e->getMessage());
    set_flash_message('danger', 'Database error occurred while retrieving user details.');
    header("Location: " . BASE_URL . "users/list.php");
    exit;
}

// Process updates on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $role = isset($_POST['role']) ? trim($_POST['role']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // 1. Required validation
    if (empty($fullName)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($role)) {
        $errors[] = 'Role selection is required.';
    }

    // 2. Length validation
    if (!empty($fullName) && strlen($fullName) > 100) {
        $errors[] = 'Full Name cannot exceed 100 characters.';
    }

    // 3. Role validation (Enum check)
    $validRoles = ['super_admin', 'admin', 'audit_admin'];
    if (!empty($role) && !in_array($role, $validRoles, true)) {
        $errors[] = 'Invalid role specified.';
    }

    // 4. Optional password check
    $updatePassword = false;
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        $updatePassword = true;
    }

    // If no validation errors, proceed to update
    if (empty($errors)) {
        try {
            // Keep old data snapshot
            $oldData = $user;
            $passwordHash = $user['password_hash'];

            if ($updatePassword) {
                // Update with password re-hash
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = :full_name, role = :role, password_hash = :password_hash 
                    WHERE id = :id
                ");
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'role' => $role,
                    'password_hash' => $passwordHash,
                    'id' => $userId
                ]);
            } else {
                // Update without changing password
                $updateStmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = :full_name, role = :role 
                    WHERE id = :id
                ");
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'role' => $role,
                    'id' => $userId
                ]);
            }

            // Build new data snapshot
            $newData = [
                'id'            => $userId,
                'login_id'      => $user['login_id'],
                'full_name'     => $fullName,
                'role'          => $role,
                'password_hash' => $passwordHash
            ];

            // Perform dynamic audit log check
            auditChanges('users', $userId, $oldData, $newData, (int)$_SESSION['user_id']);

            // If editing own details, update session parameters
            if ($userId === (int)$_SESSION['user_id']) {
                $_SESSION['full_name'] = $fullName;
                $_SESSION['role'] = $role;
            }

            set_flash_message('success', "User '{$user['login_id']}' details updated successfully.");
            header("Location: " . BASE_URL . "users/list.php");
            exit;
        } catch (PDOException $e) {
            error_log("LedgerTrack Update User Exception: " . $e->getMessage());
            $errors[] = 'Failed to update user details. Please try again.';
        }
    }
}

$pageTitle = 'Edit User';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Content Wrapper -->
<main class="app-main">
    <!-- Content Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h3 class="mb-0"><i class="fas fa-user-edit me-2 text-primary"></i>Edit User</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>users/list.php" class="text-decoration-none">Users</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Edit User</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="app-content">
        <div class="container-fluid">
            
            <!-- Error lists -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><strong>Please correct the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="row">
                <div class="col-md-8 col-lg-6">
                    <div class="card card-primary card-outline shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h5 class="card-title text-primary mb-0 font-weight-bold">
                                <i class="fas fa-user-shield me-2"></i>Edit Profile: <?php echo htmlspecialchars($user['login_id']); ?>
                            </h5>
                        </div>
                        <form action="edit.php?id=<?php echo $userId; ?>" method="post" autocomplete="off">
                            <div class="card-body">
                                <!-- Login ID (Disabled) -->
                                <div class="mb-3">
                                    <label for="login_id" class="form-label text-dark small font-weight-bold">Login ID (Disabled)</label>
                                    <input type="text" id="login_id" class="form-control bg-light" value="<?php echo htmlspecialchars($user['login_id']); ?>" disabled>
                                    <div class="form-text">System login identifier cannot be modified.</div>
                                </div>

                                <!-- Full Name -->
                                <div class="mb-3">
                                    <label for="full_name" class="form-label text-dark small font-weight-bold">Full Name *</label>
                                    <input type="text" name="full_name" id="full_name" class="form-control" placeholder="Display name" value="<?php echo htmlspecialchars(isset($_POST['full_name']) ? $_POST['full_name'] : $user['full_name']); ?>" required maxlength="100">
                                </div>

                                <!-- Role Selection -->
                                <div class="mb-3">
                                    <label for="role" class="form-label text-dark small font-weight-bold">Role *</label>
                                    <?php $currentRole = isset($_POST['role']) ? $_POST['role'] : $user['role']; ?>
                                    <select name="role" id="role" class="form-select" required>
                                        <option value="super_admin" <?php echo $currentRole === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                                        <option value="admin" <?php echo $currentRole === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        <option value="audit_admin" <?php echo $currentRole === 'audit_admin' ? 'selected' : ''; ?>>Audit Admin</option>
                                    </select>
                                </div>

                                <hr class="my-4">
                                <div class="text-secondary small mb-3">Leave password fields blank if you do not wish to modify current credentials.</div>

                                <!-- Password -->
                                <div class="mb-3">
                                    <label for="password" class="form-label text-dark small font-weight-bold">New Password</label>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Leave blank to keep existing password" autocomplete="new-password">
                                </div>

                                <!-- Confirm Password -->
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label text-dark small font-weight-bold">Confirm New Password</label>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter new password" autocomplete="new-password">
                                </div>

                                <!-- Show Passwords toggle -->
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="show-passwords">
                                    <label class="form-check-label text-secondary small" for="show-passwords">Show Passwords</label>
                                </div>
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer bg-light py-3 d-flex justify-content-end">
                                <a href="list.php" class="btn btn-outline-secondary px-3 me-2">Cancel</a>
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save me-1"></i> Update User
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- /.row -->

        </div><!-- /.container-fluid -->
    </div>
</main>
<!-- /.content-wrapper -->

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            let errors = [];

            // Password is optional. Only validate if entered.
            if (password.length > 0) {
                if (password.length < 6) {
                    errors.push('Password must be at least 6 characters long.');
                }
                if (password !== confirmPassword) {
                    errors.push('Passwords do not match.');
                }
            }

            if (errors.length > 0) {
                e.preventDefault(); // Stop submission

                // Remove any existing alerts
                const activeAlerts = document.querySelectorAll('.alert-danger, .js-alert');
                activeAlerts.forEach(function(alert) {
                    alert.remove();
                });

                // Create alert container
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-danger alert-dismissible fade show shadow-sm mb-4 js-alert';
                alertDiv.setAttribute('role', 'alert');

                let errorListHtml = '<strong>Please correct the following errors:</strong><ul class="mb-0 mt-2">';
                errors.forEach(function(error) {
                    errorListHtml += '<li>' + error + '</li>';
                });
                errorListHtml += '</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';

                alertDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>' + errorListHtml;

                // Insert alert before the main form card row
                const mainContent = document.querySelector('.app-content .container-fluid');
                if (mainContent) {
                    mainContent.insertBefore(alertDiv, mainContent.firstChild);
                }

                // Scroll to top smoothly
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }

    // Show/Hide password toggle logic
    const showPasswordsCheckbox = document.getElementById('show-passwords');
    if (showPasswordsCheckbox) {
        showPasswordsCheckbox.addEventListener('change', function() {
            const passwordField = document.getElementById('password');
            const confirmPasswordField = document.getElementById('confirm_password');
            const type = this.checked ? 'text' : 'password';
            
            if (passwordField) passwordField.type = type;
            if (confirmPasswordField) confirmPasswordField.type = type;
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
