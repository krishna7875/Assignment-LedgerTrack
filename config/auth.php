<?php
/**
 * LedgerTrack - Authentication Helpers
 *
 * Provides functions to verify log-in states and manage role authorizations.
 */

require_once __DIR__ . '/constants.php';

// Automatically ensure session is initialized when using auth helpers
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/session.php';
}

/**
 * Check if the user is logged in.
 *
 * @return bool True if logged in, false otherwise.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Restrict page access to logged-in users only.
 * Redirects guest user to the login page.
 *
 * @return void
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header("Location: " . BASE_URL . "auth/login.php");
        exit;
    }
}

/**
 * Redirect guest user to the login page.
 *
 * @return void
 */
function redirectIfGuest(): void {
    requireLogin();
}

/**
 * Redirect logged in user to the main page.
 *
 * @return void
 */
function redirectIfLoggedIn(): void {
    if (isLoggedIn()) {
        header("Location: " . BASE_URL . "index.php");
        exit;
    }
}

/**
 * Validate if the currently logged-in user matches a specific role or group of roles.
 *
 * @param string|array $roles Single role string or list of roles.
 * @return bool True if the user matches the role.
 */
function hasRole($roles): bool {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = $_SESSION['role'] ?? '';
    
    if (is_array($roles)) {
        return in_array($userRole, $roles, true);
    }
    
    return $userRole === $roles;
}

/**
 * Restrict page access to specified roles only.
 * Redirects to home page with an unauthorized flag if user doesn't match.
 *
 * @param string|array $roles Single role string or list of roles.
 * @return void
 */
function requireRole($roles): void {
    requireLogin();
    if (!hasRole($roles)) {
        header("Location: " . BASE_URL . "index.php?error=unauthorized");
        exit;
    }
}
