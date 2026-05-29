<?php
/**
 * LedgerTrack - Login Processing Handler
 *
 * Validates post parameters, queries the database securely using prepared
 * statements, verifies BCRYPT hashes, and initializes user session keys.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// Retrieve and trim inputs
$loginId = isset($_POST['login_id']) ? trim($_POST['login_id']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Validation: Required check
if (empty($loginId) || empty($password)) {
    header("Location: " . BASE_URL . "auth/login.php?error=missing");
    exit;
}

try {
    // Query user by login_id using secure PDO prepared statement
    $stmt = $pdo->prepare("SELECT id, login_id, password_hash, full_name, role, deleted_at FROM users WHERE login_id = :login_id LIMIT 1");
    $stmt->execute(['login_id' => $loginId]);
    $user = $stmt->fetch();

    // User existence check
    if (!$user) {
        header("Location: " . BASE_URL . "auth/login.php?error=invalid");
        exit;
    }

    // Deleted user check (Soft deletion check)
    if ($user['deleted_at'] !== null) {
        header("Location: " . BASE_URL . "auth/login.php?error=disabled");
        exit;
    }

    // Password verification using secure password_verify()
    if (!password_verify($password, $user['password_hash'])) {
        header("Location: " . BASE_URL . "auth/login.php?error=invalid");
        exit;
    }

    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true);

    // Initialize session variables for application use
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['login_id'] = $user['login_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];

    // Redirect to dashboard landing page
    header("Location: " . BASE_URL . "dashboard/index.php");
    exit;

} catch (PDOException $e) {
    // Log the actual database exception internally
    error_log("LedgerTrack Authentication Exception: " . $e->getMessage());

    // Redirect to login page with a general error to avoid information leak
    header("Location: " . BASE_URL . "auth/login.php?error=db");
    exit;
}
