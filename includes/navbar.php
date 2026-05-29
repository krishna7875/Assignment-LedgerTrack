<?php
/**
 * LedgerTrack - Common Navbar Layout
 *
 * Renders the top navigation bar with search placeholders, alerts, and user menu.
 */
?>
<nav class="app-header navbar navbar-expand bg-body shadow-sm">
    <div class="container-fluid">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle navigation">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-md-inline-block">
                <a href="<?php echo BASE_URL; ?>index.php" class="nav-link">Home</a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ms-auto">
            <!-- Fullscreen Toggle -->
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="fullscreen" href="#" role="button" aria-label="Toggle fullscreen">
                    <i class="fas fa-expand-arrows-alt"></i>
                </a>
            </li>
            
            <!-- User Dropdown Menu -->
            <?php
            $roleName = 'Guest';
            if (isset($_SESSION['role'])) {
                switch ($_SESSION['role']) {
                    case 'super_admin':
                        $roleName = 'Super Admin';
                        break;
                    case 'admin':
                        $roleName = 'Admin';
                        break;
                    case 'audit_admin':
                        $roleName = 'Audit Admin';
                        break;
                }
            }
            $fullName = isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Guest User';
            ?>
            <li class="nav-item dropdown user-menu">
                <a href="#" class="nav-link dropdown-toggle d-flex align-items-center" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/assets/img/user2-160x160.jpg" class="user-image rounded-circle shadow-sm me-2" alt="User Image">
                    <span class="d-none d-md-inline"><?php echo $fullName; ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end shadow border-0">
                    <!-- User Header -->
                    <li class="user-header bg-primary text-white text-center p-4">
                        <img src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/assets/img/user2-160x160.jpg" class="rounded-circle shadow mb-2" alt="User Image" style="width: 90px; height: 90px;">
                        <p class="mb-0">
                            <?php echo $fullName; ?> - <?php echo $roleName; ?>
                            <small class="d-block text-white-50 mt-1">System Account</small>
                        </p>
                    </li>
                    <!-- Menu Footer -->
                    <li class="user-footer bg-light p-3 d-flex justify-content-end">
                        <a href="<?php echo BASE_URL; ?>auth/logout.php" class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-sign-out-alt me-1"></i>Sign out
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
