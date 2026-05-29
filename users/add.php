<?php
/**
 * LedgerTrack - Add System User
 *
 * Renders the add user form and processes insertions with strict server-side validation.
 * Gated exclusively for super_admin access level.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce role: super_admin only
requireRole('super_admin');

$errors = [];
$loginId = '';
$fullName = '';
$role = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and capture inputs
    $loginId = isset($_POST['login_id']) ? trim($_POST['login_id']) : '';
    $fullName = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $role = isset($_POST['role']) ? trim($_POST['role']) : '';

    // 1. Required validation
    if (empty($loginId)) {
        $errors[] = 'Login ID is required.';
    }
    if (empty($fullName)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($password)) {
        $errors[] = 'Password is required.';
    }
    if (empty($role)) {
        $errors[] = 'Role selection is required.';
    }

    // 2. Length validation for Login ID
    if (!empty($loginId) && strlen($loginId) > 50) {
        $errors[] = 'Login ID cannot exceed 50 characters.';
    }
    if (!empty($fullName) && strlen($fullName) > 100) {
        $errors[] = 'Full Name cannot exceed 100 characters.';
    }

    // 3. Password match and length validation
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
    }

    // 4. Role validation (Enum check)
    $validRoles = ['super_admin', 'admin', 'audit_admin'];
    if (!empty($role) && !in_array($role, $validRoles, true)) {
        $errors[] = 'Invalid role specified.';
    }

    // 5. Unique Login ID validation (including active and deleted users)
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE login_id = :login_id LIMIT 1");
            $stmt->execute(['login_id' => $loginId]);
            if ($stmt->fetch()) {
                $errors[] = 'Login ID is already registered.';
            }
        } catch (PDOException $e) {
            error_log("LedgerTrack Check User Uniqueness Exception: " . $e->getMessage());
            $errors[] = 'Database error occurred during validation.';
        }
    }

    // If no errors, hash password and insert user
    if (empty($errors)) {
        try {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $pdo->prepare("
                INSERT INTO users (login_id, password_hash, full_name, role) 
                VALUES (:login_id, :password_hash, :full_name, :role)
            ");
            $insertStmt->execute([
                'login_id' => $loginId,
                'password_hash' => $passwordHash,
                'full_name' => $fullName,
                'role' => $role
            ]);

            set_flash_message('success', "User '{$loginId}' was successfully added.");
            header("Location: " . BASE_URL . "users/list.php");
            exit;
        } catch (PDOException $e) {
            error_log("LedgerTrack Insert User Exception: " . $e->getMessage());
            $errors[] = 'Failed to save the new user. Please try again.';
        }
    }
}

$pageTitle = 'Add User';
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
                    <h3 class="mb-0"><i class="fas fa-user-plus me-2 text-primary"></i>Add User</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>users/list.php" class="text-decoration-none">Users</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Add User</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="app-content">
        <div class="container-fluid">
            
            <!-- Error messages list -->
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
                                <i class="fas fa-user-edit me-2"></i>New User Details
                            </h5>
                        </div>
                        <form action="add.php" method="post" autocomplete="off">
                            <div class="card-body">
                                <!-- Login ID -->
                                <div class="mb-3">
                                    <label for="login_id" class="form-label text-dark small font-weight-bold">Login ID *</label>
                                    <input type="text" name="login_id" id="login_id" class="form-control" placeholder="Unique username" required maxlength="50" autocomplete="off">
                                    <div class="form-text">Used for logging in. Cannot exceed 50 characters.</div>
                                </div>

                                <!-- Full Name -->
                                <div class="mb-3">
                                    <label for="full_name" class="form-label text-dark small font-weight-bold">Full Name *</label>
                                    <input type="text" name="full_name" id="full_name" class="form-control" placeholder="Display name" required maxlength="100">
                                </div>

                                <!-- Role Selection -->
                                <div class="mb-3">
                                    <label for="role" class="form-label text-dark small font-weight-bold">Role *</label>
                                    <select name="role" id="role" class="form-select" required>
                                        <option value="" disabled <?php echo empty($role) ? 'selected' : ''; ?>>Select access role</option>
                                        <option value="super_admin" <?php echo $role === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        <option value="audit_admin" <?php echo $role === 'audit_admin' ? 'selected' : ''; ?>>Audit Admin</option>
                                    </select>
                                </div>

                                <!-- Password -->
                                <div class="mb-3">
                                    <label for="password" class="form-label text-dark small font-weight-bold">Password *</label>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Minimum 6 characters" required autocomplete="new-password">
                                </div>

                                <!-- Confirm Password -->
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label text-dark small font-weight-bold">Confirm Password *</label>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" required autocomplete="new-password">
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
                                    <i class="fas fa-save me-1"></i> Save User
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

            if (password.length < 6) {
                errors.push('Password must be at least 6 characters long.');
            }
            if (password !== confirmPassword) {
                errors.push('Passwords do not match.');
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
