<?php
/**
 * LedgerTrack - Entries Landing Redirection
 *
 * Redirects authenticated users from entries/ index directory directly to entries/list.php.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/auth.php';

// Enforce login
requireLogin();

header("Location: " . BASE_URL . "entries/list.php");
exit;
