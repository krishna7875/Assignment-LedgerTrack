<?php
/**
 * LedgerTrack - Common Sidebar Layout
 *
 * Renders the brand logo and the main sidebar menu with active state tracking.
 */

// Dynamically capture current script path to determine active nav class
$currentPage = $_SERVER['SCRIPT_NAME'] ?? '';
?>
<aside class="app-sidebar bg-dark shadow" data-bs-theme="dark">
    <!-- Brand Logo -->
    <div class="sidebar-brand">
        <a href="<?php echo BASE_URL; ?>index.php" class="brand-link text-decoration-none">
            <span class="brand-text font-weight-light text-white">
                <i class="fas fa-file-invoice-dollar me-2 text-primary"></i><?php echo APP_NAME; ?>
            </span>
        </a>
    </div>

    <!-- Sidebar Wrapper -->
    <div class="sidebar-wrapper">
        <nav class="mt-3">
            <ul class="nav nav-pills nav-sidebar flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                
                <!-- Dashboard -->
                <?php if (hasRole(['super_admin', 'admin'])): ?>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>dashboard/index.php" class="nav-link <?php echo (strpos($currentPage, 'dashboard/') !== false) ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Users -->
                <?php if (hasRole('super_admin')): ?>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>users/list.php" class="nav-link <?php echo (strpos($currentPage, 'users/') !== false) ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Users</p>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Entries -->
                <?php if (hasRole(['super_admin', 'admin', 'audit_admin'])): ?>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>entries/list.php" class="nav-link <?php echo (strpos($currentPage, 'entries/') !== false) ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-list-alt"></i>
                        <p>Entries</p>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Audit Logs -->
                <?php if (hasRole(['super_admin', 'audit_admin'])): ?>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>audit/list.php" class="nav-link <?php echo (strpos($currentPage, 'audit/') !== false) ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-history"></i>
                        <p>Audit Logs</p>
                    </a>
                </li>
                <?php endif; ?>
                
            </ul>
        </nav>
    </div>
</aside>
