<?php
/**
 * LedgerTrack - Session Bootstrap & Utilities
 *
 * Configures secure session parameters, prevents duplicate session starts,
 * and exposes global flash messaging utilities.
 */

// Start session if none exists
if (session_status() === PHP_SESSION_NONE) {
    // Set secure cookie options for sessions
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    
    session_start([
        'cookie_lifetime' => 0,              // Keep cookie until browser is closed
        'cookie_path'     => '/',
        'cookie_secure'   => $secure,
        'cookie_httponly' => true,             // Mitigate XSS cookie theft
        'cookie_samesite' => 'Lax'
    ]);
}

/**
 * Queue a flash message to display on the next page view.
 *
 * @param string $type Message status type: 'success', 'danger', 'warning', 'info'
 * @param string $message Text content of the alert
 * @return void
 */
function set_flash_message(string $type, string $message): void {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Retrieve and clear the current flash message from session storage.
 *
 * @return array|null Flashing info or null if none is queued
 */
function get_flash_message(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $messageData = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $messageData;
    }
    return null;
}

/**
 * Render standard Bootstrap alert container for active flash message.
 *
 * @return void
 */
function display_flash_message(): void {
    $flash = get_flash_message();
    if ($flash) {
        $type = htmlspecialchars($flash['type']);
        $message = htmlspecialchars($flash['message']);
        
        // Define clean alert context mappings
        $iconMap = [
            'success' => 'fa-check-circle',
            'danger'  => 'fa-times-circle',
            'warning' => 'fa-exclamation-triangle',
            'info'    => 'fa-info-circle'
        ];
        $icon = $iconMap[$type] ?? 'fa-bell';

        echo "<div class='alert alert-{$type} alert-dismissible fade show shadow-sm' role='alert'>
            <i class='fas {$icon} me-2'></i>{$message}
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
        </div>";
    }
}
