<?php
/**
 * LedgerTrack - Delete System User (Soft Delete)
 *
 * Updates user records by setting deleted_at to CURRENT_TIMESTAMP.
 * - Restricts self-deletion.
 * - Performs soft delete only (no hard deletes).
 * Gated exclusively for super_admin access level.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce role: super_admin only
requireRole('super_admin');

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$currentUserId = (int)$_SESSION['user_id'];

// 1. Validate ID
if ($userId <= 0) {
    set_flash_message('danger', 'Invalid user specification.');
    header("Location: " . BASE_URL . "users/list.php");
    exit;
}

// 2. Prevent Self-Deletion
if ($userId === $currentUserId) {
    set_flash_message('danger', 'Operation blocked: You cannot delete your own account.');
    header("Location: " . BASE_URL . "users/list.php");
    exit;
}

try {
    // Check if user exists and is not already deleted
    $checkStmt = $pdo->prepare("SELECT login_id FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1");
    $checkStmt->execute(['id' => $userId]);
    $user = $checkStmt->fetch();

    if (!$user) {
        set_flash_message('danger', 'User not found or already deleted.');
        header("Location: " . BASE_URL . "users/list.php");
        exit;
    }

    // 3. Perform Soft Delete (update deleted_at only)
    $stmt = $pdo->prepare("UPDATE users SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id");
    $stmt->execute(['id' => $userId]);

    set_flash_message('success', "User '{$user['login_id']}' was successfully soft-deleted.");
    header("Location: " . BASE_URL . "users/list.php");
    exit;

} catch (PDOException $e) {
    error_log("LedgerTrack Soft Delete User Exception: " . $e->getMessage());
    set_flash_message('danger', 'Database error occurred during user deletion.');
    header("Location: " . BASE_URL . "users/list.php");
    exit;
}
