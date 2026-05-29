<?php
/**
 * LedgerTrack - Landing & Redirection Router
 *
 * Inspects the current authentication state and routes users appropriately.
 * - Authenticated:
 *   - super_admin / admin -> /dashboard/index.php
 *   - audit_admin -> /entries/index.php
 * - Unauthenticated -> /auth/login.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'audit_admin') {
        header("Location: " . BASE_URL . "entries/index.php");
    } else {
        header("Location: " . BASE_URL . "dashboard/index.php");
    }
} else {
    header("Location: " . BASE_URL . "auth/login.php");
}
exit;
