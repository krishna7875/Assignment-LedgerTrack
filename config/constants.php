<?php
/**
 * LedgerTrack - System Constants
 *
 * Defines application identity and dynamically determines the base URL.
 */

// Application identity constants
define('APP_NAME', 'LedgerTrack');

// Determine base URL dynamically depending on whether project is run in a subdirectory or root
if (!defined('BASE_URL')) {
    $baseDir = '/';
    if (isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], '/LedgerTrack') !== false) {
        $baseDir = '/LedgerTrack/';
    }
    define('BASE_URL', $baseDir);
}

// Absolute filesystem path to the project root directory
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/../'));
}
