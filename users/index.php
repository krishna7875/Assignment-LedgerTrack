<?php
/**
 * LedgerTrack - Users Landing Redirection
 *
 * Redirects authenticated users from users/ index directory directly to users/list.php.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce role: super_admin only
requireRole('super_admin');

header("Location: " . BASE_URL . "users/list.php");
exit;
