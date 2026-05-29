<?php
/**
 * LedgerTrack - Logout Handler
 *
 * Safely unsets session states, destroys the active session cookie context,
 * and redirects the user back to the authentication screen.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';

// Empty the session array
$_SESSION = [];

// Overwrite the session cookie to expire it immediately
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session on server
session_destroy();

// Redirect back to login with verification status
header("Location: " . BASE_URL . "auth/login.php?status=logged_out");
exit;
